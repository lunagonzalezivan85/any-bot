# 🛡️ QA Report — TSK-23 (QA Destructivo Wave 2)

**Fecha:** 2026-12-03  
**Agente:** `ia-qa`  
**Alcance:** Pruebas destructivas de aislamiento multi-tenant, límites de plan, dedupe por teléfono, RBAC/CSRF/resiliencia WA offline, suite completa PHPUnit y suites Node (`services/scraper`, `services/whatsapp`).

---

## 1. Resumen Ejecutivo

| Suite / Componente | Comando | Resultado | Notas |
|---|---|---|---|
| **QA Destructivo (`tests/qa/DestructiveQaTest.php`)** | `php vendor/bin/phpunit --no-coverage tests/qa/DestructiveQaTest.php` | **PASS** (6 tests, 73 assertions) | Aislamiento IDOR, límites de plan, dedupe, RBAC, CSRF, WA offline |
| **PHPUnit Módulos (BD migrada, sin `tests/database` ni `tests/busqueda`)** | `php vendor/bin/phpunit --no-coverage tests/chat tests/config tests/dashboard tests/qa` | **PASS** (18 tests, 202 assertions) | Todos en verde |
| **PHPUnit Módulos (BD migrada)** | `php vendor/bin/phpunit --no-coverage tests/prospectos tests/superadmin tests/unit` | **PASS** (15 tests, 134 assertions) | Todos en verde |
| **PHPUnit Suite Completa** | `php vendor/bin/phpunit --no-coverage` | **FAIL** (40 tests, 19 errors, 1 failure) | Ver hallazgos §3 (causado por `ExampleDatabaseTest` + scraper activo en `:3002`) |
| **Node Scraper (`services/scraper`)** | `npm test` | **PASS** (8/8 tests, 2 suites) | Token interno, dedupe teléfono, heurística directorios |
| **Node WhatsApp (`services/whatsapp`)** | `npm test` | **PASS** (4/4 tests, 1 suite) | Token interno, límite diario nuevas conv, mensajes entrantes, QR/logout |

---

## 2. Cobertura de Pruebas Destructivas (`tests/qa/DestructiveQaTest.php`)

1. **Aislamiento multi-tenant estricto (IDOR)** (`testIdorBlockedAcrossProspectsFindingsTagsTemplatesDirectoriesAndChat`)
   - Usuario de Tenant A (`admin@alfa.local`) intenta acceder/modificar/eliminar recursos de Tenant B (`admin@beta.local`) por ID directo:
     - `GET /prospects/show/{B}`, `GET /prospects/edit/{B}`, `POST /prospects/update/{B}`, `POST /prospects/delete/{B}`, `POST /prospects/stage/{B}`, `POST /prospects/note/{B}` → `404 PageNotFoundException`, registro intacto.
     - `GET /findings/{B}` → `404 PageNotFoundException`; `POST /findings/{B}/convert` → HTTP `404`, `convertido` permanece en `0`.
     - `POST /config/tags/{B}/delete` → HTTP `404`, etiqueta intacta.
     - `POST /config/templates/{B}` y `POST /config/templates/{B}/delete` → HTTP `404`, plantilla intacta.
     - `POST /config/directories/{B}/toggle` → HTTP `404`, estado `activo` intacto.
     - `GET /chat/prospect/{B}` → `404 PageNotFoundException`; `POST /chat/send` con `prospect_id={B}` → redirect a `/chat` con error `'Prospecto no encontrado.'`, sin insertar en `wa_messages` ni invocar `WaClient::sendMessage()`.

2. **Límites de plan** (`testPlanLimitsBlockAgentsProspectsAndMonthlySearches`)
   - Con los topes del plan igualados al uso actual del tenant:
     - `POST /config/agents` (`max_agentes`) → HTTP `403`, usuario no creado.
     - `POST /prospects/store` (`max_prospectos`) → HTTP `403`, prospecto no creado.
     - `POST /search` (`max_busquedas_mes`) → HTTP `403`, búsqueda no creada.

3. **Dedupe por teléfono normalizado** (`testPhoneDedupeWithinSameTenantAndAllowedAcrossTenants`)
   - Conversión de 2 hallazgos en Tenant A con teléfonos equivalentes (`+54 9 11 7777-8888` y `5491177778888`) → `created = 1`, `linked = 1`, un único prospecto en Tenant A.
   - Conversión de hallazgo en Tenant B con el mismo teléfono `+5491177778888` → permitida (`created = 1`).
   - Importación CSV (`CsvHandler::importFromFile`) con `+54 9 11 9999-0001` y `+5491199990001` en Tenant A (`imported = 1`, `duplicates = 1`) y luego en Tenant B (`imported = 1`, `duplicates = 1`).

