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
| S1-7 | Baja | Cookies sin `Secure`. | **Corregido:** `Cookie::$secure` es `true` en producción; `HttpOnly` y `SameSite=Lax` ya estaban. **Ojo al desplegar:** CI4 lanza un error 500 si envía una cookie `Secure` en una petición que no ve como HTTPS; detrás de `cloudflared` funciona porque el túnel manda `X-Forwarded-Proto: https` (verificado con curl). Producción por HTTP plano no funciona, a propósito. |
| S1-8 | Baja | Email inexistente respondía más rápido que contraseña incorrecta (enumeración por tiempo). | **Corregido:** `password_verify` contra un hash de relleno; mismo mensaje en ambos casos. |
| S1-9 | Info | `ContentSecurityPolicy` desactivada. | **Corregido en SEC-3.** |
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

## SEC-3 — XSS en vistas y Content Security Policy

| # | Severidad | Hallazgo | Estado |
|---|---|---|---|
| S3-1 | **Alta** | Enlaces con URLs del scraping (`web`, `fuente_url`, redes sociales) y `payment_url` se imprimían como `href="<?= esc($url) ?>"`. `esc()` no bloquea `javascript:alert(1)`: un sitio scrapeado malicioso ejecutaba JS en la sesión del usuario al hacer clic (bandeja de hallazgos, detalle y cotización). Lo mismo en el panel lateral de hallazgos, armado con JS. | **Corregido:** helper `ui_url()` (solo `http(s)`, si no `#`) en `findings/index.php`, `findings/show.php` y `quotes/show.php`; `safeUrl()` con la misma regla en el JS del panel. |
| S3-2 | Media | Sin Content Security Policy. | **Corregido:** CSP activa fuera de development: `default-src 'self'`, `script-src 'self' 'unsafe-inline'`, `connect-src 'self'` (bloquea exfiltración por `fetch`), `object-src 'none'`, `base-uri 'self'`, `form-action 'self'`, `frame-ancestors 'self'`, fuentes e imágenes acotadas, `upgrade-insecure-requests` en producción. |
| S3-3 | Info | `'unsafe-inline'` en `script-src`. | **Aceptado (deuda):** ~70 manejadores `on*=""` y scripts inline del template. Para quitarlo: mover el JS a `public/assets/js` y usar `{csp-script-nonce}`. |
| S3-4 | Baja | `json_encode` sin `JSON_HEX_*` en el JS del topbar. | **Corregido** (los valores eran URLs internas y el token CSRF, sin explotación real). |
| S3-5 | Info | Escaneo de todas las salidas `<?= … ?>` de `app/Views`. | **Sin hallazgos** de texto sin escapar: todo pasa por `esc()`/helpers que escapan, o son números, URLs internas, literales o variables revisadas (`$prefix`, `$val()`, `$color`). `XssViewsAuditTest` falla si aparece una salida nueva sin escapar o un `href` con `esc()`. |

**Verificación:** `php vendor/bin/phpunit --no-coverage tests/qa/XssViewsAuditTest.php` → `OK (5 tests, 24 assertions)`; suite completa `OK (76 tests, 764 assertions)`. Navegador en modo `production` (servidor temporal): 0 violaciones CSP en 17 pantallas.

## SEC-4 — Microservicios Node (scraper, WhatsApp, agentes)

