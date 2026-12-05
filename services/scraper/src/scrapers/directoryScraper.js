const { launchBrowser } = require('./browser');
const { extractSocialLinks } = require('../phone');
const { assertPublicUrl, safeFetch } = require('../ssrf');

/**
 * Generic HTML heuristic to extract business cards, phone numbers, websites,
 * and social links from a directory page without requiring dedicated plugins (R-F, R-G).
 */
function extractFromHtmlHeuristic(html, baseUrl, { rubro, zona, fuente = 'directorios' } = {}) {
  if (!html) return [];
  const results = [];

  // Split into candidate blocks (<article>, <li>, or <div class="...card/item/listing...">)
  const blockRegex =
    /<(?:article|li|div)[^>]*class="[^"]*(?:card|item|listing|result|business|empresa)[^"]*"[^>]*>([\s\S]*?)<\/(?:article|li|div)>/gi;
  const blocks = [];
  let match;
  while ((match = blockRegex.exec(html)) !== null) {
    blocks.push(match[1]);
  }

  // Fallback: if no semantic listing blocks matched, scan the entire HTML as one block
  if (blocks.length === 0) {
    blocks.push(html);
  }

  for (const block of blocks) {
    const titleMatch =
      /<(?:h1|h2|h3|h4|a)[^>]*class="[^"]*(?:title|name|nombre)[^"]*"[^>]*>([\s\S]*?)<\/(?:h1|h2|h3|h4|a)>/i.exec(
        block
      ) || /<(?:h2|h3|h4)[^>]*>([\s\S]*?)<\/(?:h2|h3|h4)>/i.exec(block);

    const nombre = titleMatch ? titleMatch[1].replace(/<[^>]+>/g, '').trim() : '';
    if (!nombre) continue;

    const telMatch =
      /href=["']tel:([^"']+)["']/i.exec(block) ||
      /(?:\+?\d[\d\s().-]{6,}\d)/.exec(block.replace(/<[^>]+>/g, ' '));
    const telefono = telMatch ? (telMatch[1] || telMatch[0]).trim() : null;

    const webMatch = /href=["'](https?:\/\/(?!(?:www\.)?(?:instagram|facebook|linkedin|twitter|x|tiktok|youtube)\.com)[^"']+)["']/i.exec(
      block
    );
    const web = webMatch ? webMatch[1].trim() : null;

    const sociales = extractSocialLinks(block);

    results.push({
      nombre: nombre.slice(0, 180),
      telefono,
      web: web ? web.slice(0, 255) : null,
      direccion: null,
      rubro: rubro || null,
      zona: zona || null,
      rating: null,
      num_resenas: 0,
      resenas: null,
      sociales,
      fuente: String(fuente).slice(0, 60),
      fuente_url: baseUrl ? String(baseUrl).slice(0, 500) : null,
    });
  }

  return results;
}

/**
 * Scrapes configured local directories for the tenant using generic heuristics
 * (or custom CSS selectors if configured on the directory row).
 */
async function scrapeDirectories({
  rubro,
  zona,
  directories = [],
  maxResults = 60,
  browserFactory = launchBrowser,
  fetcher = globalThis.fetch,
  lookup,
}) {
  if (!Array.isArray(directories) || directories.length === 0) {
    return [];
  }

  const collected = [];

  for (const dir of directories) {
    if (collected.length >= maxResults) break;

    const baseUrl = dir.url_base;
    if (!baseUrl) continue;

    const targetUrl = baseUrl.includes('{query}')
      ? baseUrl.replace('{query}', encodeURIComponent(`${rubro} ${zona}`))
      : `${baseUrl}${baseUrl.includes('?') ? '&' : '?'}q=${encodeURIComponent(`${rubro} ${zona}`)}`;

    try {
      // SEC-4: url_base la define el tenant → nunca hacia la red interna (servicios en 127.0.0.1, metadata cloud, LAN).
      await assertPublicUrl(targetUrl, lookup);

      // Try lightweight HTTP fetch first, fallback to Puppeteer when selectors require DOM
      let html = '';
      if (typeof fetcher === 'function' && !dir.selectores) {
        const res = await safeFetch(targetUrl, {
          headers: { 'User-Agent': 'Mozilla/5.0 (compatible; ARMScraper/1.0)' },
        }, { fetcher, lookup });
        if (res.ok) {
          html = await res.text();
        }
      }

      if (html) {
        const parsed = extractFromHtmlHeuristic(html, targetUrl, {
          rubro,
          zona,
          fuente: dir.nombre || 'directorios',
        });
        collected.push(...parsed.slice(0, maxResults - collected.length));
        continue;
      }

      const browser = await browserFactory();
      try {
        const page = await browser.newPage();
        // Redirecciones y subrecursos del navegador también pasan por el filtro anti-SSRF.
        await page.setRequestInterception(true);
        page.on('request', (request) => {
          assertPublicUrl(request.url(), lookup).then(() => request.continue(), () => request.abort('blockedbyclient'));
        });
        await page.goto(targetUrl, { waitUntil: 'domcontentloaded', timeout: 25000 });
        const pageHtml = await page.content();
        const parsed = extractFromHtmlHeuristic(pageHtml, targetUrl, {
          rubro,
          zona,
          fuente: dir.nombre || 'directorios',
        });
        collected.push(...parsed.slice(0, maxResults - collected.length));
      } finally {
        await browser.close();
      }
    } catch (_) {
      // Skip failing directory without aborting other sources
    }
  }

  return collected.slice(0, maxResults);
}

module.exports = { scrapeDirectories, extractFromHtmlHeuristic };
