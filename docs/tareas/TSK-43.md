# TSK-43 — Motor agéntico Node (`services/agents`) + gancho WhatsApp

**Agente:** claude-fase2   **Wave:** W4   **Estado:** done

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
- [x] Solo escucha `127.0.0.1`; `X-Internal-Token` con `timingSafeEqual` en todas las rutas
- [x] Toda consulta filtra por `tenant_id` y usa placeholders `?`
- [x] Precios y totales de cotización calculados en el servidor desde `products` (nunca del LLM)
- [x] `extract-url`: solo `http(s)`, resolución DNS y bloqueo de IPs privadas / loopback / link-local / metadata, timeout y límite de tamaño
- [x] Lectura de archivos acotada a `writable/uploads/knowledge/`
- [x] Sin API keys en logs ni respuestas

## Journal
- 2026-12-05T11:46:15-06:00 — `claimed` por `claude-fase2`. Rama `tsk-43` encadenada sobre `tsk-42` (PR #2 y #3 sin fusionar).
- 2026-12-05T11:58:20-06:00 — `done`. Evidencia:
  - **Servicio** `services/agents` (Express, ESM, sin SDKs de LLM): `src/{config,auth,repository,llm,retrieval,knowledge,engine,app,index}.js`. Escucha solo `127.0.0.1:3103`; `X-Internal-Token` con `timingSafeEqual` antes de cualquier ruta; errores `{ok:false,data:null,error}` sin filtrar detalles internos.
  - **/respond (CU-K1..K4):** re-valida `ai_paused` → `skipped_paused`; agentes activos dentro de `horario_json` (días ISO, hora local del servidor); cuota mensual `plans.max_ai_respuestas_mes` vs salientes con `ai_agent_id` (R-N); elige agente `soporte`/`ventas` por heurística, si no `mixto`. Contexto RAG léxico (TF-IDF) SOLO del tenant (R-K). Envía por `POST /send` de whatsapp y registra `wa_messages` saliente con `ai_agent_id` + actividad `wa_sent`; avanza etapa solo hacia adelante (Contactado/Interesado/Negociacion), crea `quotes` (`created_by_ai=1`, `enviada`) o `tickets`.
  - **Guardrails (R-L / CU-K4):** ítems de cotización por SKU o id solo de productos activos del tenant; precio y total desde la BD; descuento > `max_descuento_pct` → handoff; cualquier monto con moneda en la respuesta que no sea precio/subtotal/total del catálogo → handoff (`precio_no_catalogo`); pedido de humano/reclamo → handoff sin llamar al LLM. Handoff = `ai_paused=1` + notificación `handoff` prioridad alta al `assigned_to` + nota, aunque el mensaje de cortesía no salga.
  - **/sandbox:** misma decisión, cero escrituras, devuelve `reply_text`, `sources_used` (`prod-N`/`doc-N`), `quote_preview`, `handoff_reason`.
  - **Conocimiento:** `/knowledge/ingest-doc` (FAQ/doc/TXT/PDF vía `unpdf`, lectura acotada con `path.resolve` a `writable/uploads/knowledge/{tenant}/`) → `knowledge_chunks` en transacción. `/knowledge/extract-url`: solo http(s), DNS → bloqueo de privadas/loopback/link-local/metadata/CGNAT/ULA/IPv4-mapped, redirecciones manuales revalidadas (máx. 3), timeout 15 s, tope 2 MB, HTML→texto → LLM → `products_draft`/`faqs_draft` saneados (máx. 50).
  - **Gancho WhatsApp:** `sessionManager.js` reenvía cada texto entrante de un prospecto a `/respond` (fire-and-forget, errores solo a log; notificador inyectable; sin `ARM_INTERNAL_TOKEN` no hace nada).
  - `cd services/agents && npm test` → `tests 16 · pass 16 · fail 0` (auth/validación, pausa, respuesta+etapa+ai_agent_id, aislamiento R-K del prompt, cotización con precios de BD e ítems ajenos descartados, descuento excedido, precio alucinado, handoff por palabra clave aunque WhatsApp falle, cuota y horario, sandbox sin efectos, ingest con path traversal, extract-url saneado + SSRF, redirección a metadata, utilidades).
  - `cd services/whatsapp && npm test` → `tests 6 · pass 6 · fail 0` (incluye `agentsHook.test.js`: no bloquea la recepción, ignora multimedia/propios/desconocidos, tolera motor caído).
  - **Prueba real** (Ollama `llama3.2` + BD `arm`, datos QA temporales ya borrados): `/sandbox` "¿Cuánto cuesta la limpieza dental y tiene garantía?" → respuesta con 80.00 USD y garantía de 15 días, `sources_used ["prod-1","doc-1"]` (17 s); `/knowledge/ingest-doc` → `chunks_indexed 1`; doc de otro tenant → `doc_not_found`; agente de otro tenant → `agent_not_found`; token malo → 401; `http://169.254.169.254/...` → `url_blocked`. `/respond` con WhatsApp simulado: "Quiero 2 limpiezas" → `replied`, `wa_messages.ai_agent_id=2`, quote total 160.00 calculado en servidor, etapa Nuevo → Negociacion; "Quiero hablar con un asesor" → `handoff`, `ai_paused=1`, notificación alta; siguiente mensaje → `skipped_paused`; WhatsApp caído → `skipped send_whatsapp_unavailable` sin escrituras.
  - Hallazgo en la prueba real: llama3.2 copiaba `product_id: 0` del ejemplo del prompt → el guardrail hacía handoff. Se cambió a ítems por SKU (3/3 cotizaciones correctas tras el cambio).
  - **Notas para el orquestador:** (1) agregar el servicio `services/agents` (puerto 3103) a `start-services.ps1`/`stop-services.ps1`; (2) `API_AGENTES.md`: añadir `action: "skipped"` con `reason` (`no_active_agent_in_schedule`, `ai_quota_reached`, `send_<error>`), `reason` en handoff, y el formato de `extract-url` (`products_draft[{sku,nombre,descripcion,precio,moneda}]`, `faqs_draft[{pregunta,respuesta}]`); (3) claves `.env` opcionales: `ARM_AGENTS_URL`, `AGENTS_PORT`, `OLLAMA_URL`, `OPENAI_API_KEY`, `OPENAI_BASE_URL`, `GEMINI_API_KEY`, `AGENTS_DEFAULT_PROVIDER`, `AGENTS_DEFAULT_MODEL`, `AGENTS_LLM_TIMEOUT_MS`; (4) la notificación `tipo='handoff'` y la tabla `tickets` los consume TSK-44 (botón Reactivar IA en `/chat`); (5) límites conocidos marcados `ponytail:` — horario en hora del servidor (falta `tenants.timezone`), RAG léxico sin embeddings, ventana de DNS rebinding entre validación y conexión.
