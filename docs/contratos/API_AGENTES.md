# 🤖 Contrato API Interna — Motor Agéntico (`services/agents`)

**Rev2 · Fase 2 (Wave 4).** Complementa `docs/contratos/API_INTERNA.md`. Rev2 (QA H-5): documenta lo que el motor ya devuelve (`skipped` + `reason`, campos extra del sandbox, formato de extracción, errores y variables de entorno).

## Reglas comunes

- Escucha SOLO en `127.0.0.1:3103`.
- Toda petición exige header `X-Internal-Token: <ARM_INTERNAL_TOKEN>` → `401` si falta o no coincide.
- Respuestas estándar: `{ "ok": bool, "data": …, "error": string|null }`.
- Errores (`ok:false`, `data:null`):

  | HTTP | `error` |
  |---|---|
  | 400 | `invalid_payload` (falta `tenant_id`/campo requerido, JSON inválido o > 64 KB) |
  | 401 | token interno ausente o incorrecto |
  | 404 | `prospect_not_found`, `agent_not_found`, `doc_not_found` (siempre dentro del tenant), `not_found` (ruta) |
  | 422 | `file_outside_tenant`, `url_invalid`, `url_blocked` (SSRF: IP privada/local), `page_not_html`, `too_many_redirects`, `page_http_<código>`, `llm_not_configured`, `llm_unknown_provider`, `llm_http_<código>` |
  | 500 | `internal_error` (el detalle solo va al log del servicio) |

## §1 — Disparo ante mensaje entrante (`services/whatsapp` → `services/agents`)

```
POST http://127.0.0.1:3103/respond
{
  "tenant_id": 1,
  "prospect_id": 42,
  "message_id": 105,
  "text": "Hola, quiero cotizar el plan Pro",
  "channel": "whatsapp"
}
→ {
  "ok": true,
  "data": {
    "action": "replied" | "handoff" | "skipped" | "skipped_paused",
    "reason": "..." | null,          // solo en handoff y skipped (ver tabla)
    "reply_text": "..." | null,
    "updated_stage": "Interesado" | null,
    "quote_id": 12 | null,
    "ticket_id": 7 | null
  }
}
```

| `action` | Qué pasó | `reason` |
|---|---|---|
| `replied` | Respondió por WhatsApp, guardó el saliente y actualizó etapa/cotización/ticket | — |
| `handoff` | Pausó la IA (`ai_paused=1`), creó notificación `handoff` prioridad alta y envió un mensaje de cortesía | `solicitud_humano`, `descuento_excede_limite`, `precio_no_catalogo`, `monedas_mixtas`, `respuesta_invalida` o el motivo que dio el LLM (`decision_agente` por defecto) |
| `skipped` | No respondió, sin efectos | `no_active_agent_in_schedule`, `ai_quota_reached`, `send_<error>` (WhatsApp rechazó el envío) |
| `skipped_paused` | El prospecto ya tiene la IA pausada; ni siquiera se llama al LLM | `null` |

## §2 — Prueba en sandbox desde Estudio de Agentes (`PHP CI4` → `services/agents`)

```
POST http://127.0.0.1:3103/sandbox
{
  "tenant_id": 1,
  "ai_agent_id": 3,
  "prompt_test": "¿Cuánto cuesta el servicio X y tienen garantía?"
}
→ {
  "ok": true,
  "data": {
    "reply_text": "...",
    "sources_used": ["doc-1", "prod-4"],      // solo fuentes del tenant; las ajenas que cite el LLM se descartan
    "intent": "venta" | "soporte" | "otro",
    "handoff": false,
    "handoff_reason": null,
    "quote_preview": { "items": [{ "product_id": 4, "sku": "...", "nombre": "...", "qty": 1, "precio": 80, "subtotal": 80 }], "total": 80, "moneda": "USD" } | null,
    "ticket_preview": { "asunto": "...", "prioridad": "media" } | null
  }
}
```

Sin efectos secundarios: no envía, no escribe en BD y no consume cuota.

## §3 — Ingesta de conocimiento y extracción web (`PHP CI4` → `services/agents`)

```
POST http://127.0.0.1:3103/knowledge/ingest-doc
{ "tenant_id": 1, "doc_id": 10 }
→ { "ok": true, "data": { "chunks_indexed": 14 } }

POST http://127.0.0.1:3103/knowledge/extract-url
{ "tenant_id": 1, "url": "https://miempresa.com/servicios" }
→ {
  "ok": true,
  "data": {
    "products_draft": [{ "sku": "", "nombre": "...", "descripcion": "...", "precio": "", "moneda": "USD" }],
    "faqs_draft": [{ "pregunta": "...", "respuesta": "..." }]
  }
}
```

`extract-url` solo acepta URLs públicas http(s) (máx. 3 redirecciones, 15 s, 2 MB). Los borradores no se guardan: el usuario los revisa en PHP antes de crear productos/FAQs.

## §4 — Arranque y variables de entorno

`.\start-services.ps1` lo levanta junto al resto (`node src/index.js` en `services/agents`); en desarrollo `cd services/agents && npm run dev`. Lee el `.env` raíz:

| Variable | Default | Uso |
|---|---|---|
| `ARM_INTERNAL_TOKEN` | — (obligatoria) | Token entre servicios |
| `ARM_AGENTS_URL` | `http://127.0.0.1:3103` | Dónde lo llaman PHP y `services/whatsapp` |
| `AGENTS_PORT` | `3103` | Puerto de escucha |
| `ARM_WHATSAPP_URL` | `http://127.0.0.1:3102` | Envío de respuestas |
| `OLLAMA_URL` | `http://127.0.0.1:11434` | Proveedor local |
| `OPENAI_API_KEY`, `OPENAI_BASE_URL` | —, `https://api.openai.com/v1` | Proveedor OpenAI o compatible |
| `GEMINI_API_KEY` | — | Proveedor Gemini |
| `AGENTS_DEFAULT_PROVIDER`, `AGENTS_DEFAULT_MODEL` | `ollama`, `llama3.2` | Si el agente no define proveedor/modelo |
| `AGENTS_LLM_TIMEOUT_MS` | `90000` | Timeout por llamada al LLM |
| `ARM_KNOWLEDGE_DIR` | `writable/uploads/knowledge` | Raíz de archivos de conocimiento (`/{tenant_id}/…`) |
| `database.default.*` (o `DB_*`) | `127.0.0.1:3306`, `root`, `arm` | MySQL compartido |
