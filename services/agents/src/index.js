import mysql from 'mysql2/promise';
import { createApp } from './app.js';
import { loadConfig } from './config.js';
import { createLlm } from './llm.js';
import { AgentsRepository } from './repository.js';

const config = loadConfig();

if (!config.internalToken) {
    console.error('[agents] ARM_INTERNAL_TOKEN no está configurado en .env');
    process.exit(1);
}

const pool = mysql.createPool(config.db);

// Cliente de services/whatsapp (API_INTERNA §2). Nunca lanza: devuelve {ok:false, error}.
const whatsapp = {
    async send(payload) {
        try {
            const res = await fetch(`${config.whatsappUrl}/send`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Internal-Token': config.internalToken },
                body: JSON.stringify(payload),
                signal: AbortSignal.timeout(30000),
            });
            const data = await res.json().catch(() => ({}));
            return { ok: data.ok === true, wa_msg_id: data.data?.wa_msg_id ?? data.wa_msg_id ?? null, error: data.error || null };
        } catch {
            return { ok: false, wa_msg_id: null, error: 'whatsapp_unavailable' };
        }
    },
};

const app = createApp({
    internalToken: config.internalToken,
    deps: {
        repo: new AgentsRepository(pool),
        llm: createLlm({ ...config.llm, internalToken: config.internalToken }),
        whatsapp,
        knowledgeDir: config.knowledgeDir,
    },
});

const server = app.listen(config.port, config.host, () => {
    console.log(`[agents] Escuchando en http://${config.host}:${config.port}`);
});

async function shutdown() {
    server.close();
    await pool.end();
    process.exit(0);
}

process.on('SIGINT', shutdown);
process.on('SIGTERM', shutdown);
