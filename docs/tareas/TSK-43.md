# TSK-43 — Motor agéntico Node (`services/agents`) + gancho WhatsApp

**Agente:** claude-fase2   **Wave:** W4   **Estado:** claimed

## Resultado esperado (qué debe ser verdad al terminar)
- Servicio `services/agents` en `127.0.0.1:3103` con `X-Internal-Token` (contrato `API_AGENTES.md`):
  - `POST /respond`: responde un mensaje entrante con el agente IA activo del tenant (historial + catálogo + conocimiento del mismo tenant, R-K), envía la respuesta por `services/whatsapp` (`POST /send`) y la registra en `wa_messages` con `ai_agent_id`; avanza la etapa del prospecto (CU-K3), crea cotización (precios solo del catálogo, descuento ≤ `max_descuento_pct`, R-L) o ticket, y hace handoff humano (CU-K4: `ai_paused = 1` + notificación de alta prioridad). Respeta pausa, horario y cuota mensual IA (R-N).
  - `POST /sandbox`: misma respuesta, sin efectos secundarios, con `sources_used`.
  - `POST /knowledge/ingest-doc`: fragmenta el doc (texto, TXT o PDF) en `knowledge_chunks`.
  - `POST /knowledge/extract-url`: descarga la página (con bloqueo SSRF de IPs internas) y extrae `products_draft` / `faqs_draft` con el LLM.
- Proveedores LLM: Ollama (local), OpenAI y Gemini; API keys solo en `.env`.
- `services/whatsapp`: cada mensaje de texto entrante de un prospecto se reenvía a `POST /respond` (fire-and-forget, sin bloquear la recepción).

## OWNERSHIP (paths que PUEDO crear/editar — nada fuera de esto)
- `services/agents/**`
- `services/whatsapp/src/whatsapp/sessionManager.js`, `services/whatsapp/tests/agentsHook.test.js`
- `docs/tareas/TSK-43.md`, `docs/board.md` (solo la fila TSK-43)

## Consumo (contratos/models/archivos ajenos que solo LEO)
- `docs/contratos/API_AGENTES.md`, `docs/contratos/API_INTERNA.md` §2 (`POST /send`), `docs/FASE2_ARM_AGENTICO.md` (módulo K, reglas R-K…R-N)
- Esquema de TSK-41; formato de borradores fijado en TSK-42 (`products_draft`, `faqs_draft`)

## Verificación (comando + resultado esperado)
- `cd services/agents && npm test` → verde
- `cd services/whatsapp && npm test` → verde (incluye el gancho)
- Prueba real con Ollama (`llama3.2`) contra la BD de desarrollo: `/sandbox` responde con fuentes del tenant; `/knowledge/ingest-doc` genera chunks

## Checklist de seguridad aplicado
- [ ] Solo escucha `127.0.0.1`; `X-Internal-Token` con `timingSafeEqual` en todas las rutas
- [ ] Toda consulta filtra por `tenant_id` y usa placeholders `?`
- [ ] Precios y totales de cotización calculados en el servidor desde `products` (nunca del LLM)
- [ ] `extract-url`: solo `http(s)`, resolución DNS y bloqueo de IPs privadas / loopback / link-local / metadata, timeout y límite de tamaño
- [ ] Lectura de archivos acotada a `writable/uploads/knowledge/`
- [ ] Sin API keys en logs ni respuestas

## Journal
- 2026-12-05T11:46:15-06:00 — `claimed` por `claude-fase2`. Rama `tsk-43` encadenada sobre `tsk-42` (PR #2 y #3 sin fusionar).
