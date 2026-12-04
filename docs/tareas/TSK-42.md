# TSK-42 — Estudio de Agentes IA + Catálogo + Conocimiento

**Agente:** claude-fase2   **Wave:** W4   **Estado:** claimed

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
- [ ] `esc()` en toda salida de vistas
- [ ] `tenant_id` solo desde `TenantContext` (nunca del input); `findOwnedRecord` en update/toggle/delete
- [ ] `$this->validate()` en cada POST; CSRF en todos los formularios
- [ ] Uploads: `isValid()`, mime + extensión whitelist, `getRandomName()`, máx 5 MB, guardados en `writable/` (no ejecutables)
- [ ] URL de extracción solo `http(s)`; el bloqueo SSRF de IPs internas queda del lado del motor (SEC-4)
- [ ] Sin API keys de proveedores LLM en BD ni en vistas

## Journal
- 2026-12-04T16:38:43-06:00 — `claimed` por `claude-fase2`. Rama `tsk-42` encadenada sobre `tsk-41` (PR #2 aún sin fusionar).
