# 🔌 Contrato API Interna — PHP (CI4) ↔ Servicios Node

**Rev1 · 2026-12-03.** Firmado antes de WAVE 1. Cambios solo vía orquestador.

## Reglas comunes

- Ambos servicios escuchan SOLO `127.0.0.1`. Toda request exige header `X-Internal-Token: <ARM_INTERNAL_TOKEN>` (de `.env`). Rechazo → `401`.
- Respuestas: `{ "ok": bool, "data": …, "error": string|null }`.
- Escritura en BD por servicio: los Node escriben DIRECTO a MySQL solo en sus tablas asignadas (ver PLAN §2). PHP nunca invoca escritura cruzada.
- Puertos: scraper `3101`, whatsapp `3102`.

## §1 — Servicio Scraper (`ia-scraper` implementa · `ia-busqueda` consume)

```
POST http://127.0.0.1:3101/scrape
{ "search_id": 123, "rubro": "dentistas", "zona": "Palermo, Buenos Aires",
  "fuentes": ["google_maps", "directorios"], "max_results": 60 }
→ { "ok": true, "data": { "queued": true } }
```

El servicio procesa asíncrono e INSERTa en `findings` (tenant_id, search_id, nombre, telefono, web, direccion, rubro, zona, rating, num_resenas, resenas JSON, sociales JSON, fuente, fuente_url) y UPDATE `searches.status` → `running|done|error`. Dedupe por `telefono` normalizado dentro del tenant.

```
GET http://127.0.0.1:3101/scrape/{search_id}/status
→ { "ok": true, "data": { "status": "done", "encontrados": 42 } }
```

## §2 — Servicio WhatsApp (`ia-whatsapp` implementa · `ia-chat` consume)

```
GET  /session/{tenant_id}           → { estado: "qr"|"connected"|"disconnected", qr: "<data-url>" }
POST /session/{tenant_id}/logout    → desvincular
POST /send    { tenant_id, to, tipo: "text"|"image"|"document", body?, media_base64?, prospect_id }
              → { ok, wa_msg_id } | { ok:false, error:"limit_reached"|"not_on_whatsapp"|"no_session" }
GET  /chats/{tenant_id}/unread      → { conversaciones_no_leidas: n }
```

El servicio INSERTa mensajes entrantes en `wa_messages` + `notifications`, y UPDATE `wa_sessions`. El **límite diario** (`wa_daily_usage` vs `plans.max_conv_wa_dia`) lo aplica el servicio al iniciar conversación nueva; responder en chat abierto no consume.

## §3 — Endpoints internos PHP (opcional, para callbacks)

```
POST /internal/event  (token)  { tipo: "wa_message"|"scrape_done", payload: {...} }
→ usado si se prefiere webhook sobre escritura directa a BD.
```