| # | Severidad | Hallazgo | Estado |
|---|---|---|---|
| S4-1 | **Alta** | **SSRF en el scraper de directorios.** Un `tenant_admin` crea directorios con cualquier `url_base` (`valid_url_strict` acepta `http://127.0.0.1:3102/…` o `http://169.254.169.254/…`) y el scraper la descargaba desde el servidor (con `fetch` siguiendo redirecciones, o con Puppeteer), guardando lo que encontraba como hallazgos: lectura de servicios internos, metadata de la nube y la LAN. | **Corregido:** `services/scraper/src/ssrf.js` (misma regla que el motor IA): solo `http(s)`, sin credenciales, todas las IPs resueltas deben ser públicas; `fetch` con redirecciones manuales revalidadas (máx. 3); en Puppeteer, intercepción de peticiones que aborta navegaciones y subrecursos hacia la red interna. Un directorio bloqueado se salta sin cortar la búsqueda. |
| S4-2 | Baja | Directorio de credenciales de Baileys creado con los permisos por defecto. | **Corregido:** `mkdir`/`chmod` con `0700` (solo el usuario del servicio; en Windows lo cubren las ACL del perfil). Ya estaba en `.gitignore`. |
| S4-3 | Info | Bind de red. | **Sin hallazgos:** scraper `:3101`, WhatsApp `:3102` y agentes `:3103` escuchan solo en `127.0.0.1` (host fijo en `config.js`, no configurable por `.env`). |
| S4-4 | Info | Autenticación interna. | **Sin hallazgos:** los tres comparan `X-Internal-Token` con `crypto.timingSafeEqual` y rechazan con token vacío. |
| S4-5 | Info | Límites de payload. | **Sin hallazgos:** agentes `64kb`, scraper `1mb`, WhatsApp `10mb` (media en base64 de hasta 5 MB, validada en PHP por tipo y tamaño antes de llegar). |
| S4-6 | Info | Ventana de DNS rebinding entre la resolución y la conexión (scraper y `extract-url`). | **Aceptado:** marcado `ponytail:` en el código; cerrarlo fijando la IP resuelta si los servicios se exponen más allá de loopback. |

**Verificación:** `services/scraper` → `12/12` (4 de SSRF); `services/whatsapp` → `6/6`; `services/agents` → `21/21`.

## SEC-5 — Cloudflare y secretos

| # | Severidad | Hallazgo | Estado |
|---|---|---|---|
| S5-1 | Media | No había configuración de borde: sin guía, la app se publicaría con puertos abiertos y sin WAF, rate limiting ni protección extra en `/superadmin`. | **Listo para aplicar:** `deploy/cloudflare/config.yml` (túnel saliente, solo la app PHP, 404 por defecto) y `docs/CLOUDFLARE_SECURITY.md`: TLS Full (strict), HSTS, WAF administrado + OWASP, Bot Fight, 4 reglas de rate limiting, Access para `/superadmin`, bypass de caché, variables de producción y comprobaciones. |
| S5-2 | Info | Escaneo de secretos (árbol + historial completo de git: `.env`, claves privadas, tokens de GitHub/Slack/AWS/OpenAI/Gemini, `ARM_INTERNAL_TOKEN`, credenciales de Baileys). | **Sin secretos del proyecto.** Única coincidencia: API key de Google Maps del template de terceros `template/silva/html/maps-google` (demo del proveedor, solo lectura, no servida por la app). No reutilizarla. |
| S5-3 | Info | Usuario `root` sin contraseña en la BD de desarrollo. | **Aceptado en local;** en producción usar un usuario propio con permisos solo sobre `arm` (ver guía §5). |

## Cierre de la wave SEC

Suites completas sobre la rama `sec-5` (incluye SEC-1…SEC-5):

- `php vendor/bin/phpunit --no-coverage` → `OK (76 tests, 764 assertions)` (16 tests nuevos de seguridad: `SecurityAuthTest`, `TenantIdorAuditTest`, `XssViewsAuditTest`).
- `cd services/scraper && npm test` → `12/12`; `cd services/whatsapp && npm test` → `6/6`; `cd services/agents && npm test` → `21/21`.

**Resumen:** 4 hallazgos altos corregidos (fuerza bruta en login, sesiones de usuarios desactivados, enlaces `javascript:` desde datos scrapeados, SSRF en el scraper), 7 medios/bajos corregidos y la configuración de Cloudflare lista para aplicar. Deuda aceptada y documentada: `'unsafe-inline'` en la CSP (S3-3) y ventana de DNS rebinding (S4-6).
