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
