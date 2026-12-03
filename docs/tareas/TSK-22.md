# TSK-22 — Dashboard completo + Notificaciones

- **Wave:** 2
- **Estado:** done
- **Agente:** ia-dashboard
- **Fecha:** 2026-12-03

## Ownership
- `app/Controllers/Dashboard.php`
- `app/Controllers/Notifications.php`
- `app/Views/dashboard/**`
- `app/Config/Routes/Dashboard.php`
- `tests/dashboard/DashboardTest.php`
- `docs/tareas/TSK-22.md`

## Resumen de implementación
- `app/Config/Routes/Dashboard.php`: Rutas `GET /dashboard`, `GET /notifications/unread` y `POST /notifications/read-all` protegidas bajo los filtros `['auth', 'tenant']`.
- `app/Controllers/Dashboard.php`: Controlador del dashboard comercial filtrado por `TenantContext::requireId()`. Calcula métricas reales del tenant (total de prospectos, hallazgos pendientes y totales, mensajes WhatsApp enviados/recibidos, búsquedas del mes), embudo de conversión por etapa (`Nuevo`, `Contactado`, `Interesado`, `Negociacion`, `Ganado`, `Perdido`), fuentes que más convierten (total, ganados y tasa de conversión), resumen de actividad por agente y feed de actividades recientes (`activities`).
- `app/Controllers/Notifications.php`: Endpoints JSON `GET /notifications/unread` (`{ ok: true, data: { count, items } }`) y `POST /notifications/read-all` (marca `leida = 1` únicamente para el tenant y usuario activo).
- `app/Views/dashboard/index.php`: Vista basada en `layouts/main` (Silva / One UI) en español con `esc()`, `ui_badge()`, `ui_stage_color()`, `ui_date()`, gráfico embudo con ApexCharts (`public/assets/libs/apexcharts/apexcharts.min.js`) y polling periódico para actualizar `#arm-notif-badge`.
- `tests/dashboard/DashboardTest.php`: Pruebas de integración con `FeatureTestTrait` que verifican HTTP 200 en `/dashboard`, métricas del tenant, aislamiento estricto entre tenants en métricas y notificaciones, y flujo completo de `/notifications/unread` y `/notifications/read-all`.

## Verificación
Comando ejecutado:
```
C:\Users\ILUNA\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe vendor/bin/phpunit --no-coverage tests/dashboard/DashboardTest.php
```
Salida:
```
PHPUnit 10.5.67 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.37
Configuration: C:\Repositorios\ARM\any-bot\phpunit.dist.xml

..                                                                  2 / 2 (100%)

Time: 00:00.341, Memory: 16.00 MB

OK (2 tests, 32 assertions)
```
