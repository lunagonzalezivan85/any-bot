import path from 'node:path';
import { fileURLToPath } from 'node:url';
import dotenv from 'dotenv';

const __dirname = path.dirname(fileURLToPath(import.meta.url));

/**
 * Carga variables de entorno desde ../../.env (si existe) y construye la configuración del servicio.
 */
export function loadConfig(envPath = path.resolve(__dirname, '../../../.env')) {
    dotenv.config({ path: envPath, quiet: true });

    return {
        host: '127.0.0.1',
        port: Number(process.env.WA_SERVICE_PORT || 3102),
        internalToken: process.env.ARM_INTERNAL_TOKEN || '',
        authDir: process.env.WA_AUTH_DIR || path.resolve(__dirname, '../.wa_auth'),
        db: {
            host: process.env.DB_HOST || process.env['database.default.hostname'] || '127.0.0.1',
            port: Number(process.env.DB_PORT || process.env['database.default.port'] || 3306),
            user: process.env.DB_USER || process.env['database.default.username'] || 'root',
            password: process.env.DB_PASSWORD ?? process.env['database.default.password'] ?? '',
            database: process.env.DB_NAME || process.env['database.default.database'] || 'arm',
            waitForConnections: true,
            connectionLimit: 10,
        },
    };
}
