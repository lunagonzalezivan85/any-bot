# TSK-13 — Buscador y Bandeja de Hallazgos

- **Wave:** 1
- **Estado:** done
- **Agente:** ia-busqueda
- **Fecha:** 2026-12-03

## Ownership
- `app/Controllers/Search.php`
- `app/Controllers/Findings.php`
- `app/Libraries/ScraperClient.php`
- `app/Views/search/**`
- `app/Views/findings/**`
- `app/Config/Routes/Search.php`
- `tests/busqueda/SearchFindingsTest.php`
- `docs/tareas/TSK-13.md`

## Resumen de implementación
- `app/Libraries/ScraperClient.php`: Cliente HTTP (`POST /scrape`, `GET /scrape/{id}/status`) con `X-Internal-Token` (`ARM_INTERNAL_TOKEN` de `.env`) y timeouts cortos para tolerar servicio Node offline sin romper la app.
- `app/Controllers/Search.php`: Formulario de búsqueda (rubro, zona, fuentes `google_maps` y `directorios` activos del tenant), historial con estados `pending|running|done|error`, conteo de hallazgos, cuota mensual del plan (`plan:busquedas`), y dispatch resiliente que deja la búsqueda en `pending` con aviso claro si el scraper no responde.
- `app/Controllers/Findings.php`: Bandeja de hallazgos filtrable por fuente, búsqueda y estado convertido/pendiente; detalle (`GET /findings/{id}`, vista completa y respuesta AJAX para offcanvas); conversión individual y por lote (`POST /findings/convert` y `POST /findings/{id}/convert`) con normalización y dedupe por teléfono dentro del tenant (enlaza al prospecto existente sin duplicar y marca `convertido = 1`).
- `app/Config/Routes/Search.php`: Rutas `/search` y `/findings` protegidas con filtros `['auth', 'tenant']` y `plan:busquedas` en `POST /search`.
- `app/Views/search/index.php`, `app/Views/findings/index.php`, `app/Views/findings/show.php`: Vistas basadas en el layout Silva (`layouts/main`), tokens Bootstrap/One UI y `esc()`.
- `tests/busqueda/SearchFindingsTest.php`: Pruebas de creación de búsqueda con scraper offline, bloqueo por límite mensual `plan:busquedas`, listado y aislamiento multi-tenant en hallazgos, y conversión por lote con dedupe por teléfono.

## Verificación
Comando ejecutado:
```
C:\Users\ILUNA\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe vendor/bin/phpunit --no-coverage tests/busqueda/SearchFindingsTest.php
```
Salida:
```
PHPUnit 10.5.67 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.37
Configuration: C:\Repositorios\ARM\any-bot\phpunit.dist.xml

....                                                                4 / 4 (100%)

Time: 00:00.817, Memory: 16.00 MB

OK (4 tests, 33 assertions)
```
