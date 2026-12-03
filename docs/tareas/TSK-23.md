# TSK-23 — QA Destructivo (Wave 2)
**Agente:** ia-qa   **Wave:** W2   **Estado:** done

## Resultado esperado (qué debe ser verdad al terminar)
Suite de pruebas destructivas `tests/qa/DestructiveQaTest.php` creada y ejecutada cubriendo:
1. Aislamiento multi-tenant estricto (IDOR en prospectos, hallazgos, etiquetas, plantillas, directorios y chat).
2. Límites de plan (`max_agentes`, `max_prospectos`, `max_busquedas_mes`).
3. Dedupe por teléfono normalizado dentro del mismo tenant y permisión entre tenants distintos (conversión de hallazgos e importación CSV).
4. Seguridad / Roles / CSRF / Sesión caída (`agente` bloqueado en `/config` y `/superadmin`, `tenant_admin` bloqueado en `/superadmin`, POST sin CSRF rechazado, `/chat` con servicio WhatsApp offline responde 200 con aviso).
5. Ejecución de suite completa PHPUnit y tests de ambos servicios Node (`services/scraper` y `services/whatsapp`), con resultados documentados en `docs/QA_REPORT.md`.

## OWNERSHIP (paths que PUEDO crear/editar — nada fuera de esto)
- `tests/qa/DestructiveQaTest.php`
- `docs/QA_REPORT.md`
- `docs/tareas/TSK-23.md`

## Consumo (contratos/models/archivos ajenos que solo LEO)
- `docs/PLAN_MULTIAGENTE.md`, `docs/REQUERIMIENTOS.md`, `.devin/skills/arm-arquitectura/SKILL.md`
- `app/Config/Routes/*.php`, `app/Filters/*.php`, `app/Controllers/**`, `app/Libraries/**`, `app/Models/**`
- `tests/**`, `services/scraper/**`, `services/whatsapp/**`

## Verificación (comando + resultado esperado)
- `C:\Users\ILUNA\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe vendor/bin/phpunit --no-coverage tests/qa/DestructiveQaTest.php` → `OK (6 tests, 73 assertions)`
- Suite PHPUnit completa y suites por módulo ejecutadas → resultados reales documentados en `docs/QA_REPORT.md`
- `services/scraper` (`npm test`) → `8/8 pass`
- `services/whatsapp` (`npm test`) → `4/4 pass`

## Checklist de seguridad aplicado
- [x] Sin modificación de `app/` ni `services/` (solo lectura para auditoría/tests).
- [x] Limpieza de registros de prueba en `tearDown()` / `finally` para no contaminar la BD.

## Journal
- 2026-12-03 TSK-23 claimed por `ia-qa`. Iniciando análisis de rutas, filtros, controladores y suite existente.
- 2026-12-03 Creada suite destructiva en `tests/qa/DestructiveQaTest.php`.
- 2026-12-03 Ejecutado `vendor/bin/phpunit --no-coverage tests/qa/DestructiveQaTest.php`: `OK (6 tests, 73 assertions)`.
- 2026-12-03 Ejecutada suite completa `vendor/bin/phpunit --no-coverage`: `Tests: 40, Assertions: 170, Errors: 19, Failures: 1` (19 errores por `tests/database/ExampleDatabaseTest.php` haciendo rollback de BD `arm`; 1 fallo en `SearchFindingsTest` por scraper activo en `127.0.0.1:3002`). Restaurada BD con `php spark migrate && php spark db:seed MainSeeder` y verificados módulos en verde (`tests/chat tests/config tests/dashboard tests/qa`: 18 tests, 202 assertions; `tests/prospectos tests/superadmin tests/unit`: 15 tests, 134 assertions).
- 2026-12-03 Ejecutados tests Node: `services/scraper` (8/8 pass) y `services/whatsapp` (4/4 pass).
- 2026-12-03 Generado `docs/QA_REPORT.md` y marcado TSK-23 como `Estado: done`.
