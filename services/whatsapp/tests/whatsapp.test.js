import { describe, it, beforeEach, afterEach } from 'node:test';
import assert from 'node:assert/strict';
import { EventEmitter } from 'node:events';
import fs from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';
import { createApp } from '../src/app.js';
import { SessionManager } from '../src/whatsapp/sessionManager.js';
import { normalizeDigits } from '../src/repository.js';

const TEST_TOKEN = 'test-internal-token-123';

function createInMemoryRepo(seed = {}) {
    const state = {
        prospects: structuredClone(seed.prospects || []),
        plans: structuredClone(seed.plans || [{ id: 1, max_conv_wa_dia: 2 }]),
        tenants: structuredClone(seed.tenants || [{ id: 1, plan_id: 1 }]),
        wa_daily_usage: structuredClone(seed.wa_daily_usage || []),
        wa_messages: structuredClone(seed.wa_messages || []),
        wa_sessions: structuredClone(seed.wa_sessions || []),
        notifications: structuredClone(seed.notifications || []),
    };

    return {
        state,
        async upsertSession(tenantId, { estado, telefono = null }) {
            const existing = state.wa_sessions.find((s) => s.tenant_id === tenantId);
            if (existing) {
                existing.estado = estado;
                if (telefono !== null) existing.telefono = telefono;
            } else {
                state.wa_sessions.push({ tenant_id: tenantId, estado, telefono });
            }
        },
        async clearSession(tenantId) {
            const existing = state.wa_sessions.find((s) => s.tenant_id === tenantId);
            if (existing) {
                existing.estado = 'disconnected';
                existing.telefono = null;
            } else {
                state.wa_sessions.push({ tenant_id: tenantId, estado: 'disconnected', telefono: null });
            }
        },
        async findProspectById(tenantId, prospectId) {
            return state.prospects.find((p) => p.id === prospectId && p.tenant_id === tenantId) || null;
        },
        async findProspectByPhone(tenantId, rawPhone) {
            const target = normalizeDigits(rawPhone);
            return state.prospects.find((p) => {
                if (p.tenant_id !== tenantId || !p.telefono) return false;
                const cand = normalizeDigits(p.telefono);
                return cand === target || cand.endsWith(target) || target.endsWith(cand);
            }) || null;
        },
        async markProspectInvalidWa(tenantId, prospectId) {
            const p = state.prospects.find((item) => item.id === prospectId && item.tenant_id === tenantId);
            if (p) p.wa_valid = 0;
        },
        async hasExistingConversation(tenantId, prospectId) {
            return state.wa_messages.some((m) => m.tenant_id === tenantId && m.prospect_id === prospectId);
        },
        async getDailyLimitInfo(tenantId, dateUtc) {
            const tenant = state.tenants.find((t) => t.id === tenantId);
            const plan = tenant ? state.plans.find((pl) => pl.id === tenant.plan_id) : null;
            const usage = state.wa_daily_usage.find((u) => u.tenant_id === tenantId && u.fecha === dateUtc);
            return {
                maxPerDay: plan ? plan.max_conv_wa_dia : 0,
                usedToday: usage ? usage.conversaciones_nuevas : 0,
            };
        },
        async incrementDailyUsage(tenantId, dateUtc) {
            const usage = state.wa_daily_usage.find((u) => u.tenant_id === tenantId && u.fecha === dateUtc);
            if (usage) {
                usage.conversaciones_nuevas += 1;
            } else {
                state.wa_daily_usage.push({ tenant_id: tenantId, fecha: dateUtc, conversaciones_nuevas: 1 });
            }
        },
        async insertMessage({ tenantId, prospectId, userId = null, direccion, tipo, cuerpo = null, mediaPath = null, estado, waMsgId = null }) {
            const id = state.wa_messages.length + 1;
            state.wa_messages.push({
                id,
                tenant_id: tenantId,
                prospect_id: prospectId,
                user_id: userId,
                direccion,
                tipo,
                cuerpo,
                media_path: mediaPath,
                estado,
                wa_msg_id: waMsgId,
            });
            return id;
        },
        async insertNotification({ tenantId, userId = null, tipo, payload }) {
            const id = state.notifications.length + 1;
            state.notifications.push({
                id,
                tenant_id: tenantId,
                user_id: userId,
                tipo,
                payload,
                leida: 0,
            });
            return id;
        },
        async countUnreadConversations(tenantId) {
            const distinctProspects = new Set(
                state.wa_messages
                    .filter((m) => m.tenant_id === tenantId && m.direccion === 'in' && m.estado !== 'read')
                    .map((m) => m.prospect_id)
            );
            return distinctProspects.size;
        },
    };
}

