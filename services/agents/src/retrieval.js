const STOPWORDS = new Set((
    'que los las del por para con una uno unos unas como mas pero sus les este esta estos estas ese esa eso ' +
    'hay muy sin sobre entre cuando donde quien cual tiene tienen tengo quiero puedo puede son ser fue esta ' +
    'the and for you are with hola buenas gracias favor'
).split(' '));

/**
 * Minúsculas, sin acentos, palabras de 3+ letras que no sean stopwords.
 */
export function tokenize(text) {
    return String(text ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .split(/[^a-z0-9ñ]+/)
        .filter((w) => w.length >= 3 && !STOPWORDS.has(w));
}

/**
 * Fragmenta texto en trozos de ~size caracteres con solapamiento, cortando en espacios.
 */
export function chunkText(text, size = 800, overlap = 120) {
    const clean = String(text ?? '').replace(/\s+/g, ' ').trim();
    if (!clean) return [];

    const chunks = [];
    let start = 0;
    while (start < clean.length) {
        let end = Math.min(start + size, clean.length);
        if (end < clean.length) {
            const space = clean.lastIndexOf(' ', end);
            if (space > start + size / 2) end = space;
        }
        chunks.push(clean.slice(start, end).trim());
        if (end >= clean.length) break;
        start = Math.max(end - overlap, start + 1);
    }
    return chunks;
}

/**
 * Ranking léxico tipo TF-IDF de los items contra la consulta; devuelve los top-k con score > 0.
 * ponytail: léxico, sin embeddings; si la recuperación queda corta, llenar knowledge_chunks.embedding_json
 * con un modelo de embeddings (Ollama nomic-embed-text / OpenAI) y rankear por coseno.
 */
export function rank(query, items, textOf, k = 5) {
    const terms = [...new Set(tokenize(query))];
    if (!terms.length || !items.length) return [];

    const docs = items.map((item) => tokenize(textOf(item)));
    const df = new Map(terms.map((t) => [t, docs.filter((d) => d.includes(t)).length]));

    return items
        .map((item, i) => {
            const words = docs[i];
            const score = terms.reduce((sum, t) => {
                const tf = words.filter((w) => w === t).length;
                return tf ? sum + Math.min(tf, 3) * Math.log(1 + items.length / df.get(t)) : sum;
            }, 0);
            return { item, score };
        })
        .filter((r) => r.score > 0)
        .sort((a, b) => b.score - a.score)
        .slice(0, k)
        .map((r) => r.item);
}