4. **Seguridad, Roles, CSRF y Resiliencia WA Offline**
   - `testRbacBlocksAgentAndTenantAdminFromRestrictedPanels`: `agente` bloqueado en `/config` y `/superadmin` (403 AJAX / redirect); `tenant_admin` bloqueado en `/superadmin` y `/superadmin/plans` (403 AJAX).
   - `testPostWithoutCsrfIsRejected`: `POST /config/tags` sin token CSRF rechazado (`SecurityException` / 403), sin inserción en BD.
   - `testChatReturns200WithWarningWhenWaServiceOffline`: `GET /chat` con `WaClient` devolviendo `offline => true` responde HTTP `200` y muestra `'Servicio de WhatsApp desconectado'`.

---

## 3. Bugs / Hallazgos Detectados

> Nota: Por regla de ownership (`TSK-23`), no se modificó ningún archivo bajo `app/`, `services/` ni tests ajenos.

1. **[ALTO — Infraestructura de Tests] `tests/database/ExampleDatabaseTest.php` destruye la BD `arm` en corrida completa**
   - **Evidencia:** Al ejecutar `vendor/bin/phpunit --no-coverage` completo, `ExampleDatabaseTest` (usa `DatabaseTestTrait`) ejecuta rollback de migraciones sobre el grupo `default` (`arm`), eliminando todas las tablas (`arm.users`, etc.). Los 19 tests posteriores (`ProspectsTest`, `SuperadminTest`, `TenantIsolationTest`, `DestructiveQaTest`) fallan con `Table 'arm.users' doesn't exist`.
   - **Recomendación:** Configurar un grupo `tests` aislado en `phpunit.dist.xml` / `.env` o eliminar/excluir `tests/database/ExampleDatabaseTest.php` (scaffold de ejemplo de CI4).
   - *(La BD `arm` fue restaurada con `php spark migrate && php spark db:seed MainSeeder` al finalizar las pruebas).*

2. **[MEDIO — Test acoplado a entorno] `SearchFindingsTest::testCreateSearchPersistsPendingAndHandlesOfflineScraper`**
   - **Evidencia:** Falló con `Failed asserting that two strings are identical. Expected: 'pending', Actual: 'running'` porque el microservicio scraper estaba escuchando en `127.0.0.1:3002` y procesó inmediatamente el dispatch.
   - **Recomendación:** Inyectar/mockear `ScraperClient` en ese test para no depender de si el puerto `3002` está arriba o caído.

3. **[MEDIO — Regla de Negocio R-H] `Findings::convert` / `Findings::convertSingle` no aplican filtro `plan:prospectos`**
   - **Evidencia:** En `app/Config/Routes/Search.php`, las rutas `findings/convert` y `findings/(:num)/convert` solo tienen `['auth', 'tenant']`, a diferencia de `prospects/store` y `prospects/import` que incluyen `'plan:prospectos'`. Un tenant que alcanzó `max_prospectos` podría superar su cuota convirtiendo hallazgos.
   - **Recomendación:** Agregar verificación de `max_prospectos` en `Findings::processConversion` (o filtro `plan:prospectos` en las rutas de conversión).


---

# 🛡️ QA Report — TSK-45 (QA Fase 2: ARM Agéntico)

**Fecha:** 2026-12-05 · **Agente:** `claude-fase2` · **Rama:** `tsk-45` (sobre TSK-41…TSK-44)
**Alcance:** aislamiento multi-tenant de todos los recursos de la Fase 2, RBAC/CSRF, guardrails de precios y descuentos (R-L), XSS, handoff humano (CU-K4, R-M), y el motor Node contra MySQL real (R-K, R-L, R-N).

## 1. Resumen ejecutivo

| Suite | Comando | Resultado |
|---|---|---|
| **QA Fase 2 (`tests/qa/AgenticQaTest.php`)** | `php vendor/bin/phpunit --no-coverage tests/qa/AgenticQaTest.php` | **PASS** (8 tests, 155+ assertions) |
| QA completo (`tests/qa`, W2 + Fase 2) | `php vendor/bin/phpunit --no-coverage tests/qa` | **PASS** (14 tests) |
| **PHPUnit suite completa** | `php vendor/bin/phpunit --no-coverage` | **PASS** (60 tests, 701 assertions) — también con el motor IA encendido |
| **Motor agéntico** (`services/agents`) | `npm test` | **PASS** (21/21: 16 unitarios + **5 de integración contra MySQL `arm_test`**) |
| WhatsApp (`services/whatsapp`) | `npm test` | **PASS** (6/6, incluye el gancho al motor) |
| Scraper (`services/scraper`) | `npm test` | **PASS** (8/8) |