function createMockAdapter() {
    const sockets = new Map();
    return {
        sockets,
        async createSocket(authDir) {
            const ev = new EventEmitter();
            const sock = {
                ev,
                user: { id: '5491100000000:1@s.whatsapp.net' },
                sentMessages: [],
                existsOnWhatsApp: true,
                loggedOut: false,
                async onWhatsApp(digits) {
                    return this.existsOnWhatsApp ? [{ jid: `${digits}@s.whatsapp.net`, exists: true }] : [];
                },
                async sendMessage(jid, content) {
                    const id = `mock-wa-${this.sentMessages.length + 1}`;
                    this.sentMessages.push({ jid, content, id });
                    return { key: { id } };
                },
                async logout() {
                    this.loggedOut = true;
                },
                end() {},
            };
            sockets.set(authDir, sock);
            return { sock, saveCreds: async () => {} };
        },
        async qrToDataUrl(qr) {
            return `data:image/png;base64,${Buffer.from(qr).toString('base64')}`;
        },
        isLoggedOut(lastDisconnect) {
            return Boolean(lastDisconnect?.loggedOut);
        },
    };
}

async function startTestServer(app) {
    return new Promise((resolve) => {
        const server = app.listen(0, '127.0.0.1', () => {
            const addr = server.address();
            resolve({ server, baseUrl: `http://127.0.0.1:${addr.port}` });
        });
    });
}

