const { describe, it, before, after } = require('node:test');
const assert = require('node:assert/strict');
const http = require('node:http');

const { loadConfig } = require('../src/config');
const { createApp } = require('../src/app');
const { normalizePhone, callingCode, extractSocialLinks } = require('../src/phone');
const { processSearchJob } = require('../src/worker');
const { extractFromHtmlHeuristic } = require('../src/scrapers/directoryScraper');

function requestJson(baseUrl, method, path, { headers = {}, body } = {}) {
  return new Promise((resolve, reject) => {
    const url = new URL(path, baseUrl);
    const payload = body !== undefined ? JSON.stringify(body) : null;
    const req = http.request(
      url,
      {
        method,
        headers: {
          ...(payload ? { 'Content-Type': 'application/json', 'Content-Length': Buffer.byteLength(payload) } : {}),
          ...headers,
        },
      },
      (res) => {
        let data = '';
        res.on('data', (chunk) => {
          data += chunk;
        });
        res.on('end', () => {
          resolve({
            status: res.statusCode,
            body: data ? JSON.parse(data) : null,
          });
        });
      }
    );
    req.on('error', reject);
    if (payload) req.write(payload);
    req.end();
  });
}

describe('ARM Scraper HTTP API', () => {
  const TEST_TOKEN = 'test-internal-token-123';
  const enqueuedJobs = [];
  let server;
  let baseUrl;

  const mockDb = {
    async query(sql, params) {
      if (sql.includes('FROM searches WHERE id = ?')) {
        if (params[0] === 123) {
          return [{ estado: 'done' }];
        }
        return [];
      }
      if (sql.includes('COUNT(*) AS encontrados FROM findings')) {
        return [{ encontrados: 42 }];
      }
      return [];
    },
  };

  before(async () => {
    const app = createApp({
      internalToken: TEST_TOKEN,
      db: mockDb,
      enqueue: (job) => {
        enqueuedJobs.push(job);
        return Promise.resolve();
      },
    });

    await new Promise((resolve) => {
      server = app.listen(0, '127.0.0.1', () => {
        const addr = server.address();
        baseUrl = `http://127.0.0.1:${addr.port}`;
        resolve();
      });
    });
  });

  after(async () => {
    await new Promise((resolve) => server.close(resolve));
  });

  it('rejects requests without X-Internal-Token with 401', async () => {
    const resMissing = await requestJson(baseUrl, 'POST', '/scrape', {
      body: { search_id: 1, rubro: 'dentistas', zona: 'Palermo', fuentes: ['google_maps'] },
    });
    assert.equal(resMissing.status, 401);
    assert.equal(resMissing.body.ok, false);

    const resWrong = await requestJson(baseUrl, 'GET', '/scrape/123/status', {
      headers: { 'X-Internal-Token': 'wrong-token' },
    });
    assert.equal(resWrong.status, 401);
    assert.equal(resWrong.body.ok, false);
  });

  it('accepts POST /scrape with valid token and enqueues job', async () => {
    enqueuedJobs.length = 0;
    const res = await requestJson(baseUrl, 'POST', '/scrape', {
      headers: { 'X-Internal-Token': TEST_TOKEN },
      body: {
        search_id: 123,
        rubro: 'dentistas',
        zona: 'Palermo, Buenos Aires',
        fuentes: ['google_maps', 'directorios'],
        max_results: 60,
      },
    });

    assert.equal(res.status, 200);
    assert.deepEqual(res.body, { ok: true, data: { queued: true }, error: null });
    assert.equal(enqueuedJobs.length, 1);
    assert.equal(enqueuedJobs[0].search_id, 123);
    assert.equal(enqueuedJobs[0].max_results, 60);
  });

  it('returns 400 on invalid POST /scrape payload', async () => {
    const res = await requestJson(baseUrl, 'POST', '/scrape', {
      headers: { 'X-Internal-Token': TEST_TOKEN },
      body: { search_id: -1, rubro: '', zona: 'Palermo', fuentes: [] },
    });
    assert.equal(res.status, 400);
    assert.equal(res.body.ok, false);
  });

  it('returns status and encontrados on GET /scrape/:search_id/status', async () => {
    const res = await requestJson(baseUrl, 'GET', '/scrape/123/status', {
      headers: { 'X-Internal-Token': TEST_TOKEN },
    });
    assert.equal(res.status, 200);
    assert.deepEqual(res.body, {
      ok: true,
      data: { status: 'done', encontrados: 42 },
      error: null,
    });

    const notFound = await requestJson(baseUrl, 'GET', '/scrape/999/status', {
      headers: { 'X-Internal-Token': TEST_TOKEN },
    });
    assert.equal(notFound.status, 404);
  });
});

