import { describe, it, before, after } from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';
import { createApp } from '../src/app.js';
import { amountsIn, parseAmount, withinSchedule } from '../src/engine.js';
import { assertPublicUrl, fetchPublicPage, htmlToText, isBlockedIp } from '../src/knowledge.js';
import { parseJsonLoose } from '../src/llm.js';
import { chunkText, rank } from '../src/retrieval.js';

const TOKEN = 'test-agents-token';

function fakeRepo(seed = {}) {
    const s = {
        prospects: [
            { id: 10, tenant_id: 1, nombre: 'Clinica Uno', telefono: '+51911111111', etapa: 'Nuevo', ai_paused: 0, assigned_to: 5 },
            { id: 20, tenant_id: 2, nombre: 'Otra', telefono: '+51922222222', etapa: 'Nuevo', ai_paused: 0, assigned_to: 9 },
        ],
        agents: [
            { id: 3, tenant_id: 1, nombre: 'Vera', rol: 'ventas', activo: 1, provider: 'ollama', model: 'llama3.2', max_descuento_pct: '10.00', horario_json: null },
            { id: 4, tenant_id: 2, nombre: 'Ajeno', rol: 'ventas', activo: 1, provider: 'ollama', model: 'llama3.2', max_descuento_pct: '50.00', horario_json: null },
        ],
        products: [
            { id: 1, tenant_id: 1, sku: 'PRO', nombre: 'Plan Pro', descripcion: 'Plan profesional mensual', precio: '120.00', moneda: 'USD', stock: null, payment_url: 'https://pay.example/pro', activo: 1 },
            { id: 2, tenant_id: 1, sku: 'BAS', nombre: 'Plan Basico', descripcion: 'Plan basico mensual', precio: '50.00', moneda: 'USD', stock: null, payment_url: null, activo: 1 },
            { id: 9, tenant_id: 2, sku: 'SECRET', nombre: 'Plan Secreto Ajeno', descripcion: 'Plan profesional de otro tenant', precio: '7.00', moneda: 'USD', stock: null, payment_url: null, activo: 1 },
        ],
        docs: [
            { id: 5, tenant_id: 1, titulo: 'Garantia', tipo: 'faq', contenido: 'La garantia del plan pro es de 30 dias.', archivo_path: null, estado: 'activo', activo: 1 },
            { id: 6, tenant_id: 2, titulo: 'Garantia ajena', tipo: 'faq', contenido: 'Garantia secreta de otro tenant plan pro.', archivo_path: null, estado: 'activo', activo: 1 },
        ],
        chunks: [], messages: [], activities: [], notifications: [], quotes: [], tickets: [],
        plan: { 1: 500, 2: 500 },
        ...seed,
    };
    const mine = (rows, t) => rows.filter((r) => r.tenant_id === t);
    return {
        s,
        async getProspect(t, id) { return s.prospects.find((p) => p.id === id && p.tenant_id === t) || null; },
        async getAgent(t, id) { return s.agents.find((a) => a.id === id && a.tenant_id === t) || null; },
        async activeAgents(t) { return mine(s.agents, t).filter((a) => a.activo); },
        async anyAgent(t) { return mine(s.agents, t)[0] || null; },
        async monthlyAiUsage(t) {
            return { max: s.plan[t], used: mine(s.messages, t).filter((m) => m.ai_agent_id && m.direccion === 'out').length };
        },
        async recentMessages(t, pid) { return mine(s.messages, t).filter((m) => m.prospect_id === pid).slice(-12); },
        async activeProducts(t) { return mine(s.products, t).filter((p) => p.activo); },
        async knowledge(t) {
            const docs = mine(s.docs, t).filter((d) => d.estado === 'activo' && d.activo);
            const chunks = mine(s.chunks, t).filter((c) => docs.some((d) => d.id === c.doc_id))
                .map((c) => ({ ...c, titulo: docs.find((d) => d.id === c.doc_id).titulo }));
            const pending = docs.filter((d) => d.contenido && !s.chunks.some((c) => c.doc_id === d.id))
                .map((d) => ({ doc_id: d.id, titulo: d.titulo, tipo: d.tipo, contenido: d.contenido }));
            return { chunks, pending };
        },
        async getDoc(t, id) { return s.docs.find((d) => d.id === id && d.tenant_id === t) || null; },
        async replaceChunks(t, docId, chunks) {
            s.chunks = s.chunks.filter((c) => !(c.tenant_id === t && c.doc_id === docId))
                .concat(chunks.map((texto, i) => ({ tenant_id: t, doc_id: docId, chunk_index: i, texto })));
        },
        async updateStage(t, id, etapa) { (await this.getProspect(t, id)).etapa = etapa; },
        async pauseAi(t, id) { (await this.getProspect(t, id)).ai_paused = 1; },
        async insertActivity(t, pid, tipo, detalle) { s.activities.push({ tenant_id: t, prospect_id: pid, tipo, detalle }); },
        async insertNotification(t, userId, tipo, payload) { s.notifications.push({ tenant_id: t, user_id: userId, tipo, payload }); },
        async insertQuote(t, pid, q) { s.quotes.push({ tenant_id: t, prospect_id: pid, ...q }); return s.quotes.length; },
        async insertTicket(t, pid, tk) { s.tickets.push({ tenant_id: t, prospect_id: pid, ...tk }); return s.tickets.length; },
        async insertOutgoingMessage(t, pid, agentId, cuerpo, waMsgId) {
            s.messages.push({ tenant_id: t, prospect_id: pid, ai_agent_id: agentId, direccion: 'out', cuerpo, wa_msg_id: waMsgId });
        },
    };
}

