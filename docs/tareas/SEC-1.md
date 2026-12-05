# SEC-1 — Auth, sesiones, cookies, CSRF y cabeceras

**Agente:** claude-fase2   **Wave:** SEC (plan `docs/PLAN_SEGURIDAD_PARALELO.md`)   **Estado:** done

## Resultado esperado (qué debe ser verdad al terminar)
1. **Fuerza bruta en `/login`:** tras 5 intentos fallidos por IP en 15 min se rechaza el login sin evaluar la contraseña; un login correcto limpia el contador.
2. **Sesiones:** `regenerate(true)` al autenticar (borra la sesión anterior, anti-fixation); un usuario desactivado o con rol cambiado pierde la sesión en su siguiente petición.
3. **Logout solo por POST con CSRF** (sin `GET /logout`).
4. **Cookies:** `HttpOnly` + `SameSite=Lax`, `Secure` en producción.
5. **Cabeceras:** filtro `secureheaders` global (X-Frame-Options, nosniff, Referrer-Policy…).
6. **IP real detrás de Cloudflare:** `proxyIPs` solo confía `CF-Connecting-IP` desde loopback (`cloudflared`) y rangos de Cloudflare.
7. Hallazgos y decisiones en `docs/SECURITY_AUDIT.md` (sección SEC-1).

## OWNERSHIP (paths que PUEDO crear/editar — nada fuera de esto)
- `app/Config/Cookie.php`, `app/Config/Security.php`, `app/Config/App.php` (`proxyIPs`), `app/Config/Filters.php` (`globals`)
- `app/Filters/AuthFilter.php`, `app/Libraries/LoginThrottle.php`
- `app/Controllers/AuthController.php`, `app/Config/Routes/Auth.php`, `app/Views/layouts/partials/topbar.php` (solo el logout)
- `tests/qa/SecurityAuthTest.php`
- `docs/SECURITY_AUDIT.md` (sección SEC-1), `docs/tareas/SEC-1.md`, `docs/board.md` (wave SEC)

## Consumo (solo LEO)
- `.devin/skills/arm-seguridad/SKILL.md`, `docs/PLAN_SEGURIDAD_PARALELO.md`, `app/Models/UserModel.php`

## Verificación (comando + resultado esperado)
- `php vendor/bin/phpunit --no-coverage tests/qa/SecurityAuthTest.php` → verde
- `php vendor/bin/phpunit --no-coverage` → suite completa verde

## Checklist de seguridad aplicado
- [x] Login: límite de intentos fallidos, mismo mensaje y tiempo para usuario inexistente
- [x] Sesión: regeneración con destrucción y revalidación del usuario por petición
- [x] CSRF en todos los POST, logout incluido
- [x] Cookies y cabeceras endurecidas

## Journal
- 2026-12-05 — `claimed` por `claude-fase2`. Rama `sec-1` encadenada sobre `fix/qa-fase2-hallazgos` (PR #2…#7 sin fusionar). Wave SEC registrada en el board (SEC-2…SEC-5 `pending`).
- 2026-12-05 — Fuera del OWNERSHIP, por necesidad: `tests/agents/AgentsStudioTest.php` y `tests/config/ConfigTest.php` usaban una sesión con `user_id = 9999` (inexistente). Con la revalidación de `AuthFilter` eso ya no autentica; ahora usan el `agente@alfa.local` real del seed. CSP y `forceGlobalSecureRequests` quedan documentados en `docs/SECURITY_AUDIT.md` (S1-9 → SEC-3, S1-10 aceptado).
- 2026-12-05 — `done`. Evidencia (detalle en `docs/SECURITY_AUDIT.md` § SEC-1):
  - `php vendor/bin/phpunit --no-coverage tests/qa/SecurityAuthTest.php` → `OK (7 tests, 31 assertions)`: bloqueo tras 5 fallos y reinicio con login correcto, mismo mensaje para email inexistente, sesión revocada al desactivar el usuario o alterar rol/tenant, `GET /logout` inexistente, `POST /logout` sin CSRF rechazado, cabeceras y flags de cookie, `CF-Connecting-IP` solo desde proxies de confianza.
  - `php vendor/bin/phpunit --no-coverage` → `OK (67 tests, 734 assertions)`.
  - Navegador (`:8081`): `X-Frame-Options: SAMEORIGIN`, `nosniff`, `Referrer-Policy: same-origin` en `/dashboard`; "Cerrar sesión" (POST) → `/login`; `/dashboard` vuelve a pedir login; re-login correcto.
