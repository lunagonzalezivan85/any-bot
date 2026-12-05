# SEC-2 — Aislamiento multi-tenant (IDOR, mass assignment, SQLi, uploads)

**Agente:** claude-fase2   **Wave:** SEC (plan `docs/PLAN_SEGURIDAD_PARALELO.md`)   **Estado:** done

## Resultado esperado (qué debe ser verdad al terminar)
1. Ninguna ruta con id numérico (las 38 de la app) permite a un tenant leer o modificar registros de otro, y una ruta nueva sin cobertura hace fallar el test.
2. `forTenant()` falla cerrado: sin tenant en contexto lanza excepción en vez de devolver datos de todos.
3. Sin SQL interpolado, sin `tenant_id` tomado del cliente, sin asignación masiva de la petición entera.
4. Uploads validados (tamaño, extensión, MIME real, nombre aleatorio fuera de `public/`) y export CSV sin inyección de fórmulas.

## OWNERSHIP
- `app/Models/BaseTenantModel.php` (`forTenant`), `app/Libraries/CsvHandler.php` (export)
- `tests/qa/TenantIdorAuditTest.php`
- `docs/SECURITY_AUDIT.md` (sección SEC-2), `docs/tareas/SEC-2.md`, `docs/board.md` (fila SEC-2)

## Verificación
- `php vendor/bin/phpunit --no-coverage tests/qa/TenantIdorAuditTest.php` → verde
- `php vendor/bin/phpunit --no-coverage` → suite completa verde

## Checklist de seguridad aplicado
- [x] IDOR: barrido automático de todas las rutas con id, con oráculo de “fila idéntica”
- [x] `TenantContext` obligatorio (`forTenant` sin tenant → excepción)
- [x] SQLi: Query Builder o binds `?` en todo `app/`
- [x] Mass assignment: ningún controlador pasa `getPost()` completo a un modelo
- [x] Uploads y export CSV

## Journal
- 2026-12-05 — `claimed` por `claude-fase2`. Rama `sec-2` encadenada sobre `sec-1`.
- 2026-12-05 — Validado el oráculo del barrido: ejecutado como admin de **Beta** contra sus propios registros detecta 35 accesos (GET 200 con datos, POST ok:true, filas modificadas); como admin de **Alfa**, 0.
- 2026-12-05 — `done`. Evidencia (detalle en `docs/SECURITY_AUDIT.md` § SEC-2):
  - `php vendor/bin/phpunit --no-coverage tests/qa/TenantIdorAuditTest.php` → `OK (4 tests, 6 assertions)`: cobertura de las 38 rutas con id, ninguna lee ni toca datos de Beta (incluye superadmin, actividades creadas y prospectos convertidos), `forTenant()` sin tenant lanza excepción, export CSV neutraliza `=`/`@`/`+cmd` y respeta teléfonos.
  - `php vendor/bin/phpunit --no-coverage` → `OK (71 tests, 740 assertions)`.