/** LLM falso: devuelve `reply` (objeto o función del prompt) y guarda lo que recibió. */
function fakeLlm(reply) {
    const calls = [];
    return {
        calls,
        async chat(args) {
            calls.push(args);
            const out = typeof reply === 'function' ? reply(args) : reply;
            return typeof out === 'string' ? out : JSON.stringify(out);
        },
    };
}

function fakeWhatsapp(result = { ok: true, wa_msg_id: 'wa-1' }) {
    const sent = [];
    return { sent, async send(p) { sent.push(p); return result; } };
}

async function startServer(deps) {
    const app = createApp({ internalToken: TOKEN, deps, logger: { error() {} } });
    const server = await new Promise((resolve) => { const s = app.listen(0, '127.0.0.1', () => resolve(s)); });
    const base = `http://127.0.0.1:${server.address().port}`;
    const post = async (route, body, token = TOKEN) => {
        const res = await fetch(base + route, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', ...(token ? { 'X-Internal-Token': token } : {}) },
            body: JSON.stringify(body),
        });
        return { status: res.status, body: await res.json() };
    };
    return { server, post };
}

/** Levanta el servicio con dependencias falsas, ejecuta fn y lo cierra. */
async function withService(deps, fn) {
    const { server, post } = await startServer(deps);
    try {
        await fn(post);
    } finally {
        await new Promise((r) => server.close(r));
    }
}

const respondBody = (text, extra = {}) => ({ tenant_id: 1, prospect_id: 10, message_id: 1, text, channel: 'whatsapp', ...extra });

