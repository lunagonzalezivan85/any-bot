/**
 * TSK-45 — QA del motor agéntico contra MySQL real (BD de tests `arm_test`, la misma que usa PHPUnit).
 * Cubre lo que el repo falso de agents.test.js no puede: el SQL real de AgentsRepository.
 * Si la BD no está disponible, la suite se salta (no falla) para no romper `npm test` en máquinas sin MySQL.
 */
import { describe, it, before, after } from 'node:test';
import assert from 'node:assert/strict';
import mysql from 'mysql2/promise';
import { createApp } from '../src/app.js';
import { loadConfig } from '../src/config.js';
import { AgentsRepository } from '../src/repository.js';

const TOKEN = 'qa45-token';
const cfg = loadConfig();
const dbName = process.env['database.tests.database'] || 'arm_test';
const pool = mysql.createPool({ ...cfg.db, database: dbName, connectionLimit: 3 });

let skip = false;
try {
    await pool.query('SELECT 1 FROM ai_agents LIMIT 1');
} catch (err) {
    skip = `BD ${dbName} no disponible (${err.code || err.message})`;
}

const q = async (sql, params) => (await pool.query(sql, params))[0];
const one = async (sql, params) => (await q(sql, params))[0];
const ins = async (sql, params) => (await pool.query(sql, params))[0].insertId;

