# TSK-W0-3 — Auth + Filters (auth, tenant, plan) + TenantContext + Routes base

**Agente:** fundaciones   **Wave:** W0   **Estado:** done

## Resultado esperado
- `TenantContext` en `app/Libraries/TenantContext.php`
- `AuthFilter`, `TenantFilter`, `PlanFilter`, `RoleFilter` en `app/Filters/`
- Registrados en `app/Config/Filters.php` (incluyendo CSRF activo en POST)
- `AuthController` (login/logout) + vista `app/Views/auth/login.php`
- `app/Config/Routes.php` cargando `app/Config/Routes/*.php` + `app/Config/Routes/Auth.php`
- Tests de aislamiento multi-tenant y login/suspensión en `tests/unit/TenantIsolationTest.php`

## OWNERSHIP
- `app/Libraries/TenantContext.php`
- `app/Filters/**`, `app/Config/Filters.php`
- `app/Controllers/AuthController.php`, `app/Views/auth/login.php`
- `app/Config/Routes.php`, `app/Config/Routes/Auth.php`
- `tests/unit/TenantIsolationTest.php`
- `docs/tareas/TSK-W0-3.md`

## Consumo
- `app/Models/UserModel.php`, `app/Models/TenantModel.php`, `app/Models/PlanModel.php`, `app/Models/ProspectModel.php`

## Verificación
- `php vendor/bin/phpunit tests/unit/TenantIsolationTest.php` pasa verde (login válido/inválido, tenant suspendido bloqueado, 2 tenants no se ven entre sí)

## Checklist de seguridad aplicado
- [x] `password_verify()` en login + `session()->regenerate()` al autenticar
- [x] CSRF activo en `Filters.php`
- [x] `tenant_id` resuelto siempre desde sesión vía `TenantContext`, nunca desde input
- [x] Tenant `suspendido` bloqueado en login y en `TenantFilter`

## Journal
- 2026-12-03T11:51:15-06:00 — `claimed` por `fundaciones`. Implementando `TenantContext`, filtros, auth y pruebas de aislamiento.
- 2026-12-03T11:52:24-06:00 — `done`. `TenantIsolationTest` ejecutado con PHPUnit: `Tests: 3, Assertions: 15` pasando (aislamiento de 2 tenants, login válido/inválido con CSRF, y bloqueo de tenant suspendido).
