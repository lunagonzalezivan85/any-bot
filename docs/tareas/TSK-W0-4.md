# TSK-W0-4 — Layout Silva + assets + helper UI + página demo

**Agente:** fundaciones   **Wave:** W0   **Estado:** done

## Resultado esperado
- Assets de Silva copiados a `public/assets/`
- Layout `app/Views/layouts/main.php` + parciales (`topbar.php`, `sidebar.php`) con soporte claro/oscuro (`data-bs-theme` en `localStorage` antes del primer render)
- Helper `app/Helpers/ui_helper.php` (`ui_badge`, `ui_date`, `ui_stage_color`)
- Controlador y vista `/demo` protegidos por `auth,tenant` renderizando tarjetas y tabla de ejemplo

## OWNERSHIP
- `public/assets/**`
- `app/Views/layouts/**`, `app/Views/demo/**`, `app/Controllers/DemoController.php`
- `app/Helpers/ui_helper.php`, `app/Config/Routes/Demo.php`
- `docs/tareas/TSK-W0-4.md`

## Consumo
- `template/silva/html/index.html` (read-only), skills `arm-diseno` y `arm-componentes`

## Verificación
- `php spark serve` → `/login` y `/demo` (autenticado) responden HTTP 200 con assets CSS/JS cargando sin 404

## Checklist de seguridad aplicado
- [x] Toda salida en vistas y helper con `esc()`
- [x] Ruta `/demo` protegida por `['filter' => ['auth', 'tenant']]`

## Journal
- 2026-12-03T11:52:35-06:00 — `claimed` por `fundaciones`. Copiando assets de Silva y construyendo layout + helper UI + demo.
- 2026-12-03T11:53:49-06:00 — `done`. Assets Silva en `public/assets/`, layout `main.php` con toggle claro/oscuro, `ui_helper.php` y `/demo` verificados: `/login` (200), `/assets/css/app.min.css` (200), `/assets/js/app.js` (200), login + redirect a `/index.php/demo` (200, `HAS_DEMO=True`).
