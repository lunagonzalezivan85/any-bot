import dns from 'node:dns';
import fs from 'node:fs/promises';
import net from 'node:net';
import path from 'node:path';
import { chunkText } from './retrieval.js';
import { parseJsonLoose } from './llm.js';

const MAX_PAGE_BYTES = 2 * 1024 * 1024;
const MAX_REDIRECTS = 3;

function ipv4ToInt(ip) {
    return ip.split('.').reduce((acc, o) => (acc << 8) + Number(o), 0) >>> 0;
}

const BLOCKED_V4 = [
    ['0.0.0.0', 8], ['10.0.0.0', 8], ['100.64.0.0', 10], ['127.0.0.0', 8], ['169.254.0.0', 16],
    ['172.16.0.0', 12], ['192.0.0.0', 24], ['192.168.0.0', 16], ['198.18.0.0', 15], ['224.0.0.0', 3],
].map(([base, bits]) => [ipv4ToInt(base), bits === 0 ? 0 : (~0 << (32 - bits)) >>> 0]);

/**
 * true si la IP es privada, loopback, link-local (incluye metadata 169.254.169.254), CGNAT, multicast o reservada.
 */
export function isBlockedIp(ip) {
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

/**
 * Valida que la URL sea http(s) y que TODAS las IPs a las que resuelve sean públicas.
 * ponytail: entre esta resolución y la conexión de fetch queda una ventana de DNS rebinding;
 * cerrarla fijando la IP resuelta con un dispatcher/lookup propio si el servicio se expone más.
 */
export async function assertPublicUrl(rawUrl, lookup = dns.promises.lookup) {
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

/**
 * Descarga una página pública (HTML/texto) siguiendo como máximo 3 redirecciones, revalidando cada salto.
 */
export async function fetchPublicPage(rawUrl, { fetchImpl = globalThis.fetch, lookup } = {}) {
    let url = await assertPublicUrl(rawUrl, lookup);
    for (let hop = 0; hop <= MAX_REDIRECTS; hop++) {
        const res = await fetchImpl(url, {
            redirect: 'manual',
            signal: AbortSignal.timeout(15000),
            headers: { 'User-Agent': 'ARM-KnowledgeBot/1.0', Accept: 'text/html,text/plain' },
        });
        if (res.status >= 300 && res.status < 400 && res.headers.get('location')) {
            url = await assertPublicUrl(new URL(res.headers.get('location'), url).href, lookup);
            continue;
        }
        if (!res.ok) throw new Error(`page_http_${res.status}`);
        if (!/text\/(html|plain)/i.test(res.headers.get('content-type') || '')) throw new Error('page_not_html');

        const reader = res.body.getReader();
        const parts = [];
        let size = 0;
        for (;;) {
            const { done, value } = await reader.read();
            if (done) break;
            size += value.length;
            if (size > MAX_PAGE_BYTES) {
                await reader.cancel();
                break;
            }
            parts.push(value);
        }
        return Buffer.concat(parts).toString('utf8');
    }
    throw new Error('too_many_redirects');
}

export function htmlToText(html, maxChars = 15000) {
    return String(html ?? '')
        .replace(/<(script|style|noscript|svg|template)[\s\S]*?<\/\1>/gi, ' ')
        .replace(/<\/?(p|div|br|li|tr|h[1-6]|section|article|header|footer)[^>]*>/gi, '\n')
        .replace(/<[^>]+>/g, ' ')
        .replace(/&nbsp;/g, ' ')
        .replace(/&amp;/g, '&')
        .replace(/&lt;/g, '<')
        .replace(/&gt;/g, '>')
        .replace(/&quot;/g, '"')
        .replace(/&#0?39;/g, "'")
        .replace(/&#(\d+);/g, (_, n) => String.fromCodePoint(Number(n)))
        .replace(/[ \t]+/g, ' ')
        .replace(/\s*\n\s*/g, '\n')
        .trim()
        .slice(0, maxChars);
}

/**
 * Texto de un documento: archivo PDF/TXT (solo dentro de la carpeta del tenant) o contenido guardado.
 */
export async function documentText(doc, knowledgeDir, extractPdf) {
    if (doc.archivo_path) {
        const tenantDir = path.resolve(knowledgeDir, String(doc.tenant_id)) + path.sep;
        const file = path.resolve(knowledgeDir, '..', doc.archivo_path);
        if (!file.startsWith(tenantDir)) throw new Error('file_outside_tenant');
        const buf = await fs.readFile(file);
        return file.toLowerCase().endsWith('.pdf') ? extractPdf(buf) : buf.toString('utf8');
    }
    const body = String(doc.contenido ?? '');
    return doc.tipo === 'faq' ? `Pregunta: ${doc.titulo}\nRespuesta: ${body}` : `${doc.titulo}\n\n${body}`;
}

export async function extractPdfText(buffer) {
    const { extractText, getDocumentProxy } = await import('unpdf');
    const pdf = await getDocumentProxy(new Uint8Array(buffer));
    const { text } = await extractText(pdf, { mergePages: true });
    return text;
}

/**
 * Fragmenta un documento del tenant y reemplaza sus knowledge_chunks.
 */
export async function ingestDoc({ repo, knowledgeDir, extractPdf = extractPdfText }, tenantId, docId) {
    const doc = await repo.getDoc(tenantId, docId);
    if (!doc) throw new Error('doc_not_found');
    const chunks = chunkText(await documentText(doc, knowledgeDir, extractPdf));
    await repo.replaceChunks(tenantId, docId, chunks);
    return { chunks_indexed: chunks.length };
}

const str = (v, max) => (typeof v === 'string' || typeof v === 'number' ? String(v).trim().slice(0, max) : '');

/**
 * Extrae productos y FAQs de la web del cliente con el LLM (rol de ScrapeGraphAI: página → JSON estructurado).
 */
export async function extractFromUrl({ repo, llm, fetchPage = fetchPublicPage }, tenantId, url) {
    const text = htmlToText(await fetchPage(url));
    if (!text) return { products_draft: [], faqs_draft: [] };

    const agent = await repo.anyAgent(tenantId);
    const raw = await llm.chat({
        provider: agent?.provider,
        model: agent?.model,
        apiKeyEnc: agent?.llm_api_key_enc || '',
        json: true,
        system:
            'Extraes datos comerciales de una página web. Responde SOLO un objeto JSON con la forma ' +
            '{"products_draft":[{"sku":"","nombre":"","descripcion":"","precio":"","moneda":""}],' +
            '"faqs_draft":[{"pregunta":"","respuesta":""}]}. Incluye solo productos/servicios y preguntas frecuentes ' +
            'que aparezcan explícitamente en el texto. No inventes precios: si no hay precio, deja "precio" vacío. ' +
            'moneda en código ISO de 3 letras si se puede deducir.',
        messages: [{ role: 'user', content: `URL: ${url}\n\nCONTENIDO:\n${text}` }],
    });

    const data = parseJsonLoose(raw) || {};
    const list = (v) => (Array.isArray(v) ? v.filter((x) => x && typeof x === 'object').slice(0, 50) : []);

    return {
        products_draft: list(data.products_draft)
            .map((p) => ({
                sku: str(p.sku, 60), nombre: str(p.nombre, 180), descripcion: str(p.descripcion, 2000),
                precio: str(p.precio, 30), moneda: str(p.moneda, 3).toUpperCase(),
            }))
            .filter((p) => p.nombre),
        faqs_draft: list(data.faqs_draft)
            .map((f) => ({ pregunta: str(f.pregunta, 255), respuesta: str(f.respuesta, 4000) }))
            .filter((f) => f.pregunta && f.respuesta),
    };
}