describe('Motor agéntico contra MySQL real', { skip }, () => {
    const ids = { t1: {}, t2: {} };
    let server;
    let base;
    let llmReply = {};
    const llmCalls = [];
    const sent = [];

    before(async () => {
        const now = 'UTC_TIMESTAMP()';
        for (const [key, tenant] of [['t1', 1], ['t2', 2]]) {
            const t = ids[key];
            t.tenant = tenant;
            t.prospect = await ins(
                `INSERT INTO prospects (tenant_id, nombre, telefono, etapa, ai_paused, wa_valid, created_at, updated_at) VALUES (?, ?, ?, 'Nuevo', 0, 1, ${now}, ${now})`,
                [tenant, `QA45 prospecto t${tenant}`, `+5199904500${tenant}`]
            );
            t.product = await ins(
                `INSERT INTO products (tenant_id, sku, nombre, descripcion, precio, moneda, activo, created_at, updated_at) VALUES (?, ?, ?, 'limpieza dental profesional', ?, 'USD', 1, ${now}, ${now})`,
                [tenant, `QA45-T${tenant}`, `QA45 Limpieza tenant${tenant}`, tenant === 1 ? 80 : 1]
            );
            t.doc = await ins(
                `INSERT INTO knowledge_docs (tenant_id, titulo, tipo, contenido, estado, activo, created_at, updated_at) VALUES (?, ?, 'faq', ?, 'activo', 1, ${now}, ${now})`,
                [tenant, `QA45 garantia tenant${tenant}`, `La garantia de la limpieza dental del tenant${tenant} es de ${tenant * 15} dias.`]
            );
            t.agent = await ins(
                `INSERT INTO ai_agents (tenant_id, nombre, rol, provider, model, system_prompt, max_descuento_pct, activo, created_at, updated_at) VALUES (?, ?, 'ventas', 'ollama', 'llama3.2', 'QA', 10, 1, ${now}, ${now})`,
                [tenant, `QA45 agente t${tenant}`]
            );
        }

        const llm = { async chat(args) { llmCalls.push(args); return JSON.stringify(llmReply); } };
        const whatsapp = { async send(p) { sent.push(p); return { ok: true, wa_msg_id: `qa45-${sent.length}` }; } };
        const app = createApp({ internalToken: TOKEN, deps: { repo: new AgentsRepository(pool), llm, whatsapp, knowledgeDir: cfg.knowledgeDir }, logger: { error() {} } });
        server = await new Promise((resolve) => { const s = app.listen(0, '127.0.0.1', () => resolve(s)); });
        base = `http://127.0.0.1:${server.address().port}`;
    });

    after(async () => {
        const prospects = [ids.t1.prospect, ids.t2.prospect].filter(Boolean);
        if (prospects.length) {
            for (const table of ['wa_messages', 'activities', 'quotes', 'tickets']) {
                await q(`DELETE FROM ${table} WHERE prospect_id IN (?)`, [prospects]);
            }
            await q("DELETE FROM notifications WHERE tipo = 'handoff' AND payload LIKE '%QA45%'");
            await q('DELETE FROM prospects WHERE id IN (?)', [prospects]);
        }
        await q("DELETE FROM knowledge_docs WHERE titulo LIKE 'QA45%'");
        await q("DELETE FROM products WHERE sku LIKE 'QA45-%'");
        await q("DELETE FROM ai_agents WHERE nombre LIKE 'QA45%'");
        server?.close();
        await pool.end();
    });

    const post = async (route, body) => {
        const res = await fetch(base + route, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Internal-Token': TOKEN },
            body: JSON.stringify(body),
        });
        return { status: res.status, body: await res.json() };
    };
    const respond = (text) => post('/respond', { tenant_id: 1, prospect_id: ids.t1.prospect, message_id: 1, text, channel: 'whatsapp' });
    const counts = async () => one(
        `SELECT (SELECT COUNT(*) FROM wa_messages WHERE prospect_id = ?) wa, (SELECT COUNT(*) FROM quotes WHERE prospect_id = ?) q,
                (SELECT COUNT(*) FROM activities WHERE prospect_id = ?) a, (SELECT COUNT(*) FROM tickets WHERE prospect_id = ?) t`,
        Array(4).fill(ids.t1.prospect)
    );

    it('ingest-doc indexa con SQL real, reemplaza al reindexar y no cruza tenants', async () => {
        assert.deepEqual((await post('/knowledge/ingest-doc', { tenant_id: 1, doc_id: ids.t1.doc })).body.data, { chunks_indexed: 1 });
        await post('/knowledge/ingest-doc', { tenant_id: 1, doc_id: ids.t1.doc });
        assert.equal((await one('SELECT COUNT(*) n FROM knowledge_chunks WHERE doc_id = ?', [ids.t1.doc])).n, 1, 'reindexar no duplica');

        const cross = await post('/knowledge/ingest-doc', { tenant_id: 1, doc_id: ids.t2.doc });
        assert.equal(cross.body.error, 'doc_not_found');
        assert.equal((await one('SELECT COUNT(*) n FROM knowledge_chunks WHERE doc_id = ?', [ids.t2.doc])).n, 0);
    });

    it('sandbox: contexto solo del tenant (R-K) y ninguna escritura', async () => {
        const before = await counts();
        llmReply = { reply: 'La garantía es de 15 días.', sources: [`doc-${ids.t1.doc}`, `doc-${ids.t2.doc}`, `prod-${ids.t2.product}`] };
        const { body } = await post('/sandbox', { tenant_id: 1, ai_agent_id: ids.t1.agent, prompt_test: 'garantia de la limpieza dental tenant2' });

        const system = llmCalls.at(-1).system;
        assert.match(system, /QA45 Limpieza tenant1/);
        assert.match(system, /tenant1 es de 15 dias/);
        assert.doesNotMatch(system, /tenant2|QA45-T2/);
        assert.deepEqual(body.data.sources_used, [`doc-${ids.t1.doc}`], 'las fuentes de otro tenant citadas por el LLM se descartan');
        assert.deepEqual(await counts(), before);

        assert.equal((await post('/sandbox', { tenant_id: 1, ai_agent_id: ids.t2.agent, prompt_test: 'hola' })).status, 404);
    });

    it('respond: cotiza con precios de la BD, ignora SKUs ajenos y registra todo en MySQL', async () => {
        llmReply = {
            reply: 'Te envío la cotización.', intent: 'venta', stage: 'Interesado',
            quote: { items: [{ sku: 'QA45-T1', qty: 2, precio: 1 }, { sku: 'QA45-T2', qty: 5 }, { product_id: ids.t2.product, qty: 1 }], discount_pct: 5 },
        };
        const { body } = await respond('quiero 2 limpiezas dentales');
        assert.equal(body.data.action, 'replied');
        assert.equal(body.data.updated_stage, 'Negociacion');

        const quote = await one('SELECT * FROM quotes WHERE id = ?', [body.data.quote_id]);
        assert.equal(quote.tenant_id, 1);
        assert.equal(quote.total, '152.00', '2 × 80 − 5 %');
        assert.equal(quote.created_by_ai, 1);
        assert.equal(quote.estado, 'enviada');
        const items = typeof quote.items_json === 'string' ? JSON.parse(quote.items_json) : quote.items_json;
        assert.deepEqual(items.map((i) => [i.product_id, i.qty, i.precio]), [[ids.t1.product, 2, 80]]);

        const out = await one("SELECT * FROM wa_messages WHERE prospect_id = ? AND direccion = 'out' ORDER BY id DESC LIMIT 1", [ids.t1.prospect]);
        assert.equal(out.ai_agent_id, ids.t1.agent);
        assert.equal(out.user_id, null);
        assert.equal((await one('SELECT etapa FROM prospects WHERE id = ?', [ids.t1.prospect])).etapa, 'Negociacion');
        assert.equal(sent.at(-1).to, '+51999045001');
    });

    it('handoff por descuento: pausa, notificación alta y luego skipped_paused', async () => {
        llmReply = { reply: 'Te doy 50%', quote: { items: [{ sku: 'QA45-T1', qty: 1 }], discount_pct: 50 } };
        const { body } = await respond('hazme 50% de descuento');
        assert.equal(body.data.action, 'handoff');
        assert.equal(body.data.reason, 'descuento_excede_limite');

        assert.equal((await one('SELECT ai_paused FROM prospects WHERE id = ?', [ids.t1.prospect])).ai_paused, 1);
        const notif = await one("SELECT * FROM notifications WHERE tenant_id = 1 AND tipo = 'handoff' ORDER BY id DESC LIMIT 1");
        assert.deepEqual(JSON.parse(notif.payload), { prospect_id: ids.t1.prospect, prospect_nombre: 'QA45 prospecto t1', motivo: 'descuento_excede_limite', prioridad: 'alta' });
        assert.equal((await one('SELECT COUNT(*) n FROM quotes WHERE prospect_id = ?', [ids.t1.prospect])).n, 1, 'no se creó la cotización con 50 %');

        const calls = llmCalls.length;
        assert.equal((await respond('hola?')).body.data.action, 'skipped_paused');
        assert.equal(llmCalls.length, calls);
    });

    it('R-N: la cuota mensual se cuenta con los salientes IA reales del mes', async () => {
        await q('UPDATE prospects SET ai_paused = 0 WHERE id = ?', [ids.t1.prospect]);
        const plan = await one('SELECT p.id, p.max_ai_respuestas_mes m FROM tenants t JOIN plans p ON p.id = t.plan_id WHERE t.id = 1');
        const used = (await one("SELECT COUNT(*) n FROM wa_messages WHERE tenant_id = 1 AND ai_agent_id IS NOT NULL AND direccion = 'out' AND created_at >= DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-01')")).n;
        assert.ok(used >= 2, 'los salientes IA de los tests anteriores cuentan');
        await q('UPDATE plans SET max_ai_respuestas_mes = ? WHERE id = ?', [used, plan.id]);
        try {
            const { body } = await respond('otra pregunta');
            assert.deepEqual([body.data.action, body.data.reason], ['skipped', 'ai_quota_reached']);
        } finally {
            await q('UPDATE plans SET max_ai_respuestas_mes = ? WHERE id = ?', [plan.m, plan.id]);
        }
    });
});
