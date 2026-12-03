import express from 'express';
import { createAuthMiddleware } from './middleware/auth.js';

function parsePositiveInt(value) {
    const num = Number(value);
    return Number.isInteger(num) && num > 0 ? num : null;
}

function defaultTodayUtc() {
    return new Date().toISOString().slice(0, 10);
}

/**
 * Crea la instancia Express del microservicio WhatsApp con dependencias inyectables.
 */
export function createApp({
    repo,
    sessionManager,
    internalToken,
    getTodayUtc = defaultTodayUtc,
    logger = console,
}) {
    const app = express();
    app.use(express.json({ limit: '10mb' }));
    app.use(createAuthMiddleware(internalToken));

    app.get('/session/:tenant_id', async (req, res, next) => {
        try {
            const tenantId = parsePositiveInt(req.params.tenant_id);
            if (!tenantId) {
                return res.status(400).json({ ok: false, data: null, error: 'invalid_tenant_id' });
            }

            const session = await sessionManager.ensureSession(tenantId);
            return res.json({
                ok: true,
                data: {
                    estado: session.estado,
                    qr: session.qr || null,
                },
                error: null,
            });
        } catch (err) {
            return next(err);
        }
    });

    app.post('/session/:tenant_id/logout', async (req, res, next) => {
        try {
            const tenantId = parsePositiveInt(req.params.tenant_id);
            if (!tenantId) {
                return res.status(400).json({ ok: false, data: null, error: 'invalid_tenant_id' });
            }

            await sessionManager.logout(tenantId);
            return res.json({
                ok: true,
                data: { estado: 'disconnected' },
                error: null,
            });
        } catch (err) {
            return next(err);
        }
    });

    app.post('/send', async (req, res, next) => {
        try {
            const { tenant_id, to, tipo, body, media_base64, prospect_id } = req.body || {};
            const tenantId = parsePositiveInt(tenant_id);
            const prospectId = parsePositiveInt(prospect_id);
            const allowedTypes = new Set(['text', 'image', 'document']);

            if (!tenantId || !prospectId || !to || !allowedTypes.has(tipo)) {
                return res.status(400).json({ ok: false, data: null, error: 'invalid_payload' });
            }
            if (tipo === 'text' && !String(body || '').trim()) {
                return res.status(400).json({ ok: false, data: null, error: 'empty_body' });
            }
            if ((tipo === 'image' || tipo === 'document') && !media_base64) {
                return res.status(400).json({ ok: false, data: null, error: 'missing_media' });
            }

            const prospect = await repo.findProspectById(tenantId, prospectId);
            if (!prospect) {
                return res.status(404).json({ ok: false, data: null, error: 'prospect_not_found' });
            }

            const sessionState = sessionManager.getState(tenantId);
            if (sessionState.estado !== 'connected') {
                return res.json({ ok: false, data: null, error: 'no_session' });
            }

            const existingConversation = await repo.hasExistingConversation(tenantId, prospectId);
            const today = getTodayUtc();
            if (!existingConversation) {
                const { maxPerDay, usedToday } = await repo.getDailyLimitInfo(tenantId, today);
                if (usedToday >= maxPerDay) {
                    return res.json({ ok: false, data: null, error: 'limit_reached' });
                }
            }

            const sendResult = await sessionManager.sendMessage(tenantId, {
                to,
                tipo,
                body,
                media_base64,
            });

            if (!sendResult.ok) {
                if (sendResult.error === 'not_on_whatsapp') {
                    await repo.markProspectInvalidWa(tenantId, prospectId);
                }
                return res.json({ ok: false, data: null, error: sendResult.error });
            }

            if (!existingConversation) {
                await repo.incrementDailyUsage(tenantId, today);
            }

            return res.json({
                ok: true,
                data: { wa_msg_id: sendResult.wa_msg_id || null },
                wa_msg_id: sendResult.wa_msg_id || null,
                error: null,
            });
        } catch (err) {
            return next(err);
        }
    });

    app.get('/chats/:tenant_id/unread', async (req, res, next) => {
        try {
            const tenantId = parsePositiveInt(req.params.tenant_id);
            if (!tenantId) {
                return res.status(400).json({ ok: false, data: null, error: 'invalid_tenant_id' });
            }

            const unread = await repo.countUnreadConversations(tenantId);
            return res.json({
                ok: true,
                data: { conversaciones_no_leidas: unread },
                error: null,
            });
        } catch (err) {
            return next(err);
        }
    });

    app.use((err, _req, res, _next) => {
        logger.error('[wa-service] unhandled error:', err?.message || err);
        res.status(500).json({ ok: false, data: null, error: 'internal_error' });
    });

    return app;
}
