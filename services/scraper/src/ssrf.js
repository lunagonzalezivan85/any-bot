const dns = require('node:dns');
const net = require('node:net');

/**
 * SEC-4: anti-SSRF para las URLs de directorios que configura cada tenant (`directories.url_base`).
 * Misma regla que services/agents/src/knowledge.js: solo http(s) hacia IPs públicas, revalidando cada redirección.
 * ponytail: entre la resolución DNS y la conexión queda una ventana de DNS rebinding; cerrarla fijando la IP
 * resuelta (lookup propio en un Agent) si el scraper llega a exponerse más allá de 127.0.0.1.
 */
const MAX_REDIRECTS = 3;

function ipv4ToInt(ip) {
  return ip.split('.').reduce((acc, o) => (acc << 8) + Number(o), 0) >>> 0;
}

const BLOCKED_V4 = [
  ['0.0.0.0', 8], ['10.0.0.0', 8], ['100.64.0.0', 10], ['127.0.0.0', 8], ['169.254.0.0', 16],
  ['172.16.0.0', 12], ['192.0.0.0', 24], ['192.168.0.0', 16], ['198.18.0.0', 15], ['224.0.0.0', 3],
].map(([base, bits]) => [ipv4ToInt(base), (~0 << (32 - bits)) >>> 0]);

/** true si la IP es privada, loopback, link-local (metadata 169.254.169.254), CGNAT, multicast o reservada. */
function isBlockedIp(ip) {
  const kind = net.isIP(ip);
  if (kind === 4) {
    const n = ipv4ToInt(ip);
    return BLOCKED_V4.some(([base, mask]) => (n & mask) === (base & mask));
  }
  if (kind === 6) {
    const v6 = ip.toLowerCase();
    const mapped = /^::ffff:(\d+\.\d+\.\d+\.\d+)$/.exec(v6);
    if (mapped) return isBlockedIp(mapped[1]);
    return v6 === '::' || v6 === '::1' || /^f[cd]/.test(v6) || /^fe[89ab]/.test(v6) || /^ff/.test(v6);
  }
  return true;
}

/** Lanza `url_invalid` / `url_blocked` salvo que la URL sea http(s) y TODAS sus IPs sean públicas. */
async function assertPublicUrl(rawUrl, lookup = dns.promises.lookup) {
  let url;
  try {
    url = new URL(rawUrl);
  } catch {
    throw new Error('url_invalid');
  }
  if (!['http:', 'https:'].includes(url.protocol) || url.username || url.password) {
    throw new Error('url_invalid');
  }
  const host = url.hostname.replace(/^\[|\]$/g, '');
  if (host === 'localhost' || host.endsWith('.localhost')) {
    throw new Error('url_blocked');
  }
  const addresses = net.isIP(host) ? [{ address: host }] : await lookup(host, { all: true });
  if (!addresses.length || addresses.some((a) => isBlockedIp(a.address))) {
    throw new Error('url_blocked');
  }
  return url;
}

/** fetch que sigue como máximo 3 redirecciones, revalidando cada destino. */
async function safeFetch(rawUrl, options = {}, { fetcher = globalThis.fetch, lookup } = {}) {
  let url = await assertPublicUrl(rawUrl, lookup);
  for (let hop = 0; hop <= MAX_REDIRECTS; hop++) {
    const res = await fetcher(url.href, { ...options, redirect: 'manual' });
    const location = res.status >= 300 && res.status < 400 ? res.headers?.get?.('location') : null;
    if (!location) return res;
    url = await assertPublicUrl(new URL(location, url).href, lookup);
  }
  throw new Error('too_many_redirects');
}

module.exports = { isBlockedIp, assertPublicUrl, safeFetch };
