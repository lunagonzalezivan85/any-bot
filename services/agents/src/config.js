import path from 'node:path';
import { fileURLToPath } from 'node:url';
import dotenv from 'dotenv';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const repoRoot = path.resolve(__dirname, '../../..');

/**
 * Configuración del motor agéntico desde el .env de la raíz del repo (mismo archivo que CI4).
 */
export function loadConfig(envPath = path.join(repoRoot, '.env')) {
    dotenv.config({ path: envPath, quiet: true });
    const env = process.env;

    return {
        host: '127.0.0.1',
        port: Number(env.AGENTS_PORT || 3103),
        internalToken: env.ARM_INTERNAL_TOKEN || '',
        whatsappUrl: (env.ARM_WHATSAPP_URL || 'http://127.0.0.1:3102').replace(/\/+$/, ''),
        knowledgeDir: env.ARM_KNOWLEDGE_DIR || path.join(repoRoot, 'writable', 'uploads', 'knowledge'),
        llm: {
            ollamaUrl: (env.OLLAMA_URL || 'http://127.0.0.1:11434').replace(/\/+$/, ''),
            openaiUrl: (env.OPENAI_BASE_URL || 'https://api.openai.com/v1').replace(/\/+$/, ''),
            openaiKey: env.OPENAI_API_KEY || '',
            geminiKey: env.GEMINI_API_KEY || '',
            defaultProvider: env.AGENTS_DEFAULT_PROVIDER || 'ollama',
            defaultModel: env.AGENTS_DEFAULT_MODEL || 'llama3.2',
            timeoutMs: Number(env.AGENTS_LLM_TIMEOUT_MS || 90000),
        },
        db: {
            host: env.DB_HOST || env['database.default.hostname'] || '127.0.0.1',
            port: Number(env.DB_PORT || env['database.default.port'] || 3306),
            user: env.DB_USER || env['database.default.username'] || 'root',
            password: env.DB_PASSWORD ?? env['database.default.password'] ?? '',
            database: env.DB_NAME || env['database.default.database'] || 'arm',
            waitForConnections: true,
            connectionLimit: 10,
            timezone: 'Z',
            dateStrings: true,
        },
    };
}
