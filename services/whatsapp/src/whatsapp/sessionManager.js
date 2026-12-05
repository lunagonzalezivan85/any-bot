import fs from 'node:fs/promises';
import path from 'node:path';
import { normalizeDigits } from '../repository.js';

function parseMediaBase64(mediaBase64) {
    const match = /^data:([^;]+);base64,(.+)$/s.exec(String(mediaBase64 || ''));
    if (match) {
        return {
            mimetype: match[1],
            buffer: Buffer.from(match[2], 'base64'),
        };
    }
    return {
        mimetype: 'application/octet-stream',
        buffer: Buffer.from(String(mediaBase64 || ''), 'base64'),
    };
}

function extractIncomingPayload(msg) {
    const m = msg?.message;
    if (!m) return null;

    if (m.conversation) {
        return { tipo: 'text', cuerpo: m.conversation };
    }
    if (m.extendedTextMessage?.text) {
        return { tipo: 'text', cuerpo: m.extendedTextMessage.text };
    }
    if (m.imageMessage) {
        return { tipo: 'image', cuerpo: m.imageMessage.caption || '' };
    }
    if (m.documentMessage) {
        return {
            tipo: 'document',
            cuerpo: m.documentMessage.caption || m.documentMessage.fileName || '',
        };
    }
    return null;
}

/**
 * Reenvía un mensaje entrante al motor agéntico (API_AGENTES §1). Sin token configurado no hace nada.
 */
async function notifyAgents(payload) {
    const token = process.env.ARM_INTERNAL_TOKEN;
    if (!token) return;
    const url = (process.env.ARM_AGENTS_URL || 'http://127.0.0.1:3103').replace(/\/+$/, '');
    await fetch(`${url}/respond`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Internal-Token': token },
        body: JSON.stringify(payload),
        signal: AbortSignal.timeout(120000),
    });
}

/**
 * Administra las sesiones de WhatsApp aisladas por tenant_id.
 */
export class SessionManager {
    constructor({ repo, adapter, authBaseDir, logger = console, agentsNotifier = notifyAgents }) {
        this.repo = repo;
        this.adapter = adapter;
        this.authBaseDir = authBaseDir;
        this.logger = logger;
        this.agentsNotifier = agentsNotifier;
        this.sessions = new Map();
        this.pendingInit = new Map();
    }

    getTenantAuthDir(tenantId) {
        const id = Number(tenantId);
        if (!Number.isInteger(id) || id <= 0) {
            throw new Error('invalid_tenant_id');
        }
        return path.join(this.authBaseDir, String(id));
    }

    getState(tenantId) {
        const session = this.sessions.get(Number(tenantId));
        if (!session) {
            return { estado: 'disconnected', qr: null };
        }
        return { estado: session.estado, qr: session.qr || null };
    }