## 2. Cobertura (`tests/qa/AgenticQaTest.php`)

1. **IDOR en toda la Fase 2** — beta contra recursos de alfa: `POST /agents/{id}` (+`toggle`, `delete`), `/catalog/{id}` (+`toggle`, `delete`), `/knowledge/{id}/approve|delete`, `/agents/sandbox` con agente ajeno → **404**, registros intactos; `GET/POST /quotes/{id}`, `/quotes/{id}/estado|send`, `GET/POST /tickets/{id}`, `/handoff/{id}/toggle` → **404**, sin cambios; crear cotización/ticket sobre prospecto ajeno → **404**; 7 listados de beta no filtran el marcador secreto de alfa.
2. **Mass-assignment** — `tenant_id` forjado en catálogo, conocimiento, tickets y cotizaciones se ignora; en cotizaciones también se ignoran `total`, `precio`, `estado=pagada`, `created_by_ai`, `items_json` (total recalculado 3 × 80 = 240.00, `borrador`, el prospecto NO pasa a Ganado).
3. **RBAC** — `agente`: 403 en `/agents`, `/agents/sandbox`, `/catalog`, `/knowledge` (GET y POST, sin crear nada); 200 en `/quotes`, `/quotes/new`, `/tickets`. `superadmin` (sin tenant) y anónimo → redirección.
4. **CSRF** — `POST /tickets`, `/catalog`, `/handoff/{id}/toggle` sin token → rechazados, sin efectos.
5. **Guardrails R-L** — cantidades 100000 / 1.5 / "abc", descuento −5 y 100.01, producto inexistente, `payment_url=javascript:` → **422** sin crear cotización; 100 % es el máximo humano (total 0.00); `max_descuento_pct` 150 / −1 / "abc" en agentes IA → 422.
6. **XSS** — `<script>` en prospecto, producto, ticket y agente sale escapado en `/quotes`, `/quotes/{id}`, `/quotes/new`, `/tickets`, `/tickets/{id}`, `/catalog`, `/agents`, ficha y `/chat`.
7. **Handoff con registros de la IA** — cotización IA sin moneda por ítem se muestra como 160,00 USD; ticket IA en la ficha; la notificación `handoff` llega a `/notifications/unread`; el chat muestra "IA pausada" + "Reactivar IA"; reactivar → `ai_paused=0`; respuesta manual → vuelve a 1 (R-M); cotización IA `pagada` → prospecto **Ganado**.
8. **Motor caído** — sandbox → 502 con mensaje legible; el conocimiento se guarda igual (indexado best-effort).

## 3. Motor Node contra MySQL real (`services/agents/test/integration.test.js`)

Datos de dos tenants en `arm_test`, LLM y WhatsApp falsos, repositorio y SQL **reales**:
- `ingest-doc`: 1 chunk; reindexar no duplica; doc de otro tenant → `doc_not_found`, 0 chunks.
- `sandbox` (R-K): el prompt contiene producto y FAQ del tenant 1 y **nada** del tenant 2 aunque la pregunta lo nombre; fuentes ajenas citadas por el LLM se descartan; 0 escrituras.
- `respond` (R-L): el LLM manda `precio: 1`, un SKU del tenant 2 y un `product_id` del tenant 2 → la cotización guarda solo el ítem propio a 80 (total 152.00 con 5 %), `created_by_ai=1`, saliente con `ai_agent_id`, etapa → Negociacion.
- Handoff por descuento 50 % > 10 %: `ai_paused=1`, notificación `handoff` con payload exacto, sin cotización; siguiente mensaje → `skipped_paused` sin llamar al LLM.
- R-N: con `max_ai_respuestas_mes` igual a los salientes IA del mes → `skipped / ai_quota_reached` (cuota restaurada).
- Si MySQL no está disponible la suite se **salta** (no falla).

## 4. Hallazgos

