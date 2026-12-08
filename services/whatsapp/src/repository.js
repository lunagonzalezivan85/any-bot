/**
 * Normaliza un número telefónico dejando solo dígitos para comparación segura.
 */
export function normalizeDigits(phone) {
    return String(phone || '').replace(/\D+/g, '');
}

/**
 * Repositorio de acceso a datos para el microservicio WhatsApp.
 * Todas las consultas filtran explícitamente por tenant_id y usan placeholders ?.
 */
export class WaRepository {
    constructor(pool) {
        this.pool = pool;
    }

    async upsertSession(tenantId, { estado, telefono = null, touchQrAt = false }) {
        const sql = `
            INSERT INTO wa_sessions (tenant_id, telefono, estado, ultimo_qr_at, updated_at)
            VALUES (?, ?, ?, ${touchQrAt ? 'UTC_TIMESTAMP()' : 'NULL'}, UTC_TIMESTAMP())
            ON DUPLICATE KEY UPDATE
                estado = VALUES(estado),
                telefono = COALESCE(VALUES(telefono), telefono),
                ultimo_qr_at = ${touchQrAt ? 'UTC_TIMESTAMP()' : 'ultimo_qr_at'},
                updated_at = UTC_TIMESTAMP()
        `;
        await this.pool.execute(sql, [tenantId, telefono, estado]);
    }

    async clearSession(tenantId) {
        const sql = `
            INSERT INTO wa_sessions (tenant_id, telefono, estado, ultimo_qr_at, updated_at)
            VALUES (?, NULL, 'disconnected', NULL, UTC_TIMESTAMP())
            ON DUPLICATE KEY UPDATE
                telefono = NULL,
                estado = 'disconnected',
                updated_at = UTC_TIMESTAMP()
        `;
        await this.pool.execute(sql, [tenantId]);
    }

    async findProspectById(tenantId, prospectId) {
        const [rows] = await this.pool.execute(
            'SELECT id, tenant_id, assigned_to, nombre, telefono, wa_valid FROM prospects WHERE id = ? AND tenant_id = ? AND deleted_at IS NULL LIMIT 1',
            [prospectId, tenantId]
        );
        return rows[0] || null;
    }

    async findProspectByPhone(tenantId, rawPhone) {
        const target = normalizeDigits(rawPhone);
        if (!target) return null;

        const [rows] = await this.pool.execute(
            'SELECT id, tenant_id, assigned_to, nombre, telefono FROM prospects WHERE tenant_id = ? AND telefono IS NOT NULL AND deleted_at IS NULL',
            [tenantId]
        );

        return rows.find((row) => {
            const candidate = normalizeDigits(row.telefono);
            return candidate && (candidate === target || candidate.endsWith(target) || target.endsWith(candidate));
        }) || null;
    }

    async markProspectInvalidWa(tenantId, prospectId) {
        await this.pool.execute(
            'UPDATE prospects SET wa_valid = 0, updated_at = UTC_TIMESTAMP() WHERE id = ? AND tenant_id = ?',
            [prospectId, tenantId]
        );
    }

    async hasExistingConversation(tenantId, prospectId) {
        const [rows] = await this.pool.execute(
            'SELECT 1 AS found FROM wa_messages WHERE tenant_id = ? AND prospect_id = ? LIMIT 1',
            [tenantId, prospectId]
        );
        return rows.length > 0;
    }

    async getDailyLimitInfo(tenantId, dateUtc) {
        const [planRows] = await this.pool.execute(
            `SELECT p.max_conv_wa_dia
             FROM tenants t
             INNER JOIN plans p ON p.id = t.plan_id
             WHERE t.id = ?
             LIMIT 1`,
            [tenantId]
        );
        const maxPerDay = planRows[0] ? Number(planRows[0].max_conv_wa_dia) : 0;

        const [usageRows] = await this.pool.execute(
            'SELECT conversaciones_nuevas FROM wa_daily_usage WHERE tenant_id = ? AND fecha = ? LIMIT 1',
            [tenantId, dateUtc]
        );
        const usedToday = usageRows[0] ? Number(usageRows[0].conversaciones_nuevas) : 0;

        return { maxPerDay, usedToday };
    }

    async incrementDailyUsage(tenantId, dateUtc) {
        await this.pool.execute(
            `INSERT INTO wa_daily_usage (tenant_id, fecha, conversaciones_nuevas)
             VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE conversaciones_nuevas = conversaciones_nuevas + 1`,
            [tenantId, dateUtc]
        );
    }

    async insertMessage({ tenantId, prospectId, userId = null, direccion, tipo, cuerpo = null, mediaPath = null, estado, waMsgId = null }) {
        const [result] = await this.pool.execute(
            `INSERT INTO wa_messages
                (tenant_id, prospect_id, user_id, direccion, tipo, cuerpo, media_path, estado, wa_msg_id, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())`,
            [tenantId, prospectId, userId, direccion, tipo, cuerpo, mediaPath, estado, waMsgId]
        );
        return result.insertId;
    }

    async insertNotification({ tenantId, userId = null, tipo, payload }) {
        const [result] = await this.pool.execute(
            `INSERT INTO notifications (tenant_id, user_id, tipo, payload, leida, created_at)
             VALUES (?, ?, ?, ?, 0, UTC_TIMESTAMP())`,
            [tenantId, userId, tipo, JSON.stringify(payload)]
        );
        return result.insertId;
    }

    async countUnreadConversations(tenantId) {
        const [rows] = await this.pool.execute(
            `SELECT COUNT(DISTINCT prospect_id) AS total
             FROM wa_messages
             WHERE tenant_id = ? AND direccion = 'in' AND estado != 'read'`,
            [tenantId]
        );
        return rows[0] ? Number(rows[0].total) : 0;
    }
}
