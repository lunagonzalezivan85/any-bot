const { launchBrowser } = require('./browser');
const { extractSocialLinks } = require('../phone');

const DEFAULT_USER_AGENT =
  'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';

function delay(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

/**
 * Normalizes a raw Google Maps place payload into the findings schema.
 */
function normalizeMapsItem(raw, { rubro, zona }) {
  const linksPool = [raw.web, raw.fuente_url, ...(raw.links || [])].filter(Boolean);
  const sociales = raw.sociales || extractSocialLinks(linksPool);

  return {
    nombre: String(raw.nombre || '').trim().slice(0, 180),
    telefono: raw.telefono || null,
    web: raw.web ? String(raw.web).slice(0, 255) : null,
    direccion: raw.direccion ? String(raw.direccion).slice(0, 255) : null,
    rubro: raw.rubro || rubro || null,
    zona: raw.zona || zona || null,
    rating: raw.rating !== undefined && raw.rating !== null ? Number(raw.rating) : null,
    num_resenas: Number(raw.num_resenas || 0),
    resenas: Array.isArray(raw.resenas) ? raw.resenas.slice(0, 5) : null,
    sociales,
    fuente: 'google_maps',
    fuente_url: raw.fuente_url ? String(raw.fuente_url).slice(0, 500) : null,
  };
}

/**
 * Scrapes Google Maps search results for `${rubro} ${zona}` up to `maxResults`.
 */
async function scrapeGoogleMaps({ rubro, zona, maxResults = 60, browserFactory = launchBrowser }) {
  const query = encodeURIComponent(`${rubro} ${zona}`);
  const searchUrl = `https://www.google.com/maps/search/${query}`;
  const browser = await browserFactory();

  try {
    const page = await browser.newPage();
    await page.setUserAgent(DEFAULT_USER_AGENT);
    await page.setViewport({ width: 1280, height: 900 });
    await page.goto(searchUrl, { waitUntil: 'domcontentloaded', timeout: 30000 });
    await page.waitForSelector('a[href*="/maps/place/"]', { timeout: 12000 }).catch(() => { });
    await delay(1500);

    // Collect place URLs from the results feed
    const placeUrls = await page.evaluate((limit) => {
      const anchors = Array.from(document.querySelectorAll('a[href*="/maps/place/"]'));
      const seen = new Set();
      const urls = [];
      for (const a of anchors) {
        const href = a.href;
        if (href && !seen.has(href)) {
          seen.add(href);
          urls.push(href);
          if (urls.length >= limit) break;
        }
      }
      return urls;
    }, maxResults);

    if (placeUrls.length === 0 && page.url().includes('/maps/place/')) {
      placeUrls.push(page.url());
    }

    const results = [];
    for (const url of placeUrls.slice(0, maxResults)) {
      try {
        await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 20000 });
        await delay(1000);

        const raw = await page.evaluate(() => {
          const nombre = document.querySelector('h1')?.textContent?.trim() || '';

          const f7Text = document.querySelector('div.F7nice')?.textContent?.trim() || '';
          const starAria =
            document
              .querySelector('span[role="img"][aria-label*="estrella"], span[role="img"][aria-label*="star"]')
              ?.getAttribute('aria-label') || '';
          const ratingMatch = (starAria || f7Text).match(/(\d+[.,]\d+|\d+)/);
          const rating = ratingMatch ? parseFloat(ratingMatch[1].replace(',', '.')) : null;

          const countMatch = f7Text.match(/\(([\d.,\s]+)\)/);
          const num_resenas = countMatch ? parseInt(countMatch[1].replace(/[^\d]/g, ''), 10) || 0 : 0;

          const phoneBtn = document.querySelector('button[data-item-id^="phone:"]');
          const telefono = phoneBtn?.getAttribute('aria-label')?.replace(/^[^:]+:\s*/, '') || null;

          const addrBtn = document.querySelector('button[data-item-id="address"]');
          const direccion = addrBtn?.getAttribute('aria-label')?.replace(/^[^:]+:\s*/, '') || null;

          const webLink = document.querySelector('a[data-item-id="authority"]');
          const web = webLink?.href || null;

          const links = Array.from(document.querySelectorAll('a[href]')).map((a) => a.href);

          return { nombre, rating, num_resenas, telefono, direccion, web, links };
        });

        let resenas = [];
        try {
          const revTab = await page.$('button[role="tab"][aria-label*="Rese"], button[role="tab"][aria-label*="Review"]');
          if (revTab) {
            await revTab.click();
            await page.waitForSelector('div.jftiEf[data-review-id]', { timeout: 4000 }).catch(() => { });
            await delay(600);
            resenas = await page.evaluate(() => {
              const seen = new Set();
              const out = [];
              for (const el of document.querySelectorAll('div.jftiEf[data-review-id], div[data-review-id]')) {
                const rid = el.getAttribute('data-review-id');
                if (rid && seen.has(rid)) continue;
                if (rid) seen.add(rid);
                const texto = el.querySelector('span.wiI7pd')?.textContent?.trim() || '';
                if (!texto) continue;
                out.push({
                  autor: el.querySelector('div.d4r55')?.textContent?.trim() || 'Cliente',
                  rating: el.querySelector('span[role="img"]')?.getAttribute('aria-label')?.trim() || null,
                  texto: texto.slice(0, 400),
                });
                if (out.length >= 5) break;
              }
              return out;
            });
          }
        } catch (_) {
          // Keep place even if reviews tab fails to load
        }

        if (raw.nombre) {
          results.push(normalizeMapsItem({ ...raw, resenas, fuente_url: url }, { rubro, zona }));
        }
      } catch (_) {
        // Skip individual place errors without failing the entire search
      }
    }

    return results;
  } finally {
    await browser.close();
  }
}

module.exports = { scrapeGoogleMaps, normalizeMapsItem };
