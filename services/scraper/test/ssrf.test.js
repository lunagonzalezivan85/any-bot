const { describe, it } = require('node:test');
const assert = require('node:assert/strict');
const { isBlockedIp, assertPublicUrl } = require('../src/ssrf');
const { scrapeDirectories } = require('../src/scrapers/directoryScraper');

// DNS falso: nunca sale a la red en los tests.
const DNS = { 'directorio.test': '93.184.216.34', 'interno.test': '10.0.0.5', 'rebind.test': '169.254.169.254' };
const lookup = async (host) => (DNS[host] ? [{ address: DNS[host] }] : []);
const HTML = '<html><body><div class="item"><h3>Clínica Pública</h3><p>Tel: +54 9 11 5555-0000</p></div></body></html>';

describe('SEC-4 anti-SSRF del scraper de directorios', () => {
  it('isBlockedIp bloquea redes internas y deja pasar IPs públicas', () => {
    for (const ip of ['127.0.0.1', '10.1.2.3', '172.16.0.9', '192.168.1.1', '169.254.169.254', '100.64.0.1', '0.0.0.0', '::1', 'fd00::1', 'fe80::1', '::ffff:127.0.0.1', 'basura']) {
      assert.equal(isBlockedIp(ip), true, ip);
    }
    for (const ip of ['93.184.216.34', '8.8.8.8', '2606:4700::1111']) {
      assert.equal(isBlockedIp(ip), false, ip);
    }
  });

  it('assertPublicUrl rechaza esquemas, credenciales, localhost y hosts que resuelven a IPs internas', async () => {
    for (const [url, error] of [
      ['file:///etc/passwd', 'url_invalid'], ['ftp://directorio.test', 'url_invalid'], ['http://user:pw@directorio.test', 'url_invalid'],
      ['http://localhost:3102/send', 'url_blocked'], ['http://127.0.0.1:3101/scrape', 'url_blocked'], ['http://[::1]/', 'url_blocked'],
      ['http://169.254.169.254/latest/meta-data/', 'url_blocked'], ['http://interno.test/', 'url_blocked'], ['http://rebind.test/', 'url_blocked'],
      ['http://noexiste.test/', 'url_blocked'],
    ]) {
      await assert.rejects(assertPublicUrl(url, lookup), { message: error }, url);
    }
    assert.equal((await assertPublicUrl('https://directorio.test/buscar?q={query}', lookup)).hostname, 'directorio.test');
  });

  it('scrapeDirectories no toca URLs internas, ni por fetch ni por navegador, y sigue con los demás directorios', async () => {
    const fetched = [];
    const fetcher = async (url) => {
      fetched.push(url);
      return { ok: true, status: 200, headers: new Headers(), text: async () => HTML };
    };
    const browserFactory = async () => { throw new Error('no debe abrir el navegador para una URL interna'); };
    const rows = await scrapeDirectories({
      rubro: 'clinica', zona: 'centro', fetcher, browserFactory, lookup,
      directories: [
        { nombre: 'metadata', url_base: 'http://169.254.169.254/latest/meta-data/' },
        { nombre: 'whatsapp interno', url_base: 'http://127.0.0.1:3102/send', selectores: '.x' },
        { nombre: 'dns interno', url_base: 'http://interno.test/' },
        { nombre: 'publico', url_base: 'https://directorio.test/buscar?q={query}' },
      ],
    });
    assert.deepEqual(fetched, ['https://directorio.test/buscar?q=clinica%20centro']);
    assert.ok(rows.length >= 1, 'el directorio público sí se procesa');
  });

  it('una redirección hacia la red interna se corta antes de seguirla', async () => {
    const fetched = [];
    const fetcher = async (url) => {
      fetched.push(url);
      return { ok: false, status: 302, headers: new Headers({ location: 'http://127.0.0.1:3102/qr' }), text: async () => '' };
    };
    const rows = await scrapeDirectories({ rubro: 'a', zona: 'b', fetcher, lookup, directories: [{ nombre: 'redirige', url_base: 'https://directorio.test/' }] });
    assert.deepEqual(fetched, ['https://directorio.test/?q=a%20b']);
    assert.deepEqual(rows, []);
  });
});
