import express from 'express';
import { requireInternalToken } from './auth.js';
import { respond, sandbox } from './engine.js';
import { extractFromUrl, ingestDoc } from './knowledge.js';

const posInt = (v) => Number.isInteger(Number(v)) && Number(v) > 0 && Number(v) <= 2 ** 31;
const text = (v, max) => typeof v === 'string' && v.trim().length > 0 && v.length <= max;

// Errores que se pueden contar al cliente PHP; el resto se reporta como internal_error.
const PUBLIC_ERRORS = new Set([
    'prospect_not_found', 'agent_not_found', 'doc_not_found', 'file_outside_tenant', 'url_invalid', 'url_blocked',
    'page_not_html', 'too_many_redirects', 'llm_not_configured', 'llm_unknown_provider',
]);

/**
 * API interna del motor agéntico (contrato docs/contratos/API_AGENTES.md).
 * deps: { repo, llm, whatsapp, knowledgeDir, fetchPage?, extractPdf?, now? }
 */
export function createApp({ internalToken, deps, logger = console }) {
    const app = express();
    app.disable('x-powered-by');
    app.use(express.json({ limit: '64kb' }));
    app.use(requireInternalToken(internalToken));

    const route = (path, validate, handler) =>
        app.post(path, async (req, res, next) => {
            const b = req.body || {};
            if (!posInt(b.tenant_id) || !validate(b)) {
                return res.status(400).json({ ok: false, data: null, error: 'invalid_payload' });
            }
            try {
                res.json({ ok: true, data: await handler(b, Number(b.tenant_id)), error: null });
            } catch (err) {
                next(err);
            }
        });

    route('/respond', (b) => posInt(b.prospect_id) && text(b.text, 4000), (b, tenantId) =>
        respond(deps, { tenantId, prospectId: Number(b.prospect_id), text: b.text.trim() }));

    route('/sandbox', (b) => posInt(b.ai_agent_id) && text(b.prompt_test, 2000), (b, tenantId) =>
        sandbox(deps, { tenantId, agentId: Number(b.ai_agent_id), prompt: b.prompt_test.trim() }));

    route('/knowledge/ingest-doc', (b) => posInt(b.doc_id), (b, tenantId) =>
        ingestDoc(deps, tenantId, Number(b.doc_id)));

    route('/knowledge/extract-url', (b) => text(b.url, 2048), (b, tenantId) =>
        extractFromUrl(deps, tenantId, b.url.trim()));

    app.use((req, res) => res.status(404).json({ ok: false, data: null, error: 'not_found' }));

    // eslint-disable-next-line no-unused-vars
    app.use((err, req, res, next) => {
        if (err.type === 'entity.parse.failed' || err.type === 'entity.too.large') {
            return res.status(400).json({ ok: false, data: null, error: 'invalid_payload' });
        }
        const code = PUBLIC_ERRORS.has(err.message) || /^(page|llm)_http_\d+$/.test(err.message) ? err.message : 'internal_error';
        if (code === 'internal_error' || code.startsWith('llm')) logger.error(`[agents] ${req.path}: ${err.message}`);
        return res.status(err.status || (code === 'internal_error' ? 500 : 422)).json({ ok: false, data: null, error: code });
    });

    return app;
}
