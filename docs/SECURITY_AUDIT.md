# 🔐 Auditoría de Seguridad — ARM

Consolidado de la wave SEC (`docs/PLAN_SEGURIDAD_PARALELO.md`). Cada track agrega su sección; el orquestador cierra con la suite completa.

## SEC-1 — Auth, sesiones, cookies, CSRF y cabeceras

| # | Severidad | Hallazgo | Estado |
|---|---|---|---|
| S1-1 | **Alta** | `POST /login` sin límite de intentos: fuerza bruta de contraseñas ilimitada. | **Corregido:** `LoginThrottle` bloquea tras 5 fallos por IP en 15 min (sin evaluar la contraseña); un login correcto limpia el contador, así una IP compartida no se bloquea por uso normal. |
| S1-2 | **Alta** | Un usuario desactivado (o con rol/tenant cambiado) conservaba su sesión hasta 2 h (se renueva con el uso): el admin no podía expulsar a un agente. | **Corregido:** `AuthFilter` revalida el usuario en cada petición y destruye la sesión si está inactivo, borrado o si rol/tenant no coinciden. |
| S1-3 | Media | `session()->regenerate()` sin destruir la sesión anterior: el ID previo seguía válido (session fixation). | **Corregido:** `regenerate(true)`. |
| S1-4 | Media | Sin cabeceras de seguridad: la app se podía embeber en un iframe ajeno (clickjacking) y sin `nosniff`. | **Corregido:** filtro `secureheaders` global (`X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, …). |
| S1-5 | Media | Detrás de Cloudflare todos los visitantes llegarían con la IP del proxy: logs inútiles y el límite de login compartido por todos. | **Corregido:** `App::$proxyIPs` confía `CF-Connecting-IP` solo desde loopback (`cloudflared`) y los rangos de Cloudflare; un cliente directo no puede falsear su IP. |
| S1-6 | Baja | `GET /logout` permitía cerrar la sesión de otro con un `<img src>` (logout CSRF). | **Corregido:** solo `POST /logout` con token CSRF (el topbar usa un formulario). |
| S1-7 | Baja | Cookies sin `Secure`. | **Corregido:** `Cookie::$secure` es `true` en producción; `HttpOnly` y `SameSite=Lax` ya estaban. |
| S1-8 | Baja | Email inexistente respondía más rápido que contraseña incorrecta (enumeración por tiempo). | **Corregido:** `password_verify` contra un hash de relleno; mismo mensaje en ambos casos. |
| S1-9 | Info | `ContentSecurityPolicy` desactivada. | **Pendiente → SEC-3:** el template Silva y las vistas usan JS inline; activar CSP requiere moverlo a archivos o usar nonces. |
| S1-10 | Info | `forceGlobalSecureRequests = false`. | **Aceptado:** en producción HTTPS lo fuerza Cloudflare (*Always Use HTTPS* + HSTS, SEC-5). Activarlo en el origen detrás de un túnel HTTP causaría bucles de redirección. |

Ya correcto sin cambios: CSRF global en POST (salvo `internal/*`, protegido con `X-Internal-Token`), token regenerado por petición, cookies `HttpOnly` + `SameSite=Lax`, mismo mensaje para usuario inexistente o inactivo, tenant suspendido expulsado por `TenantFilter`.

**Verificación:** `php vendor/bin/phpunit --no-coverage tests/qa/SecurityAuthTest.php` → `OK (7 tests, 31 assertions)`; suite completa `OK (67 tests, 734 assertions)`. En navegador: cabeceras presentes en `/dashboard`, logout por el formulario del topbar → `/login` y `/dashboard` vuelve a pedir login.

## SEC-2 — Aislamiento multi-tenant (IDOR, mass assignment, SQLi, uploads)

| # | Severidad | Hallazgo | Estado |
|---|---|---|---|
| S2-1 | Media | `BaseTenantModel::forTenant()` sin argumento y sin tenant en contexto **no filtraba**: devolvía filas de todos los tenants (fallo abierto). Hoy no hay llamadas así, pero un controlador nuevo fuera de `TenantFilter` filtraría todo. | **Corregido:** usa `TenantContext::requireId()` y lanza excepción. |
| S2-2 | Media | Export CSV de prospectos sin neutralizar fórmulas: un nombre scrapeado `=HYPERLINK(...)` se ejecuta al abrir el archivo en Excel (CSV injection). | **Corregido:** `CsvHandler::csvSafe()` antepone `'` a celdas que empiezan con `=`, `@`, tab, CR o `+`/`-` seguidos de texto; teléfonos y números quedan intactos. |
| S2-3 | Info | IDOR en las 38 rutas con id numérico (Fase 1, Fase 2 y superadmin). | **Sin hallazgos.** Barrido automático en `TenantIdorAuditTest`: Alfa contra registros de Beta → ningún GET 200, ningún POST `ok:true`, filas, actividades y prospectos sin cambios. Una ruta nueva con `(:num)` sin mapear hace fallar el test. |
| S2-4 | Info | SQL crudo. | **Sin hallazgos:** única consulta manual (`Chat.php`, último mensaje por prospecto) usa binds `?`; el resto es Query Builder. |
| S2-5 | Info | `tenant_id` o campos sensibles desde el cliente. | **Sin hallazgos:** ningún `getPost('tenant_id')` ni `getPost()` completo pasado a un modelo; los controladores arman los arrays campo a campo. |
| S2-6 | Info | Uploads (CSV prospectos/catálogo, PDF/TXT conocimiento, media de chat). | **Sin hallazgos:** `isValid()`, máx. 5 MB, extensión en lista blanca + MIME real; los que se guardan usan `getRandomName()` bajo `writable/` (fuera de `public/`); el CSV de prospectos se borra tras importar. |

**Verificación:** `php vendor/bin/phpunit --no-coverage tests/qa/TenantIdorAuditTest.php` → `OK (4 tests, 6 assertions)`; suite completa `OK (71 tests, 740 assertions)`.
