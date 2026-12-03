const path = require('path');
const fs = require('fs');
const dotenv = require('dotenv');

/**
 * Loads environment variables from ../../.env relative to services/scraper/
 * (or repo root) without overwriting already-set process.env values.
 */
function loadConfig(envPath) {
  const candidates = envPath
    ? [envPath]
    : [
        path.resolve(__dirname, '../../../.env'),
        path.resolve(process.cwd(), '../../.env'),
        path.resolve(process.cwd(), '.env'),
      ];

  for (const candidate of candidates) {
    if (fs.existsSync(candidate)) {
      dotenv.config({ path: candidate });
      break;
    }
  }

  return {
    host: '127.0.0.1',
    port: Number(process.env.SCRAPER_PORT || 3101),
    internalToken: process.env.ARM_INTERNAL_TOKEN || '',
    db: {
      host: process.env.DB_HOST || process.env['database.default.hostname'] || '127.0.0.1',
      port: Number(process.env.DB_PORT || process.env['database.default.port'] || 3306),
      database: process.env.DB_DATABASE || process.env['database.default.database'] || 'arm',
      user: process.env.DB_USER || process.env['database.default.username'] || 'root',
      password: process.env.DB_PASSWORD ?? process.env['database.default.password'] ?? '',
    },
  };
}

module.exports = { loadConfig };