    async ensureSession(tenantId, waitMs = 5000) {
        const id = Number(tenantId);
        const current = this.sessions.get(id);
        if (current && (current.estado === 'connected' || current.estado === 'qr')) {
            return { estado: current.estado, qr: current.qr || null };
        }

        if (this.pendingInit.has(id)) {
            return this.pendingInit.get(id);
        }

        const initPromise = this.#startSession(id, waitMs).finally(() => {
            this.pendingInit.delete(id);
        });
        this.pendingInit.set(id, initPromise);
        return initPromise;
    }

    async #startSession(tenantId, waitMs) {
        const tenantDir = this.getTenantAuthDir(tenantId);
        // SEC-4: las credenciales de Baileys dan control total del WhatsApp del tenant → solo el usuario del servicio.
        await fs.mkdir(tenantDir, { recursive: true, mode: 0o700 });
        await fs.chmod(tenantDir, 0o700).catch(() => {});

        const { sock, saveCreds } = await this.adapter.createSocket(tenantDir);
        const session = {
            sock,
            estado: 'disconnected',
            qr: null,
            telefono: null,
            manualClose: false,
        };
        this.sessions.set(tenantId, session);

        let settled = false;
        let resolveWait;
        const waitPromise = new Promise((resolve) => {
            resolveWait = resolve;
        });

        const finishWait = () => {
            if (!settled) {
                settled = true;
                resolveWait({ estado: session.estado, qr: session.qr });
            }
        };

        const timer = setTimeout(finishWait, waitMs);

        sock.ev.on('creds.update', saveCreds);

        sock.ev.on('connection.update', async (update) => {
            try {
                const { connection, lastDisconnect, qr } = update;

                if (qr) {
                    const dataUrl = await this.adapter.qrToDataUrl(qr);
                    session.estado = 'qr';
                    session.qr = dataUrl;
                    await this.repo.upsertSession(tenantId, { estado: 'qr', touchQrAt: true });
                    clearTimeout(timer);
                    finishWait();
                }

                if (connection === 'open') {
                    const rawUser = sock.user?.id || '';
                    const phone = rawUser.split(':')[0].split('@')[0] || null;
                    session.estado = 'connected';
                    session.qr = null;
                    session.telefono = phone;
                    await this.repo.upsertSession(tenantId, { estado: 'connected', telefono: phone });
                    clearTimeout(timer);
                    finishWait();
                }

                if (connection === 'close') {
                    const code = this.adapter.getDisconnectCode ? this.adapter.getDisconnectCode(lastDisconnect) : null;
                    const loggedOut = this.adapter.isLoggedOut(lastDisconnect);
                    this.logger.log(`[wa][tenant:${tenantId}] connection close (code=${code}, loggedOut=${loggedOut})`);

                    session.estado = 'disconnected';
                    session.qr = null;
                    await this.repo.upsertSession(tenantId, { estado: 'disconnected' });

                    if (loggedOut || session.manualClose) {
                        if (loggedOut) {
                            await fs.rm(tenantDir, { recursive: true, force: true });
                        }
                        this.sessions.delete(tenantId);
                    } else {
                        setTimeout(() => {
                            this.ensureSession(tenantId, 5000).catch((err) => {
                                this.logger.error(`[wa][tenant:${tenantId}] reconnect error:`, err.message);
                            });
                        }, 1000);
                    }
                    clearTimeout(timer);
                    finishWait();
                }
            } catch (err) {
                this.logger.error(`[wa][tenant:${tenantId}] connection.update error:`, err.message);
                clearTimeout(timer);
                finishWait();
            }
        });

        sock.ev.on('messages.upsert', async (event) => {
            if (event?.type && event.type !== 'notify') return;
            const messages = Array.isArray(event?.messages) ? event.messages : [];
            await this.handleIncomingMessages(tenantId, messages);
        });

        return waitPromise;
    }

    async handleIncomingMessages(tenantId, messages) {
        const id = Number(tenantId);
        for (const msg of messages) {
            if (!msg?.key || msg.key.fromMe) continue;
            const remoteJid = String(msg.key.remoteJid || '');
            if (!remoteJid || remoteJid.endsWith('@g.us') || remoteJid === 'status@broadcast') {
                continue;
            }

            const payload = extractIncomingPayload(msg);
            if (!payload) continue;

            const senderPhone = remoteJid.split('@')[0];
            const prospect = await this.repo.findProspectByPhone(id, senderPhone);
            if (!prospect) continue;

            const waMsgId = msg.key.id || null;
            const messageId = await this.repo.insertMessage({
                tenantId: id,
                prospectId: prospect.id,
                userId: null,
                direccion: 'in',
                tipo: payload.tipo,
                cuerpo: payload.cuerpo,
                mediaPath: null,
                estado: 'delivered',
                waMsgId,
            });

            await this.repo.insertNotification({
                tenantId: id,
                userId: prospect.assigned_to || null,
                tipo: 'wa_message',
                payload: {
                    prospect_id: prospect.id,
                    prospect_nombre: prospect.nombre,
                    wa_msg_id: waMsgId,
                    preview: String(payload.cuerpo || '').slice(0, 120),
                },
            });

            // CU-K1: el motor IA responde sin bloquear la recepción; él vuelve a validar ai_paused/horario/cuota.
            if (payload.tipo === 'text' && payload.cuerpo) {
                Promise.resolve()
                    .then(() => this.agentsNotifier({
                        tenant_id: id,
                        prospect_id: prospect.id,
                        message_id: messageId ?? null,
                        text: payload.cuerpo,
                        channel: 'whatsapp',
                    }))
                    .catch((err) => this.logger.warn?.(`[wa-service] motor IA no disponible: ${err.message}`));
            }
        }
    }

    async logout(tenantId) {
        const id = Number(tenantId);
        const session = this.sessions.get(id);
        if (session) {
            session.manualClose = true;
        }
        if (session?.sock) {
            try {
                await session.sock.logout();
            } catch {
                // Socket puede ya estar cerrado; continuamos con limpieza local.
            }
            try {
                session.sock.end?.();
            } catch {
                // Ignorar error al cerrar socket.
            }
        }
        this.sessions.delete(id);

        const tenantDir = this.getTenantAuthDir(id);
        await fs.rm(tenantDir, { recursive: true, force: true });
        await this.repo.clearSession(id);
    }

    async sendMessage(tenantId, { to, tipo, body, media_base64 }) {
        const id = Number(tenantId);
        const session = this.sessions.get(id);
        if (!session || session.estado !== 'connected' || !session.sock) {
            return { ok: false, error: 'no_session' };
        }

        const digits = normalizeDigits(to);
        if (!digits) {
            return { ok: false, error: 'not_on_whatsapp' };
        }

        const check = await session.sock.onWhatsApp(digits);
        const exists = Array.isArray(check) && check.some((entry) => entry?.exists);
        if (!exists) {
            return { ok: false, error: 'not_on_whatsapp' };
        }

        const jid = `${digits}@s.whatsapp.net`;
        let content;
        if (tipo === 'text') {
            content = { text: String(body || '') };
        } else if (tipo === 'image') {
            const media = parseMediaBase64(media_base64);
            content = { image: media.buffer, mimetype: media.mimetype, caption: body || undefined };
        } else {
            const media = parseMediaBase64(media_base64);
            content = {
                document: media.buffer,
                mimetype: media.mimetype,
                fileName: 'documento',
                caption: body || undefined,
            };
        }

        const result = await session.sock.sendMessage(jid, content);
        return {
            ok: true,
            wa_msg_id: result?.key?.id || null,
        };
    }
}
