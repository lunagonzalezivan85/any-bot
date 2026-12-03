# 🤖 Contrato API Interna — Motor Agéntico (`services/agents`)

**Rev1 · Fase 2 (Wave 4).** Complementa `docs/contratos/API_INTERNA.md`.

## Reglas comunes

- Escucha SOLO en `127.0.0.1:3103`.
- Toda petición exige header `X-Internal-Token: <ARM_INTERNAL_TOKEN>` → `401` si falta o no coincide.
- Respuestas estándar: `{ "ok": bool, "data": …, "error": string|null }`.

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
    "action": "replied" | "handoff" | "skipped_paused",
    "reply_text": "...",
    "updated_stage": "Interesado" | null,
    "quote_id": 12 | null,
    "ticket_id": null
  }
}
```

## §2 — Prueba en sandbox desde Estudio de Agentes (`PHP CI4` → `services/agents`)

```
POST http://127.0.0.1:3103/sandbox
{
  "tenant_id": 1,
  "ai_agent_id": 3,
  "prompt_test": "¿Cuánto cuesta el servicio X y tienen garantía?"
}
→ { "ok": true, "data": { "reply_text": "...", "sources_used": ["faq-1", "prod-4"] } }
```

## §3 — Ingesta de conocimiento y extracción web (`PHP CI4` → `services/agents`)

```
POST http://127.0.0.1:3103/knowledge/ingest-doc
{ "tenant_id": 1, "doc_id": 10 }
→ { "ok": true, "data": { "chunks_indexed": 14 } }

POST http://127.0.0.1:3103/knowledge/extract-url
{ "tenant_id": 1, "url": "https://miempresa.com/servicios" }
→ { "ok": true, "data": { "products_draft": [...], "faqs_draft": [...] } }
```
