const { normalizePhone, callingCode } = require('./phone');
const { scrapeGoogleMaps } = require('./scrapers/mapsScraper');
const { scrapeDirectories } = require('./scrapers/directoryScraper');

/**
 * Processes a single scraping job:
 * 1. Marks searches.estado = 'running'
 * 2. Executes configured scrapers (google_maps, directorios)
 * 3. Normalizes phone numbers (country = tenants.pais) and deduplicates by (tenant_id, telefono)
 * 4. Inserts unique findings and marks searches.estado = 'done' (or 'error')
 */
async function processSearchJob(job, deps) {
  const { db, mapsScraper = scrapeGoogleMaps, directoryScraper = scrapeDirectories } = deps;
  const searchId = Number(job.search_id);
  const maxResults = Math.min(Math.max(Number(job.max_results) || 60, 1), 200);

  const searchRows = await db.query(
    'SELECT id, tenant_id, rubro, zona, fuentes FROM searches WHERE id = ? LIMIT 1',
    [searchId]
  );

  if (!searchRows || searchRows.length === 0) {
    throw new Error(`Search ${searchId} not found`);
  }

  const search = searchRows[0];
  const tenantId = Number(search.tenant_id);
  const rubro = job.rubro || search.rubro;
  const zona = job.zona || search.zona;
  const fuentes = Array.isArray(job.fuentes)
    ? job.fuentes
    : typeof search.fuentes === 'string'
      ? JSON.parse(search.fuentes)
      : [];

  const tenantRows = await db.query('SELECT pais FROM tenants WHERE id = ? LIMIT 1', [tenantId]);
  const countryCode = callingCode(tenantRows && tenantRows[0] ? tenantRows[0].pais : null);

  await db.query(
    "UPDATE searches SET estado = 'running', error_msg = NULL, updated_at = UTC_TIMESTAMP() WHERE id = ?",
    [searchId]
  );

  try {
    const rawFindings = [];

    if (fuentes.includes('google_maps')) {
      const mapsItems = await mapsScraper({ rubro, zona, maxResults });
      rawFindings.push(...mapsItems);
    }

    if (fuentes.includes('directorios') && rawFindings.length < maxResults) {
      const dirs = await db.query(
        'SELECT id, nombre, url_base, pais, selectores FROM directories WHERE tenant_id = ? AND activo = 1',
        [tenantId]
      );
      const dirItems = await directoryScraper({
        rubro,
        zona,
        directories: dirs,
        maxResults: maxResults - rawFindings.length,
      });
      rawFindings.push(...dirItems);
    }

    const seenPhones = new Set();
    let inserted = 0;

    for (const item of rawFindings.slice(0, maxResults)) {
      const normalizedPhone = normalizePhone(item.telefono, countryCode);

      if (normalizedPhone) {
        if (seenPhones.has(normalizedPhone)) continue;

        const existing = await db.query(
          'SELECT id FROM findings WHERE tenant_id = ? AND telefono = ? LIMIT 1',
          [tenantId, normalizedPhone]
        );
        if (existing && existing.length > 0) {
          seenPhones.add(normalizedPhone);
          continue;
        }
        seenPhones.add(normalizedPhone);
      }

      await db.query(
        `INSERT INTO findings (
          tenant_id, search_id, nombre, telefono, web, direccion,
          rubro, zona, rating, num_resenas, resenas, sociales,
          fuente, fuente_url, convertido, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, UTC_TIMESTAMP())`,
        [
          tenantId,
          searchId,
          String(item.nombre || 'Sin nombre').slice(0, 180),
          normalizedPhone,
          item.web ? String(item.web).slice(0, 255) : null,
          item.direccion ? String(item.direccion).slice(0, 255) : null,
          item.rubro ? String(item.rubro).slice(0, 120) : rubro,
          item.zona ? String(item.zona).slice(0, 150) : zona,
          item.rating !== undefined && item.rating !== null ? Number(item.rating) : null,
          Number(item.num_resenas || 0),
          item.resenas ? JSON.stringify(item.resenas) : null,
          item.sociales ? JSON.stringify(item.sociales) : null,
          String(item.fuente || 'scraper').slice(0, 60),
          item.fuente_url ? String(item.fuente_url).slice(0, 500) : null,
        ]
      );
      inserted += 1;
    }

    await db.query(
      "UPDATE searches SET estado = 'done', updated_at = UTC_TIMESTAMP() WHERE id = ?",
      [searchId]
    );

    return { inserted };
  } catch (err) {
    const errorMsg = String(err && err.message ? err.message : err).slice(0, 255);
    await db.query(
      "UPDATE searches SET estado = 'error', error_msg = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?",
      [errorMsg, searchId]
    );
    throw err;
  }
}

/**
 * Creates a lightweight sequential async job queue for scraping tasks.
 */
function createQueue(deps) {
  let chain = Promise.resolve();

  return function enqueue(job) {
    chain = chain
      .then(() => processSearchJob(job, deps))
      .catch(() => {
        // Errors are already persisted to searches.estado = 'error'
      });
    return chain;
  };
}

module.exports = { processSearchJob, createQueue };
