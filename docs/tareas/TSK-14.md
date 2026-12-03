# TSK-14 — Prospectos + CSV
**Agente:** ia-prospectos   **Wave:** W1   **Estado:** done

## Resultado esperado
Módulo de Prospectos y CSV funcional bajo `/prospects`:
- `/prospects`: listado con filtro por etapa (`Nuevo`, `Contactado`, `Interesado`, `Negociacion`, `Ganado`, `Perdido`), búsqueda por nombre/teléfono, y vista pipeline/tabla.
- CRUD: crear (respetando límite `plan:prospectos` y dedupe por teléfono normalizado dentro del tenant), ver ficha (`/prospects/show/{id}`) con historial `activities`, cambiar etapa (registrando en `activities`), asignar agente y asignar etiquetas (`prospect_tag`), agregar nota.
- `ProspectsIO` + `CsvHandler`: importar prospectos desde CSV (validando mime/tamaño ≤5MB, dedupe por teléfono, límite de plan) y exportar prospectos a CSV.

## OWNERSHIP (paths que PUEDO crear/editar — nada fuera de esto)
- `app/Controllers/Prospects.php`
- `app/Controllers/ProspectsIO.php`
- `app/Libraries/CsvHandler.php`
- `app/Views/prospects/**`
- `app/Config/Routes/Prospects.php`
- `tests/prospectos/ProspectsTest.php`
- `docs/tareas/TSK-14.md`

## Consumo (solo lectura)
- `app/Models/ProspectModel.php`, `app/Models/TagModel.php`, `app/Models/ActivityModel.php`, `app/Models/UserModel.php`, `app/Models/BaseTenantModel.php`, `app/Models/TenantModel.php`, `app/Models/PlanModel.php`
- `app/Libraries/TenantContext.php`
- `app/Filters/AuthFilter.php`, `app/Filters/TenantFilter.php`, `app/Filters/PlanFilter.php`
- `app/Helpers/ui_helper.php`
- `app/Views/layouts/main.php`

## Verificación
`C:\Users\ILUNA\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe vendor/bin/phpunit --no-coverage tests/prospectos/ProspectsTest.php`

## Checklist de seguridad aplicado
- [x] `esc()` en toda salida HTML; `JSON_HEX_TAG|JSON_HEX_AMP` para datos en JS
- [x] Query Builder / Model únicamente (sin SQL interpolado)
- [x] `tenant_id` vía `TenantContext::requireId()` en toda consulta/escritura de tablas tenant
- [x] Validación server-side con `$this->validate()` en cada POST/PUT y CSRF activo
- [x] Uploads CSV: `isValid()`, mime whitelist, `getRandomName()`, máx 5MB
- [x] Rutas protegidas con `['filter' => ['auth', 'tenant']]`

## Journal
- 2026-12-03T19:11:00Z Tarea reclamada por `ia-prospectos`. Revisando modelos, librerías, layout y tests existentes.
- 2026-12-03T19:13:00Z Implementados `app/Config/Routes/Prospects.php`, `app/Libraries/CsvHandler.php`, `app/Controllers/Prospects.php`, `app/Controllers/ProspectsIO.php`, vistas `app/Views/prospects/*` y `tests/prospectos/ProspectsTest.php`.
- 2026-12-03T19:13:35Z Verificación PHPUnit exitosa (`OK (6 tests, 61 assertions)`):

```text
C:\Users\ILUNA\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe vendor/bin/phpunit --no-coverage tests/prospectos/ProspectsTest.php
PHPUnit 10.5.67 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.37
Configuration: C:\Repositorios\ARM\any-bot\phpunit.dist.xml

......                                                              6 / 6 (100%)

Time: 00:00.310, Memory: 16.00 MB

OK (6 tests, 61 assertions)
```
