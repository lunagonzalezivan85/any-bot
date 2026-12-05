# SEC-1 — Auth, sesiones, cookies, CSRF y cabeceras

**Agente:** claude-fase2   **Wave:** SEC (plan `docs/PLAN_SEGURIDAD_PARALELO.md`)   **Estado:** claimed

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
- [ ] Login: límite de intentos fallidos, mismo mensaje y tiempo para usuario inexistente
- [ ] Sesión: regeneración con destrucción y revalidación del usuario por petición
- [ ] CSRF en todos los POST, logout incluido
- [ ] Cookies y cabeceras endurecidas

## Journal
- 2026-12-05 — `claimed` por `claude-fase2`. Rama `sec-1` encadenada sobre `fix/qa-fase2-hallazgos` (PR #2…#7 sin fusionar). Wave SEC registrada en el board (SEC-2…SEC-5 `pending`).