describe('WhatsApp Microservice (TSK-16)', () => {
    let tmpAuthDir;
    let server;

    beforeEach(async () => {
        tmpAuthDir = await fs.mkdtemp(path.join(os.tmpdir(), 'arm-wa-test-'));
    });

    afterEach(async () => {
        if (server) {
            await new Promise((resolve) => server.close(resolve));
            server = null;
        }
        await fs.rm(tmpAuthDir, { recursive: true, force: true });
    });

    it('rechaza con 401 si falta X-Internal-Token o no coincide', async () => {
        const repo = createInMemoryRepo();
        const adapter = createMockAdapter();
        const sessionManager = new SessionManager({ repo, adapter, authBaseDir: tmpAuthDir });
        const app = createApp({ repo, sessionManager, internalToken: TEST_TOKEN });
        const started = await startTestServer(app);
        server = started.server;

        const resMissing = await fetch(`${started.baseUrl}/chats/1/unread`);
        assert.equal(resMissing.status, 401);
        const bodyMissing = await resMissing.json();
        assert.equal(bodyMissing.ok, false);
        assert.equal(bodyMissing.error, 'unauthorized');

        const resWrong = await fetch(`${started.baseUrl}/chats/1/unread`, {
            headers: { 'X-Internal-Token': 'wrong-token' },
        });
        assert.equal(resWrong.status, 401);
    });

    it('aplica límite diario solo en conversación nueva y permite responder en chat abierto', async () => {
        const today = '2026-12-03';
        const repo = createInMemoryRepo({
            plans: [{ id: 1, max_conv_wa_dia: 1 }],
            tenants: [{ id: 1, plan_id: 1 }],
            prospects: [
                { id: 10, tenant_id: 1, assigned_to: 5, nombre: 'Clinica Uno', telefono: '+5491111111111', wa_valid: 1 },
                { id: 11, tenant_id: 1, assigned_to: 5, nombre: 'Clinica Dos', telefono: '+5491122222222', wa_valid: 1 },
                { id: 12, tenant_id: 1, assigned_to: 5, nombre: 'Clinica Tres', telefono: '+5491133333333', wa_valid: 1 },
            ],
            wa_daily_usage: [{ tenant_id: 1, fecha: today, conversaciones_nuevas: 1 }],
            wa_messages: [
                { id: 1, tenant_id: 1, prospect_id: 10, direccion: 'in', tipo: 'text', cuerpo: 'Hola', estado: 'delivered', wa_msg_id: 'in-1' },
            ],
        });

        const adapter = createMockAdapter();
        const sessionManager = new SessionManager({ repo, adapter, authBaseDir: tmpAuthDir });
        const app = createApp({
            repo,
            sessionManager,
            internalToken: TEST_TOKEN,
            getTodayUtc: () => today,
        });
        const started = await startTestServer(app);
        server = started.server;

        // Conectar sesión mock del tenant 1
        const initPromise = sessionManager.ensureSession(1, 500);
        await new Promise((r) => setTimeout(r, 20));
        const sock = adapter.sockets.get(path.join(tmpAuthDir, '1'));
        sock.ev.emit('connection.update', { connection: 'open' });
        await initPromise;

        // 1) Conversación nueva (prospect_id=11) con límite ya alcanzado (1/1) -> limit_reached
        const resLimit = await fetch(`${started.baseUrl}/send`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Internal-Token': TEST_TOKEN,
            },
            body: JSON.stringify({
                tenant_id: 1,
                prospect_id: 11,
                to: '+5491122222222',
                tipo: 'text',
                body: 'Hola, primer contacto',
            }),
        });
        assert.equal(resLimit.status, 200);
        const bodyLimit = await resLimit.json();
        assert.equal(bodyLimit.ok, false);
        assert.equal(bodyLimit.error, 'limit_reached');
        assert.equal(sock.sentMessages.length, 0);

        // 2) Responder en chat abierto (prospect_id=10 ya tiene mensajes) -> permitido sin consumir límite
        const resReply = await fetch(`${started.baseUrl}/send`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Internal-Token': TEST_TOKEN,
            },
            body: JSON.stringify({
                tenant_id: 1,
                prospect_id: 10,
                to: '+5491111111111',
                tipo: 'text',
                body: 'Gracias por escribirnos!',
            }),
        });
        assert.equal(resReply.status, 200);
        const bodyReply = await resReply.json();
        assert.equal(bodyReply.ok, true);
        assert.equal(bodyReply.wa_msg_id, 'mock-wa-1');
        assert.equal(sock.sentMessages.length, 1);
        assert.equal(repo.state.wa_daily_usage[0].conversaciones_nuevas, 1);

        // 3) Si el número no existe en WA -> marca wa_valid = 0 y retorna not_on_whatsapp
        repo.state.wa_daily_usage[0].conversaciones_nuevas = 0;
        sock.existsOnWhatsApp = false;
        const resNotOnWa = await fetch(`${started.baseUrl}/send`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Internal-Token': TEST_TOKEN,
            },
            body: JSON.stringify({
                tenant_id: 1,
                prospect_id: 12,
                to: '+5491133333333',
                tipo: 'text',
                body: 'Hola',
            }),
        });
        const bodyNotOnWa = await resNotOnWa.json();
        assert.equal(bodyNotOnWa.ok, false);
        assert.equal(bodyNotOnWa.error, 'not_on_whatsapp');
        assert.equal(repo.state.prospects.find((p) => p.id === 12).wa_valid, 0);
    });

    it('registra mensaje entrante en wa_messages y notificación en notifications', async () => {
        const repo = createInMemoryRepo({
            prospects: [
                { id: 20, tenant_id: 2, assigned_to: 7, nombre: 'Estudio Dental', telefono: '+5491144445555', wa_valid: 1 },
            ],
        });
        const adapter = createMockAdapter();
        const sessionManager = new SessionManager({ repo, adapter, authBaseDir: tmpAuthDir });
        const app = createApp({ repo, sessionManager, internalToken: TEST_TOKEN });
        const started = await startTestServer(app);
        server = started.server;

        const initPromise = sessionManager.ensureSession(2, 500);
        await new Promise((r) => setTimeout(r, 20));
        const sock = adapter.sockets.get(path.join(tmpAuthDir, '2'));
        sock.ev.emit('connection.update', { connection: 'open' });
        await initPromise;

        // Emitir mensaje entrante vía Baileys
        sock.ev.emit('messages.upsert', {
            type: 'notify',
            messages: [
                {
                    key: {
                        id: 'wa-in-99',
                        fromMe: false,
                        remoteJid: '5491144445555@s.whatsapp.net',
                    },
                    message: {
                        conversation: 'Hola, me interesa una demo',
                    },
                },
            ],
        });

        await new Promise((r) => setTimeout(r, 30));

        assert.equal(repo.state.wa_messages.length, 1);
        assert.deepEqual(
            {
                tenant_id: repo.state.wa_messages[0].tenant_id,
                prospect_id: repo.state.wa_messages[0].prospect_id,
                direccion: repo.state.wa_messages[0].direccion,
                tipo: repo.state.wa_messages[0].tipo,
                cuerpo: repo.state.wa_messages[0].cuerpo,
                wa_msg_id: repo.state.wa_messages[0].wa_msg_id,
            },
            {
                tenant_id: 2,
                prospect_id: 20,
                direccion: 'in',
                tipo: 'text',
                cuerpo: 'Hola, me interesa una demo',
                wa_msg_id: 'wa-in-99',
            }
        );

        assert.equal(repo.state.notifications.length, 1);
        assert.equal(repo.state.notifications[0].tenant_id, 2);
        assert.equal(repo.state.notifications[0].user_id, 7);
        assert.equal(repo.state.notifications[0].tipo, 'wa_message');
        assert.equal(repo.state.notifications[0].payload.prospect_id, 20);

        // Verificar endpoint GET /chats/:tenant_id/unread
        const resUnread = await fetch(`${started.baseUrl}/chats/2/unread`, {
            headers: { 'X-Internal-Token': TEST_TOKEN },
        });
        assert.equal(resUnread.status, 200);
        const bodyUnread = await resUnread.json();
        assert.equal(bodyUnread.ok, true);
        assert.equal(bodyUnread.data.conversaciones_no_leidas, 1);
    });

    it('emite QR en GET /session/:tenant_id y limpia auth dir en logout', async () => {
        const repo = createInMemoryRepo();
        const adapter = createMockAdapter();
        const sessionManager = new SessionManager({ repo, adapter, authBaseDir: tmpAuthDir });
        const app = createApp({ repo, sessionManager, internalToken: TEST_TOKEN });
        const started = await startTestServer(app);
        server = started.server;

        const sessionReq = fetch(`${started.baseUrl}/session/3`, {
            headers: { 'X-Internal-Token': TEST_TOKEN },
        });
        await new Promise((r) => setTimeout(r, 20));
        const tenantAuthDir = path.join(tmpAuthDir, '3');
        const sock = adapter.sockets.get(tenantAuthDir);
        sock.ev.emit('connection.update', { qr: 'mock-qr-payload' });

        const resSession = await sessionReq;
        assert.equal(resSession.status, 200);
        const bodySession = await resSession.json();
        assert.equal(bodySession.ok, true);
        assert.equal(bodySession.data.estado, 'qr');
        assert.match(bodySession.data.qr, /^data:image\/png;base64,/);

        const resLogout = await fetch(`${started.baseUrl}/session/3/logout`, {
            method: 'POST',
            headers: { 'X-Internal-Token': TEST_TOKEN },
        });
        assert.equal(resLogout.status, 200);
        const bodyLogout = await resLogout.json();
        assert.equal(bodyLogout.ok, true);
        assert.equal(bodyLogout.data.estado, 'disconnected');

        await assert.rejects(fs.stat(tenantAuthDir));
        assert.equal(repo.state.wa_sessions.find((s) => s.tenant_id === 3).estado, 'disconnected');
    });
});