| # | Severidad | Hallazgo | Estado |
|---|---|---|---|
| H-1 | **Alta (entorno)** | Con un microservicio encendido en la máquina (p. ej. el motor IA en `:3103`), los tests PHP llamaban al servicio **real**, que usa la BD de desarrollo `arm` y no `arm_test`: `AgentsStudioTest` fallaba (`page_http_404` de una descarga real) y un `ingest-doc`/`sandbox` con ids de `arm_test` podía leer o indexar datos de `arm`. Misma clase de fallo que el scraper en TSK-23. | **Corregido:** `phpunit.dist.xml` fuerza `ARM_AGENTS_URL`, `ARM_SCRAPER_URL`, `ARM_WHATSAPP_URL` a `127.0.0.1:9`; suite verde con el motor encendido; verificado que `arm` quedó sin cambios. |
| H-2 | Media (UX) | `App::$defaultLocale = 'en'` y no hay `app/Language/es`: los errores de validación llegan en inglés ("must be greater than or equal to…") en una UI en español. Afecta a toda la app, no solo a la Fase 2. | **Corregido:** `app/Language/es/{Validation,Security}.php` y `App::$defaultLocale = 'es'`; los asserts de `AgenticQaTest` ahora esperan el texto en español. |
| H-3 | Media (UX) | El desplegable de notificaciones del topbar solo muestra el contador; las notificaciones `handoff` de alta prioridad no se listan ni enlazan al chat. | **Corregido:** el topbar lista las no leídas (handoff primero, en rojo, con motivo) enlazando a `chat/prospect/{id}`, con "Marcar como leídas"; texto vía `textContent` (sin XSS). Se quitó el polling duplicado del dashboard. Verificado en navegador. |
| H-4 | Baja | `POST /quotes/{id}/send` responde 502 también cuando el prospecto no tiene WhatsApp válido (error del usuario, debería ser 422). | **Corregido:** `QuoteService::send` lanza `InvalidArgumentException` → 422; 502 queda para fallos del servicio. Cubierto en `SalesTest`. |
| H-5 | Baja (ops) | `start-services.ps1`/`stop-services.ps1` no levantan el motor IA (`:3103`); `API_AGENTES.md` no documenta `action: "skipped"` + `reason` ni el formato de `extract-url`. | **Corregido:** scripts arrancan/detienen `:3103`; `API_AGENTES.md` Rev2 documenta `skipped`/`reason`, sandbox, `extract-url`, errores y variables de entorno. |
| H-6 | Info | Límites conocidos marcados `ponytail:` en el motor: horario en hora del servidor, RAG léxico sin embeddings, ventana de DNS rebinding en `extract-url`. | Aceptado para el MVP. |
| H-7 | **Alta** | Prueba E2E 2026-12-06 (búsqueda real "dentistas · Managua"): Google Maps entrega el teléfono en formato local ("8956 7142") y el scraper siempre anteponía `+54` → `+5489567142` en vez de `+50589567142`. Un envío por WhatsApp iría a un número equivocado. | **Corregido:** el scraper toma el prefijo de `tenants.pais` (ISO-2, tabla en `services/scraper/src/phone.js`); el superadmin solo acepta códigos ISO-2. Verificado con búsqueda real: `+505…`. Test en `scraper.test.js` y `SuperadminTest`. |
| H-8 | Media | El scraper escribía `created_at`/`updated_at` con `NOW()` (hora local de MySQL, UTC−6) y el resto de la app en UTC: hallazgos y búsquedas con 6 h de diferencia. | **Corregido:** `UTC_TIMESTAMP()` en `worker.js` (los servicios whatsapp y agents ya usaban UTC). Verificado con búsqueda real. |
| H-9 | **Alta** | Mismo fallo que H-7 en la carga manual (crear/editar prospecto) y la importación CSV: `CsvHandler::normalizePhone` convertía "8956 7142" en `+89567142` (sin país). | **Corregido:** `normalizePhone($tel, $prefijo)` con el país del tenant (misma tabla y reglas que el scraper); placeholder del formulario neutral. Test `testLocalPhonesGetTenantCountryCode`; verificado en navegador (`8888 1234` → `+50588881234`). |
| H-10 | **Alta (requisito)** | R-I no se cumplía: eliminar un prospecto lo borraba con `ON DELETE CASCADE` junto con su chat (`wa_messages`), actividades, cotizaciones y tickets. | **Corregido:** soft delete (`prospects.deleted_at`, migración `ArchiveProspects`, `ProspectModel::$useSoftDeletes`). El prospecto sale de la app y de la bandeja; abrir o enviar a su chat → 404; WhatsApp y el motor IA lo ignoran (`deleted_at IS NULL`), así que los mensajes entrantes de ese número no se registran ni reciben respuesta de la IA. El historial queda en la BD y el número puede volver a cargarse como prospecto nuevo. Test `ChatTest::testDeletingProspectArchivesChatAndBlocksSending`; verificado en navegador. |
