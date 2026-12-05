/**
 * Cliente LLM mínimo para Ollama, OpenAI y Gemini (fetch nativo, sin SDKs).
 * chat() devuelve el texto de la respuesta; las API keys vienen solo del .env y nunca se registran.
 */
export function createLlm(cfg, fetchImpl = globalThis.fetch) {
    const post = async (url, body, headers = {}) => {
        const res = await fetchImpl(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', ...headers },
            body: JSON.stringify(body),
            signal: AbortSignal.timeout(cfg.timeoutMs),
        });
        if (!res.ok) {
            throw new Error(`llm_http_${res.status}`);
        }
        return res.json();
    };

    const providers = {
        async ollama({ model, system, messages, json }) {
            const data = await post(`${cfg.ollamaUrl}/api/chat`, {
                model,
                stream: false,
                format: json ? 'json' : undefined,
                options: { temperature: 0.3 },
                messages: [{ role: 'system', content: system }, ...messages],
            });
            return data?.message?.content ?? '';
        },

        async openai({ model, system, messages, json }) {
            if (!cfg.openaiKey) throw new Error('llm_not_configured');
            const data = await post(`${cfg.openaiUrl}/chat/completions`, {
                model,
                temperature: 0.3,
                response_format: json ? { type: 'json_object' } : undefined,
                messages: [{ role: 'system', content: system }, ...messages],
            }, { Authorization: `Bearer ${cfg.openaiKey}` });
            return data?.choices?.[0]?.message?.content ?? '';
        },

        async gemini({ model, system, messages, json }) {
            if (!cfg.geminiKey) throw new Error('llm_not_configured');
            const data = await post(
                `https://generativelanguage.googleapis.com/v1beta/models/${encodeURIComponent(model)}:generateContent`,
                {
                    systemInstruction: { parts: [{ text: system }] },
                    contents: messages.map((m) => ({ role: m.role === 'assistant' ? 'model' : 'user', parts: [{ text: m.content }] })),
                    generationConfig: { temperature: 0.3, responseMimeType: json ? 'application/json' : 'text/plain' },
                },
                { 'x-goog-api-key': cfg.geminiKey }
            );
            return data?.candidates?.[0]?.content?.parts?.map((p) => p.text).join('') ?? '';
        },
    };

    return {
        async chat({ provider = cfg.defaultProvider, model = cfg.defaultModel, system, messages, json = true }) {
            const fn = providers[provider];
            if (!fn) throw new Error('llm_unknown_provider');
            return fn({ model, system, messages, json });
        },
    };
}

/**
 * Extrae el primer objeto JSON de la salida del modelo (los modelos chicos a veces lo envuelven en texto o ```).
 */
export function parseJsonLoose(text) {
    const raw = String(text ?? '').trim();
    try {
        return JSON.parse(raw);
    } catch {
        const start = raw.indexOf('{');
        const end = raw.lastIndexOf('}');
        if (start !== -1 && end > start) {
            try {
                return JSON.parse(raw.slice(start, end + 1));
            } catch {
                return null;
            }
        }
        return null;
    }
}
