/**
 * Acceso a datos del motor agéntico. Toda consulta filtra por tenant_id y usa placeholders "?".
 * Escribe solo: prospects.etapa/ai_paused, activities, notifications, quotes, tickets,
 * knowledge_chunks y wa_messages salientes de la IA.
 */
export class AgentsRepository {
    constructor(pool) {
        this.pool = pool;
    }

    async #rows(sql, params) {
        const [rows] = await this.pool.query(sql, params);
        return rows;
    }

    async #one(sql, params) {
        return (await this.#rows(sql, params))[0] || null;
    }

    getProspect(tenantId, prospectId) {
        return this.#one(
            'SELECT id, tenant_id, nombre, telefono, etapa, ai_paused, assigned_to, wa_valid FROM prospects WHERE id = ? AND tenant_id = ? AND deleted_at IS NULL LIMIT 1',
            [prospectId, tenantId]
        );
    }

    getAgent(tenantId, agentId) {
        return this.#one(
            'SELECT a.*, k.api_key_enc AS llm_api_key_enc FROM ai_agents a LEFT JOIN llm_keys k ON k.id = a.llm_key_id AND k.tenant_id = a.tenant_id AND k.activo = 1 WHERE a.id = ? AND a.tenant_id = ? LIMIT 1',
            [agentId, tenantId]
        );
    }

    activeAgents(tenantId) {
        return this.#rows(
            'SELECT a.*, k.api_key_enc AS llm_api_key_enc FROM ai_agents a LEFT JOIN llm_keys k ON k.id = a.llm_key_id AND k.tenant_id = a.tenant_id AND k.activo = 1 WHERE a.tenant_id = ? AND a.activo = 1 ORDER BY a.id',
            [tenantId]
        );
    }

    anyAgent(tenantId) {
        return this.#one(
            'SELECT a.*, k.api_key_enc AS llm_api_key_enc FROM ai_agents a LEFT JOIN llm_keys k ON k.id = a.llm_key_id AND k.tenant_id = a.tenant_id AND k.activo = 1 WHERE a.tenant_id = ? ORDER BY a.activo DESC, a.id LIMIT 1',
            [tenantId]
        );
    }

    async monthlyAiUsage(tenantId, monthStartUtc) {
        const plan = await this.#one(
            'SELECT p.max_ai_respuestas_mes AS max FROM tenants t JOIN plans p ON p.id = t.plan_id WHERE t.id = ? LIMIT 1',
            [tenantId]
        );
        const used = await this.#one(
            "SELECT COUNT(*) AS n FROM wa_messages WHERE tenant_id = ? AND ai_agent_id IS NOT NULL AND direccion = 'out' AND created_at >= ?",
            [tenantId, monthStartUtc]
        );
        return { max: Number(plan?.max ?? 0), used: Number(used?.n ?? 0) };
    }

    async recentMessages(tenantId, prospectId, limit = 12) {
        const rows = await this.#rows(
            'SELECT direccion, cuerpo FROM wa_messages WHERE tenant_id = ? AND prospect_id = ? ORDER BY id DESC LIMIT ?',
            [tenantId, prospectId, limit]
        );
        return rows.reverse();
    }

    activeProducts(tenantId) {
        return this.#rows(
            'SELECT id, sku, nombre, descripcion, precio, moneda, stock, payment_url FROM products WHERE tenant_id = ? AND activo = 1 ORDER BY nombre LIMIT 500',
            [tenantId]
        );
    }

    /**
     * Fragmentos indexados de docs activos + docs activos aún sin indexar (contenido crudo).
     */
    async knowledge(tenantId) {
        const chunks = await this.#rows(
            `SELECT c.doc_id, c.chunk_index, c.texto, d.titulo, d.tipo
             FROM knowledge_chunks c JOIN knowledge_docs d ON d.id = c.doc_id AND d.tenant_id = c.tenant_id
             WHERE c.tenant_id = ? AND d.estado = 'activo' AND d.activo = 1`,
            [tenantId]
        );
        const pending = await this.#rows(
            `SELECT d.id AS doc_id, d.titulo, d.tipo, d.contenido
             FROM knowledge_docs d
             WHERE d.tenant_id = ? AND d.estado = 'activo' AND d.activo = 1 AND d.contenido IS NOT NULL
               AND NOT EXISTS (SELECT 1 FROM knowledge_chunks c WHERE c.doc_id = d.id)`,
            [tenantId]
        );
        return { chunks, pending };
    }

    getDoc(tenantId, docId) {
        return this.#one('SELECT * FROM knowledge_docs WHERE id = ? AND tenant_id = ? LIMIT 1', [docId, tenantId]);
    }

    async replaceChunks(tenantId, docId, chunks) {
        const conn = await this.pool.getConnection();
        try {
            await conn.beginTransaction();
            await conn.query('DELETE FROM knowledge_chunks WHERE tenant_id = ? AND doc_id = ?', [tenantId, docId]);
            if (chunks.length) {
                await conn.query(
                    'INSERT INTO knowledge_chunks (tenant_id, doc_id, chunk_index, texto, embedding_json, created_at) VALUES ?',
                    [chunks.map((texto, i) => [tenantId, docId, i, texto, null, new Date()])]
                );
            }
            await conn.commit();
        } catch (err) {
            await conn.rollback();
            throw err;
        } finally {
            conn.release();
        }
    }

    async updateStage(tenantId, prospectId, etapa) {
        await this.pool.query('UPDATE prospects SET etapa = ?, updated_at = UTC_TIMESTAMP() WHERE id = ? AND tenant_id = ?', [etapa, prospectId, tenantId]);
    }

    async pauseAi(tenantId, prospectId) {
        await this.pool.query('UPDATE prospects SET ai_paused = 1, updated_at = UTC_TIMESTAMP() WHERE id = ? AND tenant_id = ?', [prospectId, tenantId]);
    }

    async insertActivity(tenantId, prospectId, tipo, detalle) {
        await this.pool.query(
            'INSERT INTO activities (tenant_id, prospect_id, user_id, tipo, detalle, created_at) VALUES (?, ?, NULL, ?, ?, UTC_TIMESTAMP())',
            [tenantId, prospectId, tipo, String(detalle).slice(0, 500)]
        );
    }

    async insertNotification(tenantId, userId, tipo, payload) {
        await this.pool.query(
            'INSERT INTO notifications (tenant_id, user_id, tipo, payload, leida, created_at) VALUES (?, ?, ?, ?, 0, UTC_TIMESTAMP())',
            [tenantId, userId, tipo, JSON.stringify(payload)]
        );
    }

    async insertQuote(tenantId, prospectId, { items, discountPct, total, paymentUrl }) {
        const [res] = await this.pool.query(
            `INSERT INTO quotes (tenant_id, prospect_id, created_by_ai, items_json, descuento_pct, total, estado, payment_url, created_at, updated_at)
             VALUES (?, ?, 1, ?, ?, ?, 'enviada', ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())`,
            [tenantId, prospectId, JSON.stringify(items), discountPct, total, paymentUrl]
        );
        return res.insertId;
    }

    async insertTicket(tenantId, prospectId, { asunto, prioridad, descripcion, assignedTo }) {
        const [res] = await this.pool.query(
            `INSERT INTO tickets (tenant_id, prospect_id, assigned_to, asunto, descripcion, prioridad, estado, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, 'abierto', UTC_TIMESTAMP(), UTC_TIMESTAMP())`,
            [tenantId, prospectId, assignedTo, asunto, descripcion, prioridad]
        );
        return res.insertId;
    }

    async insertOutgoingMessage(tenantId, prospectId, agentId, cuerpo, waMsgId) {
        const [res] = await this.pool.query(
            `INSERT INTO wa_messages (tenant_id, prospect_id, user_id, ai_agent_id, direccion, tipo, cuerpo, estado, wa_msg_id, created_at)
             VALUES (?, ?, NULL, ?, 'out', 'text', ?, 'sent', ?, UTC_TIMESTAMP())`,
            [tenantId, prospectId, agentId, cuerpo, waMsgId]
        );
        return res.insertId;
    }
}
