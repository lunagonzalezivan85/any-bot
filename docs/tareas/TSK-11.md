# TSK-11 — Panel Superadmin
**Agente:** ia-superadmin   **Wave:** W1   **Estado:** done

## Resultado esperado
Panel Superadmin funcional en `/superadmin`, `/superadmin/tenants` y `/superadmin/plans`:
- `/superadmin`: resumen global (tenants activos, suspendidos, total prospectos, búsquedas del mes) + lista de tenants con su plan y botón suspender/reactivar.
- `/superadmin/tenants`: CRUD de tenants + al crear un tenant se crea también su usuario `tenant_admin` (password con `password_hash`).
- `/superadmin/plans`: CRUD de planes (`nombre`, `max_busquedas_mes`, `max_prospectos`, `max_agentes`, `max_conv_wa_dia`, `activo`).

## OWNERSHIP
- `app/Controllers/Superadmin/DashboardController.php`
- `app/Controllers/Superadmin/TenantsController.php`
- `app/Controllers/Superadmin/PlansController.php`
- `app/Views/superadmin/_nav.php`
- `app/Views/superadmin/dashboard.php`
- `app/Views/superadmin/tenants/index.php`
- `app/Views/superadmin/tenants/form.php`
- `app/Views/superadmin/plans/index.php`
- `app/Views/superadmin/plans/form.php`
- `app/Config/Routes/Superadmin.php`
- `tests/superadmin/SuperadminTest.php`
- `docs/tareas/TSK-11.md`

## Consumo (solo lectura)
- `app/Models/*` (`PlanModel`, `TenantModel`, `UserModel`, `ProspectModel`, `SearchModel`)
- `app/Views/layouts/main.php`
- `app/Config/Routes.php`, `app/Config/Filters.php`, `app/Filters/*`
- `app/Helpers/ui_helper.php`

## Verificación
Comando:
```powershell
C:\Users\ILUNA\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe vendor/bin/phpunit --no-coverage tests/superadmin/SuperadminTest.php
```

Salida:
```text
PHPUnit 10.5.67 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.37
Configuration: C:\Repositorios\ARM\any-bot\phpunit.dist.xml

....                                                                4 / 4 (100%)

Time: 00:00.455, Memory: 16.00 MB

OK (4 tests, 55 assertions)
```

## Checklist de seguridad aplicado
- [x] `esc()` en toda salida HTML
- [x] Query Builder / Model únicamente (sin SQL interpolado)
- [x] Validación server-side con `$this->validate()` en cada POST
- [x] CSRF activo en formularios (`csrf_field()`)
- [x] Password del `tenant_admin` con `password_hash(..., PASSWORD_DEFAULT)`
- [x] Rutas protegidas con `['filter' => ['auth', 'role:superadmin']]`

## Journal
- 2026-12-03T19:10:41Z Tarea reclamada por `ia-superadmin`. Explorando modelos, filtros, rutas y layout existentes.
- 2026-12-03T19:13:00Z Implementados rutas `app/Config/Routes/Superadmin.php`, controladores `DashboardController`, `TenantsController`, `PlansController`, vistas bajo `app/Views/superadmin/` y suite `tests/superadmin/SuperadminTest.php`.
- 2026-12-03T19:13:18Z Verificación PHPUnit exitosa (`OK (4 tests, 55 assertions)`). Estado marcado como `done`.
