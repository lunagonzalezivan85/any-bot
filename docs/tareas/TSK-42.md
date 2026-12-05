# TSK-42 — Estudio de Agentes IA + Catálogo + Conocimiento

**Agente:** claude-fase2   **Wave:** W4   **Estado:** done

## Resultado esperado (qué debe ser verdad al terminar)
- `/agents`: CRUD de agentes IA (CU-I1) con rol, proveedor, modelo, instrucciones, tono, objetivo, horario y `max_descuento_pct`; activar/pausar (CU-I2); límite `plans.max_ai_agents` al crear.
- `/agents/sandbox`: chat de prueba contra `services/agents` (`POST /sandbox`, contrato API_AGENTES §2), con aviso claro si el motor no está disponible (CU-I3).
- `/catalog`: CRUD de productos + importación CSV con upsert por SKU (CU-J1).
- `/knowledge`: FAQs y textos, subida PDF/TXT (5 MB, mime whitelist, fuera de `public/`), extracción desde URL vía `POST /knowledge/extract-url` → borradores para aprobar (CU-J2, CU-J3). Cada doc activo se manda a indexar con `POST /knowledge/ingest-doc` (best-effort).
- Todo restringido a `tenant_admin` y aislado por `tenant_id` vía `TenantContext`.

## OWNERSHIP (paths que PUEDO crear/editar — nada fuera de esto)
- `app/Controllers/Agents/**`, `app/Views/agents/**`, `app/Config/Routes/Agents.php`
- `app/Libraries/AgentsClient.php`, `app/Libraries/CatalogCsv.php`, `app/Libraries/KnowledgeBase.php`
- `tests/agents/**`
- `docs/tareas/TSK-42.md`, `docs/board.md` (solo la fila TSK-42)

## Consumo (contratos/models/archivos ajenos que solo LEO)
- Models de TSK-41 (`AiAgentModel`, `ProductModel`, `KnowledgeDocModel`, `KnowledgeChunkModel`, `PlanModel`, `TenantModel`)
- `App\Controllers\Config\BaseConfigController`, `App\Libraries\CsvHandler::validateUpload`, filtros `auth`/`tenant`/`role`
- `docs/contratos/API_AGENTES.md` §2–§3, `docs/FASE2_ARM_AGENTICO.md` módulos I y J

## Verificación (comando + resultado esperado)
- `php vendor/bin/phpunit --no-coverage tests/agents` → verde
- `php vendor/bin/phpunit --no-coverage` → suite completa verde
- Smoke HTTP: `/agents`, `/agents/sandbox`, `/catalog`, `/knowledge` → 200 como `tenant_admin`; 403 como `agente`

## Checklist de seguridad aplicado
- [x] `esc()` en toda salida de vistas
- [x] `tenant_id` solo desde `TenantContext` (nunca del input); `findOwnedRecord` en update/toggle/delete
- [x] `$this->validate()` en cada POST; CSRF en todos los formularios
- [x] Uploads: `isValid()`, mime + extensión whitelist, `getRandomName()`, máx 5 MB, guardados en `writable/` (no ejecutables)
- [x] URL de extracción solo `http(s)`; el bloqueo SSRF de IPs internas queda del lado del motor (SEC-4)
- [x] Sin API keys de proveedores LLM en BD ni en vistas

## Journal
- 2026-12-04T16:38:43-06:00 — `claimed` por `claude-fase2`. Rama `tsk-42` encadenada sobre `tsk-41` (PR #2 aún sin fusionar).
- 2026-12-04T16:46:44-06:00 — `done`. Rutas `/agents`, `/agents/sandbox`, `/catalog`, `/knowledge` (`auth`, `tenant`, `role:tenant_admin`); controllers en `Controllers/Agents/` sobre `BaseAgentsController` (extiende `Config\BaseConfigController`); libraries `AgentsClient`, `CatalogCsv`, `KnowledgeBase`. Verificación:
  - `php vendor/bin/phpunit --no-coverage tests/agents` → `OK (8 tests, 88 assertions)` (acceso por rol, CRUD + límite de plan + validación + aislamiento en agentes y catálogo, import CSV con upsert por SKU, parser de precios, FAQ/borrador/aprobación, motor offline, extracción web con cliente falso).
  - `php vendor/bin/phpunit --no-coverage` → `OK (45 tests, 457 assertions)`, 0 filas residuales.
  - Smoke HTTP en `localhost:8081` (BD `arm`): las 4 páginas → 200; crear/editar/borrar agente por formulario → 303 + flash; sandbox con motor apagado → aviso "no está disponible"; UTF-8 verificado en BD (`C3AD`).
- Decisiones: el límite `plans.max_ai_agents` cuenta agentes creados (no solo activos); los agentes nacen pausados. Import solo CSV (Excel → "guardar como CSV": no hay lib de XLSX y Packagist está bloqueado en esta red). PDF: PHP guarda el archivo y el motor extrae el texto al indexar. Precios aceptan formatos LatAm/US (`1.500,50`, `1,500.50`, `2.990`).
- No cubierto por tests automáticos: la subida real de PDF/TXT (`UploadedFile` no se puede simular en feature tests); `validateUpload`/`storeUpload` siguen el patrón de `CsvHandler`.
- Para el orquestador / TSK-43:
  - Falta entrada en el sidebar (`layouts/partials/sidebar.php`, fuera de mi ownership): enlazar `/agents` como "Agentes IA".
  - Formato asumido de `POST /knowledge/extract-url` (API_AGENTES §3 no lo detalla): `products_draft[]` = `{sku?, nombre, descripcion?, precio?, moneda?, stock?, payment_url?}`, `faqs_draft[]` = `{pregunta, respuesta}`. Conviene fijarlo en el contrato.
  - El motor lee los archivos en `writable/uploads/<knowledge_docs.archivo_path>` (`knowledge/<tenant_id>/<random>.pdf|txt`).
  - URL del motor configurable con `ARM_AGENTS_URL` (default `http://127.0.0.1:3103`). El bloqueo SSRF de IPs internas en `extract-url` queda en el motor (SEC-4); PHP solo admite `http(s)`.
