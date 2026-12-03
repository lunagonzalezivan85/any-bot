# TSK-12 — Configuración del Tenant

- **Estado:** done
- **Agente:** ia-config
- **Wave:** 1

## Objetivo
Implementar el módulo de configuración del tenant (`/config`) para `tenant_admin`:
- Vista principal (`/config`) con accesos/tabs a Agentes, Etiquetas, Plantillas WhatsApp y Directorios locales.
- Agentes (`/config/agents`): listar, crear (respetando límite del plan), activar/desactivar.
- Etiquetas (`/config/tags`): crear/eliminar etiquetas (`nombre`, `color`).
- Plantillas WhatsApp (`/config/templates`): crear/editar/eliminar plantillas (`nombre`, `cuerpo`).
- Directorios (`/config/directories`): crear/activar/desactivar directorios configurables (`nombre`, `url_base`, `pais`, `selectores` JSON).

## Ownership
- `app/Controllers/Config/**` (`BaseConfigController.php`, `IndexController.php`, `AgentsController.php`, `TagsController.php`, `TemplatesController.php`, `DirectoriesController.php`)
- `app/Views/config/**` (`_tabs.php`, `index.php`, `agents.php`, `tags.php`, `templates.php`, `directories.php`)
- `app/Config/Routes/Config.php`
- `tests/config/ConfigTest.php`
- `docs/tareas/TSK-12.md`

## Journal
- 2026-12-03: Tarea tomada por `ia-config`. Revisados skills (`arm-arquitectura`, `arm-diseno`, `arm-componentes`), requerimientos (`CU-B2`, `CU-C5`, `CU-D3`, `CU-E4`, `R-G`, `R-H`), modelos y filtros existentes (`TenantContext`, `BaseTenantModel`, `PlanFilter`).
- 2026-12-03: Creadas rutas bajo `/config` con filtros `auth`, `tenant`, `role:tenant_admin` (y `plan:agentes` en `POST /config/agents`).
- 2026-12-03: Implementados controladores en `app/Controllers/Config/` con aislamiento estricto por `TenantContext::requireId()` / `forTenant()`, validación en cada POST y verificación de límite de plan al crear y reactivar agentes.
- 2026-12-03: Implementadas vistas Bootstrap 5 / Silva en español en `app/Views/config/` extendiendo `layouts/main`, con `esc()`, `csrf_field()`, tabs de navegación y estados vacíos.
- 2026-12-03: Creado `tests/config/ConfigTest.php` cubriendo control de acceso por rol, límite de agentes del plan, aislamiento entre tenants y CRUD de agentes, etiquetas, plantillas y directorios.

## Verificación
Comando ejecutado:
```bash
C:\Users\ILUNA\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe vendor/bin/phpunit --no-coverage tests/config/ConfigTest.php
```

Salida:
```text
PHPUnit 10.5.67 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.37
Configuration: C:\Repositorios\ARM\any-bot\phpunit.dist.xml

.....                                                               5 / 5 (100%)

Time: 00:00.377, Memory: 16.00 MB

OK (5 tests, 48 assertions)
```