describe('API interna del motor agéntico', () => {
    it('exige X-Internal-Token y valida el payload', async () => {
        await withService({ repo: fakeRepo(), llm: fakeLlm({}), whatsapp: fakeWhatsapp() }, async (post) => {
            assert.equal((await post('/respond', respondBody('hola'), null)).status, 401);
            assert.equal((await post('/respond', respondBody('hola'), 'otro-token-xxxxxx')).body.error, 'unauthorized');
            assert.equal((await post('/respond', { tenant_id: 'x', prospect_id: 10, text: 'a' })).status, 400);
            assert.equal((await post('/respond', respondBody(''))).status, 400);
            assert.equal((await post('/respond', respondBody('hola', { prospect_id: 20 }))).status, 404, 'prospecto de otro tenant');
        });
    });

    it('no responde si la IA está pausada para el prospecto', async () => {
        const repo = fakeRepo();
        repo.s.prospects[0].ai_paused = 1;
        const llm = fakeLlm({ reply: 'x' });
        await withService({ repo, llm, whatsapp: fakeWhatsapp() }, async (post) => {
            const { body } = await post('/respond', respondBody('hola'));
            assert.equal(body.data.action, 'skipped_paused');
            assert.equal(llm.calls.length, 0);
        });
    });

    it('responde, registra el saliente con ai_agent_id y avanza la etapa', async () => {
        const repo = fakeRepo();
        const wa = fakeWhatsapp();
        const llm = fakeLlm({ reply: 'Hola, el Plan Pro cuesta 120 USD al mes.', intent: 'venta', stage: 'Interesado', handoff: false, sources: ['prod-1'] });
        await withService({ repo, llm, whatsapp: wa }, async (post) => {
            const { body } = await post('/respond', respondBody('cuanto cuesta el plan pro?'));
            assert.equal(body.ok, true);
            assert.equal(body.data.action, 'replied');
            assert.equal(body.data.updated_stage, 'Interesado');
            assert.deepEqual(wa.sent[0], { tenant_id: 1, to: '+51911111111', tipo: 'text', body: body.data.reply_text, prospect_id: 10 });
            assert.equal(repo.s.messages.at(-1).ai_agent_id, 3);
            assert.equal(repo.s.prospects[0].etapa, 'Interesado');
            assert.ok(repo.s.activities.some((a) => a.tipo === 'etapa' && a.detalle.includes('Nuevo → Interesado')));
        });
    });

    it('R-K: el contexto del prompt solo trae catálogo y conocimiento del mismo tenant', async () => {
        const llm = fakeLlm({ reply: 'ok' });
        await withService({ repo: fakeRepo(), llm, whatsapp: fakeWhatsapp() }, async (post) => {
            await post('/respond', respondBody('plan profesional garantia secreta ajeno'));
            const system = llm.calls[0].system;
            assert.match(system, /\[prod-1\] Plan Pro/);
            assert.match(system, /\[doc-5\] Garantia/);
            assert.doesNotMatch(system, /Secreto|SECRET|ajena|prod-9|doc-6/);
        });
    });

    it('R-L: la cotización usa precios de la BD, ignora productos ajenos y calcula el total en el servidor', async () => {
        const repo = fakeRepo();
        const llm = fakeLlm({
            reply: 'Te preparo la cotización.',
            intent: 'venta',
            quote: { items: [{ sku: 'pro', qty: 2, precio: 1 }, { sku: 'SECRET', qty: 1 }, { product_id: 9, qty: 1 }, { product_id: 'prod-2', qty: 0 }], discount_pct: 10 },
        });
        await withService({ repo, llm, whatsapp: fakeWhatsapp() }, async (post) => {
            const { body } = await post('/respond', respondBody('quiero 2 planes pro'));
            assert.equal(body.data.action, 'replied');
            assert.equal(body.data.quote_id, 1);
            assert.equal(body.data.updated_stage, 'Negociacion');
            const q = repo.s.quotes[0];
            assert.deepEqual(q.items.map((i) => [i.product_id, i.qty, i.precio]), [[1, 2, 120]]);
            assert.equal(q.total, 216);
            assert.equal(q.paymentUrl, 'https://pay.example/pro');
            assert.match(body.data.reply_text, /Total: 216\.00 USD/);
        });
    });

    it('handoff si el descuento supera max_descuento_pct (pausa + notificación alta)', async () => {
        const repo = fakeRepo();
        const wa = fakeWhatsapp();
        const llm = fakeLlm({ reply: 'Te doy 40% de descuento', quote: { items: [{ product_id: 1, qty: 1 }], discount_pct: 40 } });
        await withService({ repo, llm, whatsapp: wa }, async (post) => {
            const { body } = await post('/respond', respondBody('me haces 40% de descuento en el plan pro?'));
            assert.equal(body.data.action, 'handoff');
            assert.equal(body.data.reason, 'descuento_excede_limite');
            assert.equal(repo.s.quotes.length, 0);
            assert.equal(repo.s.prospects[0].ai_paused, 1);
            assert.deepEqual(repo.s.notifications[0], {
                tenant_id: 1, user_id: 5, tipo: 'handoff',
                payload: { prospect_id: 10, prospect_nombre: 'Clinica Uno', motivo: 'descuento_excede_limite', prioridad: 'alta' },
            });
            assert.doesNotMatch(wa.sent[0].body, /40%/);
        });
    });

    it('handoff si la respuesta menciona un precio que no está en el catálogo', async () => {
        const repo = fakeRepo();
        const wa = fakeWhatsapp();
        await withService({ repo, llm: fakeLlm({ reply: 'El Plan Pro cuesta $99 este mes.' }), whatsapp: wa }, async (post) => {
            const { body } = await post('/respond', respondBody('precio del plan pro'));
            assert.equal(body.data.action, 'handoff');
            assert.equal(body.data.reason, 'precio_no_catalogo');
            assert.doesNotMatch(wa.sent[0].body, /99/);
        });
    });

    it('handoff directo (sin LLM) cuando piden un humano o hay reclamo', async () => {
        const repo = fakeRepo();
        const llm = fakeLlm({ reply: 'x' });
        await withService({ repo, llm, whatsapp: fakeWhatsapp({ ok: false, error: 'no_session' }) }, async (post) => {
            const { body } = await post('/respond', respondBody('Quiero hablar con un asesor humano'));
            assert.equal(body.data.action, 'handoff');
            assert.equal(llm.calls.length, 0);
            assert.equal(repo.s.prospects[0].ai_paused, 1, 'pausa aunque WhatsApp no envíe');
            assert.equal(repo.s.notifications.length, 1);
        });
    });

    it('R-N: no responde si se agotó la cuota mensual; tampoco fuera de horario', async () => {
        const repo = fakeRepo({ plan: { 1: 1, 2: 500 } });
        repo.s.messages.push({ tenant_id: 1, prospect_id: 10, ai_agent_id: 3, direccion: 'out', cuerpo: 'previo' });
        const llm = fakeLlm({ reply: 'x' });
        await withService({ repo, llm, whatsapp: fakeWhatsapp() }, async (post) => {
            assert.equal((await post('/respond', respondBody('hola'))).body.data.reason, 'ai_quota_reached');
        });

        const repo2 = fakeRepo();
        repo2.s.agents[0].horario_json = JSON.stringify({ dias: [1], desde: '00:00', hasta: '00:01' });
        await withService({ repo: repo2, llm, whatsapp: fakeWhatsapp() }, async (post) => {
            assert.equal((await post('/respond', respondBody('hola'))).body.data.reason, 'no_active_agent_in_schedule');
        });
        assert.equal(llm.calls.length, 0);
    });

    it('sandbox responde con fuentes y sin efectos secundarios', async () => {
        const repo = fakeRepo();
        const wa = fakeWhatsapp();
        const llm = fakeLlm({ reply: 'La garantía es de 30 días.', sources: ['doc-5', 'doc-6'], quote: { items: [{ product_id: 1, qty: 1 }] } });
        await withService({ repo, llm, whatsapp: wa }, async (post) => {
            const { body } = await post('/sandbox', { tenant_id: 1, ai_agent_id: 3, prompt_test: 'que garantia tiene el plan pro?' });
            assert.equal(body.ok, true);
            assert.deepEqual(body.data.sources_used, ['doc-5']);
            assert.equal(body.data.quote_preview.total, 120);
            assert.equal(wa.sent.length + repo.s.quotes.length + repo.s.messages.length + repo.s.activities.length, 0);
            assert.equal((await post('/sandbox', { tenant_id: 1, ai_agent_id: 4, prompt_test: 'hola' })).status, 404, 'agente de otro tenant');
        });
    });
});

