import { loadConfig } from './config.js';
import { createDbPool } from './db.js';
import { WaRepository } from './repository.js';
import { createBaileysAdapter } from './whatsapp/baileysAdapter.js';
import { SessionManager } from './whatsapp/sessionManager.js';
import { createApp } from './app.js';

const config = loadConfig();

if (!config.internalToken) {
    console.error('[wa-service] ARM_INTERNAL_TOKEN no está configurado en .env');
    process.exit(1);
}

const pool = createDbPool(config.db);
const repo = new WaRepository(pool);
const adapter = createBaileysAdapter();
const sessionManager = new SessionManager({
    repo,
    adapter,
    authBaseDir: config.authDir,
});

const app = createApp({
    repo,
    sessionManager,
    internalToken: () => config.internalToken,
});

const server = app.listen(config.port, config.host, () => {
    console.log(`[wa-service] Escuchando en http://${config.host}:${config.port}`);
});

async function shutdown() {
    server.close();
    await pool.end();
    process.exit(0);
}

process.on('SIGINT', shutdown);
process.on('SIGTERM', shutdown);
