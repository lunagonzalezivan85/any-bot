const crypto = require('crypto');
const express = require('express');

/**
 * Constant-time token comparison to prevent timing attacks.
 */
function tokensMatch(expected, provided) {
  if (!expected || typeof provided !== 'string') return false;
  const a = Buffer.from(expected, 'utf8');
  const b = Buffer.from(provided, 'utf8');
  if (a.length !== b.length) return false;
  return crypto.timingSafeEqual(a, b);
}

/**
 * Creates the Express application for the internal scraper service.
 */
function createApp({ internalToken, db, enqueue }) {
  const app = express();
  app.use(express.json({ limit: '1mb' }));

  // Internal token auth middleware
  app.use((req, res, next) => {
    const token = req.get('X-Internal-Token');
    if (!tokensMatch(internalToken, token)) {
      return res.status(401).json({ ok: false, data: null, error: 'Unauthorized' });
    }
    return next();
  });

  app.post('/scrape', (req, res) => {
    const body = req.body || {};
    const searchId = Number(body.search_id);
    const rubro = typeof body.rubro === 'string' ? body.rubro.trim() : '';
    const zona = typeof body.zona === 'string' ? body.zona.trim() : '';
    const fuentes = Array.isArray(body.fuentes)
      ? body.fuentes.filter((f) => typeof f === 'string' && f.trim() !== '')
      : [];
    const maxResults =
      body.max_results !== undefined ? Number(body.max_results) : 60;

    if (!Number.isInteger(searchId) || searchId <= 0) {
      return res.status(400).json({ ok: false, data: null, error: 'Invalid search_id' });
    }
    if (!rubro || !zona) {
      return res.status(400).json({ ok: false, data: null, error: 'rubro and zona are required' });
    }
    if (fuentes.length === 0) {
      return res.status(400).json({ ok: false, data: null, error: 'fuentes must be a non-empty array' });
    }
    if (!Number.isInteger(maxResults) || maxResults <= 0) {
      return res.status(400).json({ ok: false, data: null, error: 'Invalid max_results' });
    }

    enqueue({
      search_id: searchId,
      rubro,
      zona,
      fuentes,
      max_results: maxResults,
    });

    return res.json({ ok: true, data: { queued: true }, error: null });
  });

  app.get('/scrape/:search_id/status', async (req, res) => {
    const searchId = Number(req.params.search_id);
    if (!Number.isInteger(searchId) || searchId <= 0) {
      return res.status(400).json({ ok: false, data: null, error: 'Invalid search_id' });
    }

    try {
      const searches = await db.query(
        'SELECT estado FROM searches WHERE id = ? LIMIT 1',
        [searchId]
      );
      if (!searches || searches.length === 0) {
        return res.status(404).json({ ok: false, data: null, error: 'Search not found' });
      }

      const counts = await db.query(
        'SELECT COUNT(*) AS encontrados FROM findings WHERE search_id = ?',
        [searchId]
      );
      const encontrados = counts && counts[0] ? Number(counts[0].encontrados) : 0;

      return res.json({
        ok: true,
        data: {
          status: searches[0].estado,
          encontrados,
        },
        error: null,
      });
    } catch (err) {
      return res.status(500).json({ ok: false, data: null, error: 'Database error' });
    }
  });

  return app;
}

module.exports = { createApp };