describe('Phone normalization, dedupe, and worker', () => {
  it('normalizes phone numbers consistently to E.164-like format', () => {
    assert.equal(normalizePhone('+54 9 11 4555-1234'), '+5491145551234');
    assert.equal(normalizePhone('011 4555-1234'), '+541145551234');
    assert.equal(normalizePhone('(11) 4555-1234'), '+541145551234');
    assert.equal(normalizePhone('0054 11 4555 1234'), '+541145551234');
    assert.equal(normalizePhone('123'), null);
    assert.equal(normalizePhone(null), null);
  });

  it('deduplicates findings by normalized (tenant_id, telefono) before INSERT', async () => {
    const insertedRows = [];
    const statusUpdates = [];
    // Simulate one existing finding in tenant 7 with +541145550000
    const existingPhones = new Set(['7:+541145550000']);

    const mockDb = {
      async query(sql, params) {
        if (sql.startsWith('SELECT id, tenant_id, rubro, zona, fuentes FROM searches')) {
          return [
            {
              id: 55,
              tenant_id: 7,
              rubro: 'dentistas',
              zona: 'Palermo',
              fuentes: JSON.stringify(['google_maps']),
            },
          ];
        }
        if (sql.startsWith('UPDATE searches SET estado')) {
          statusUpdates.push({ sql, params });
          return { affectedRows: 1 };
        }
        if (sql.startsWith('SELECT id FROM findings WHERE tenant_id = ? AND telefono = ?')) {
          const key = `${params[0]}:${params[1]}`;
          return existingPhones.has(key) ? [{ id: 1 }] : [];
        }
        if (sql.startsWith('INSERT INTO findings')) {
          insertedRows.push(params);
          if (params[3]) existingPhones.add(`${params[0]}:${params[3]}`);
          return { insertId: insertedRows.length };
        }
        return [];
      },
    };

    const mockMapsScraper = async () => [
      { nombre: 'Clinica Existente', telefono: '011 4555-0000', fuente: 'google_maps' },
      { nombre: 'Clinica Nueva A', telefono: '(11) 4555-1111', fuente: 'google_maps' },
      { nombre: 'Clinica Duplicada En Batch', telefono: '+54 11 4555 1111', fuente: 'google_maps' },
      { nombre: 'Clinica Sin Telefono', telefono: null, fuente: 'google_maps' },
    ];

    const result = await processSearchJob(
      { search_id: 55, rubro: 'dentistas', zona: 'Palermo', fuentes: ['google_maps'], max_results: 60 },
      { db: mockDb, mapsScraper: mockMapsScraper }
    );

    // Only Clinica Nueva A (+541145551111) and Clinica Sin Telefono should be inserted
    assert.equal(result.inserted, 2);
    assert.equal(insertedRows.length, 2);
    assert.equal(insertedRows[0][2], 'Clinica Nueva A');
    assert.equal(insertedRows[0][3], '+541145551111');
    assert.equal(insertedRows[1][2], 'Clinica Sin Telefono');
    assert.equal(insertedRows[1][3], null);

    // State transitions: running -> done
    assert.equal(statusUpdates.length, 2);
    assert.ok(statusUpdates[0].sql.includes("estado = 'running'"));
    assert.ok(statusUpdates[1].sql.includes("estado = 'done'"));
  });

  it('uses the tenant country for local phones and writes UTC timestamps', async () => {
    assert.equal(callingCode('ni'), '505');
    assert.equal(callingCode('Narnia'), '54');
    assert.equal(normalizePhone('8956 7142', '505'), '+50589567142');
    assert.equal(normalizePhone('+505 8956 7142', '54'), '+50589567142');

    const sqls = [];
    const inserted = [];
    const mockDb = {
      async query(sql, params) {
        sqls.push(sql);
        if (sql.startsWith('SELECT id, tenant_id, rubro, zona, fuentes FROM searches')) {
          return [{ id: 9, tenant_id: 3, rubro: 'dentistas', zona: 'Managua', fuentes: '["google_maps"]' }];
        }
        if (sql.startsWith('SELECT pais FROM tenants')) return [{ pais: 'NI' }];
        if (sql.startsWith('INSERT INTO findings')) inserted.push(params);
        return [];
      },
    };
    // Google Maps entrega el teléfono en formato local, sin prefijo de país.
    const mapsScraper = async () => [{ nombre: 'Clínica Mongalo', telefono: '8956 7142', fuente: 'google_maps' }];

    await processSearchJob({ search_id: 9 }, { db: mockDb, mapsScraper });

    assert.equal(inserted[0][3], '+50589567142');
    assert.ok(sqls.every((s) => !s.includes('NOW()')), 'sin NOW(): la app guarda fechas en UTC');
    assert.ok(sqls.some((s) => s.includes('UTC_TIMESTAMP()')));
  });

  it('extracts business cards and social links via directory heuristic', () => {
    const html = `
      <div class="listing-card">
        <h3 class="title">Odonto Palermo</h3>
        <a href="tel:+54 11 4888-9999">Llamar</a>
        <a href="https://odontopalermo.com.ar">Web</a>
        <a href="https://www.instagram.com/odontopalermo/">IG</a>
      </div>
    `;
    const items = extractFromHtmlHeuristic(html, 'https://dir.example.com', {
      rubro: 'dentistas',
      zona: 'Palermo',
    });

    assert.equal(items.length, 1);
    assert.equal(items[0].nombre, 'Odonto Palermo');
    assert.equal(items[0].telefono, '+54 11 4888-9999');
    assert.equal(items[0].web, 'https://odontopalermo.com.ar');
    assert.deepEqual(items[0].sociales, {
      instagram: 'https://www.instagram.com/odontopalermo/',
    });
    assert.deepEqual(extractSocialLinks('Visit https://facebook.com/miempresa'), {
      facebook: 'https://facebook.com/miempresa',
    });
  });

  it('loads ARM_INTERNAL_TOKEN from repo .env by default', () => {
    const cfg = loadConfig();
    assert.equal(cfg.host, '127.0.0.1');
    assert.equal(cfg.port, 3101);
    assert.ok(cfg.internalToken.length > 0);
  });
});