describe('Conocimiento', () => {
    let dir;
    before(async () => {
        dir = await fs.mkdtemp(path.join(os.tmpdir(), 'arm-knowledge-'));
        await fs.mkdir(path.join(dir, 'knowledge', '1'), { recursive: true });
        await fs.writeFile(path.join(dir, 'knowledge', '1', 'manual.txt'), 'Manual de uso. '.repeat(200));
        await fs.mkdir(path.join(dir, 'knowledge', '2'), { recursive: true });
        await fs.writeFile(path.join(dir, 'knowledge', '2', 'ajeno.txt'), 'secreto');
    });
    after(() => fs.rm(dir, { recursive: true, force: true }));

    it('ingest-doc fragmenta FAQ y TXT, y bloquea archivos fuera de la carpeta del tenant', async () => {
        const repo = fakeRepo();
        repo.s.docs.push(
            { id: 7, tenant_id: 1, titulo: 'Manual', tipo: 'doc', contenido: null, archivo_path: 'knowledge/1/manual.txt', estado: 'activo', activo: 1 },
            { id: 8, tenant_id: 1, titulo: 'Trampa', tipo: 'doc', contenido: null, archivo_path: 'knowledge/1/../2/ajeno.txt', estado: 'activo', activo: 1 },
        );
        const extractPdf = async () => 'pdf';
        await withService({ repo, llm: fakeLlm({}), whatsapp: fakeWhatsapp(), knowledgeDir: path.join(dir, 'knowledge'), extractPdf }, async (post) => {
            assert.equal((await post('/knowledge/ingest-doc', { tenant_id: 1, doc_id: 5 })).body.data.chunks_indexed, 1);
            assert.match(repo.s.chunks[0].texto, /^Pregunta: Garantia Respuesta: La garantia/);
            const txt = await post('/knowledge/ingest-doc', { tenant_id: 1, doc_id: 7 });
            assert.ok(txt.body.data.chunks_indexed >= 4);
            assert.equal((await post('/knowledge/ingest-doc', { tenant_id: 1, doc_id: 8 })).body.error, 'file_outside_tenant');
            assert.equal((await post('/knowledge/ingest-doc', { tenant_id: 1, doc_id: 6 })).body.error, 'doc_not_found');
        });
    });

    it('extract-url devuelve borradores saneados y rechaza URLs internas', async () => {
        const llm = fakeLlm({
            products_draft: [{ sku: 'W1', nombre: 'Web Pro', precio: 300, moneda: 'usd' }, { sku: 'sin-nombre' }, 'basura'],
            faqs_draft: [{ pregunta: '¿Envían?', respuesta: 'Sí, a todo el país.' }, { pregunta: 'sin respuesta' }],
        });
        const fetchPage = async (url) => {
            await assertPublicUrl(url, async () => [{ address: '93.184.216.34' }]);
            return '<html><script>x()</script><h1>Web Pro</h1><p>300 USD</p></html>';
        };
        await withService({ repo: fakeRepo(), llm, whatsapp: fakeWhatsapp(), fetchPage }, async (post) => {
            const { body } = await post('/knowledge/extract-url', { tenant_id: 1, url: 'https://cliente.example/servicios' });
            assert.deepEqual(body.data.products_draft, [{ sku: 'W1', nombre: 'Web Pro', descripcion: '', precio: '300', moneda: 'USD' }]);
            assert.deepEqual(body.data.faqs_draft, [{ pregunta: '¿Envían?', respuesta: 'Sí, a todo el país.' }]);
            assert.doesNotMatch(llm.calls[0].messages[0].content, /x\(\)/);
            assert.equal((await post('/knowledge/extract-url', { tenant_id: 1, url: 'http://127.0.0.1:3102/send' })).body.error, 'url_blocked');
            assert.equal((await post('/knowledge/extract-url', { tenant_id: 1, url: 'file:///etc/passwd' })).body.error, 'url_invalid');
        });
    });

    it('SSRF: bloquea IPs privadas, metadata, DNS que resuelve a interno y redirecciones a interno', async () => {
        for (const ip of ['127.0.0.1', '10.1.2.3', '172.16.0.1', '192.168.1.1', '169.254.169.254', '100.64.0.1', '0.0.0.0', '::1', 'fd00::1', 'fe80::1', '::ffff:127.0.0.1']) {
            assert.ok(isBlockedIp(ip), ip);
        }
        assert.ok(!isBlockedIp('93.184.216.34'));
        const pub = async () => [{ address: '93.184.216.34' }];
        await assert.rejects(assertPublicUrl('http://localhost/x', pub), /url_blocked/);
        await assert.rejects(assertPublicUrl('http://[::1]/x', pub), /url_blocked/);
        await assert.rejects(assertPublicUrl('http://interno.example/', async () => [{ address: '93.184.216.34' }, { address: '10.0.0.5' }]), /url_blocked/);
        await assert.rejects(assertPublicUrl('ftp://x.example/'), /url_invalid/);

        const lookup = async (host) => [{ address: host === 'evil.example' ? '169.254.169.254' : '93.184.216.34' }];
        const fetchImpl = async () => new Response(null, { status: 302, headers: { location: 'http://evil.example/latest/meta-data' } });
        await assert.rejects(fetchPublicPage('https://ok.example/', { fetchImpl, lookup }), /url_blocked/);
    });
});

