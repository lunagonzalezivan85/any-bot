const { loadConfig } = require('./config');
const { createDb } = require('./db');
const { createQueue } = require('./worker');
const { createApp } = require('./app');

const config = loadConfig();
const db = createDb(config.db);
const enqueue = createQueue({ db });

const app = createApp({
  internalToken: config.internalToken,
  db,
  enqueue,
});

// Listen strictly on 127.0.0.1 (API_INTERNA.md)
const server = app.listen(config.port, config.host, () => {
  console.log(`ARM Scraper listening on http://${config.host}:${config.port}`);
});

function shutdown() {
  server.close(async () => {
    await db.close();
    process.exit(0);
  });
}

process.on('SIGINT', shutdown);
process.on('SIGTERM', shutdown);
