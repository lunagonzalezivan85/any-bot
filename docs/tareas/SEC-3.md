# SEC-3 — XSS en vistas y Content Security Policy

**Agente:** claude-fase2   **Wave:** SEC (plan `docs/PLAN_SEGURIDAD_PARALELO.md`)   **Estado:** done

## Resultado esperado (qué debe ser verdad al terminar)
1. Toda salida `<?= … ?>` de `app/Views` escapa o está revisada, con un test que falla si aparece una nueva sin escapar.
2. Ninguna URL externa (scraping, CSV) puede ser un enlace `javascript:`: `ui_url()` en PHP y la misma regla en el JS de hallazgos.
3. Datos a JS con `JSON_HEX_*`.
4. CSP activa fuera de development sin romper ninguna pantalla.

## OWNERSHIP
- `app/Views/**` (solo los enlaces externos y el JS del topbar), `app/Helpers/ui_helper.php` (`ui_url`)
- `app/Config/ContentSecurityPolicy.php`, `app/Config/App.php` (`CSPEnabled`)
- `tests/qa/XssViewsAuditTest.php`
- `docs/SECURITY_AUDIT.md` (sección SEC-3), `docs/tareas/SEC-3.md`, `docs/board.md` (fila SEC-3)

## Verificación
- `php vendor/bin/phpunit --no-coverage tests/qa/XssViewsAuditTest.php` → verde
- `php vendor/bin/phpunit --no-coverage` → suite completa verde
- Navegador en modo `production`: 0 violaciones CSP en las pantallas principales

## Checklist de seguridad aplicado
- [x] `esc()` en vistas (escaneo estático de todas las salidas)
- [x] Enlaces externos solo `http(s)`
- [x] `JSON_HEX_*` en datos a JS
- [x] CSP + `SecureHeaders`

## Journal
- 2026-12-05 — `claimed` por `claude-fase2`. Rama `sec-3` encadenada sobre `sec-2`.
- 2026-12-05 — Decisión CSP: el template y las vistas tienen ~70 manejadores `on*=""` y varios `<script>` inline, así que `script-src` lleva `'unsafe-inline'`. En development la barra de depuración de CI4 inyecta un nonce y, con un nonce en la política, los navegadores ignoran `'unsafe-inline'`: por eso la CSP se activa solo fuera de development.
- 2026-12-05 — Validado que el test detecta el fallo: con la `findings/show.php` anterior (`href="<?= esc(...) ?>"`), `testExternalLinksGoThroughUiUrl` y `testScrapedJavascriptLinksRenderInert` fallan.
- 2026-12-05 — `done`. Evidencia (detalle en `docs/SECURITY_AUDIT.md` § SEC-3):
  - `php vendor/bin/phpunit --no-coverage tests/qa/XssViewsAuditTest.php` → `OK (5 tests, 24 assertions)`.
  - `php vendor/bin/phpunit --no-coverage` → `OK (76 tests, 764 assertions)`.
  - Servidor temporal en `:8090` con `CI_ENVIRONMENT=production` (sin tocar `.env`): cabecera CSP presente y 0 violaciones en dashboard, chat, prospectos, buscador, hallazgos, cotizaciones, tickets, agentes, sandbox, catálogo, conocimiento y las 5 pestañas de configuración; jQuery, Bootstrap, ApexCharts y la fuente de Google cargan.