describe('Utilidades', () => {
    it('parseAmount y amountsIn leen formatos LatAm y US', () => {
        assert.equal(parseAmount('1.500,50'), 1500.5);
        assert.equal(parseAmount('1,500.50'), 1500.5);
        assert.equal(parseAmount('2,990'), 2990);
        assert.equal(parseAmount('120.5'), 120.5);
        assert.deepEqual(amountsIn('Cuesta $120 o 1.500,50 soles; son 3 unidades, S/ 45.90'), [120, 1500.5, 45.9]);
    });

    it('withinSchedule respeta días ISO y rango horario', () => {
        const monday10 = new Date(2026, 11, 7, 10, 0);
        const h = { dias: [1, 2, 3, 4, 5], desde: '09:00', hasta: '18:00' };
        assert.ok(withinSchedule({ horario_json: JSON.stringify(h) }, monday10));
        assert.ok(!withinSchedule({ horario_json: h }, new Date(2026, 11, 6, 10, 0)), 'domingo');
        assert.ok(!withinSchedule({ horario_json: h }, new Date(2026, 11, 7, 18, 0)));
        assert.ok(withinSchedule({ horario_json: { desde: '22:00', hasta: '06:00' } }, new Date(2026, 11, 7, 23, 0)));
        assert.ok(withinSchedule({ horario_json: null }, monday10));
    });

    it('chunkText, rank, htmlToText y parseJsonLoose', () => {
        const chunks = chunkText('palabra '.repeat(300), 800, 120);
        assert.ok(chunks.length >= 3 && chunks.every((c) => c.length <= 800));
        const items = [{ t: 'Garantía de 30 días' }, { t: 'Envíos a todo el país' }];
        assert.deepEqual(rank('¿qué garantia tienen?', items, (i) => i.t), [items[0]]);
        assert.equal(htmlToText('<style>a{}</style><p>Hola&nbsp;&amp; chau</p>'), 'Hola & chau');
        assert.deepEqual(parseJsonLoose('```json\n{"reply":"hola"}\n```'), { reply: 'hola' });
        assert.equal(parseJsonLoose('nada'), null);
    });
});
