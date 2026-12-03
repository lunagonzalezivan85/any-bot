# 🔐 Plan Paralelo de Análisis de Seguridad — ARM

**Objetivo:** Auditar y endurecer todo el proyecto en **5 frentes paralelos con propiedad disjunta**, sin conflictos de edición entre agentes, cubriendo código PHP, vistas, microservicios Node y capa perimetral Cloudflare.

> **Prerrequisito recomendado:** Instalar el plugin oficial de **Cloudflare** (`antigravity-plugins-partners/plugin/cloudflare`) desde el Marketplace para validar reglas WAF/Zero Trust/Tunnel directamente si se conecta una cuenta Cloudflare.

---

## Matriz de Ejecución Paralela (Wave de Seguridad)

| Track | Agente | Alcance / Auditoría | OWNERSHIP exclusivo | Verificación |
|---|---|---|---|---|
| **SEC-1** | `ia-sec-auth` | Auth, sesiones, cookies (`HttpOnly`/`SameSite`/`Secure`), CSRF, RBAC, `SecureHeaders`, `proxyIPs` (Cloudflare `CF-Connecting-IP`), rate limiting en `/login` | `app/Config/Cookie.php`, `app/Config/Security.php`, `app/Config/ContentSecurityPolicy.php`, `app/Filters/**`, `tests/qa/SecurityAuthTest.php` | `phpunit tests/qa/SecurityAuthTest.php` |
| **SEC-2** | `ia-sec-tenant` | Auditoría IDOR, `TenantContext` obligatorio en todos los Controllers/Models, mass-assignment (`$allowedFields`), SQLi (buscar `query(` / `where(` sin bind), validación de uploads | `app/Controllers/**` (solo fixes de scope/validación coordinados) o reporte + parches por módulo, `tests/qa/TenantIdorAuditTest.php` | `phpunit tests/qa/TenantIdorAuditTest.php` |
| **SEC-3** | `ia-sec-xss` | Auditoría de todas las vistas `app/Views/**`: detectar `<?=` sin `esc()`, JS inline sin `JSON_HEX_*`, atributos sin escapar, políticas CSP | `app/Views/**`, `tests/qa/XssViewsAuditTest.php` | Escaneo estático + `phpunit tests/qa/XssViewsAuditTest.php` |
| **SEC-4** | `ia-sec-node` | Anti-SSRF en `directoryScraper.js` (bloquear IPs privadas/metadata en URLs de tenants), límites `express.json`, `timingSafeEqual`, sanitización de `media_base64` y permisos `.wa_auth` | `services/scraper/**`, `services/whatsapp/**` | `npm test` en ambos servicios (incluyendo tests SSRF y payload límite) |
| **SEC-5** | `ia-sec-cloudflare` | Configuración Cloudflare: Tunnel (`cloudflared`), WAF Managed Rules, Rate Limiting (`/login`, `/chat/send`), Zero Trust Access (`/superadmin`), TLS Full Strict, auditoría de secretos en repo | `docs/CLOUDFLARE_SECURITY.md`, `deploy/cloudflare/**` | Checklist de headers/WAF + escaneo de secretos en git |

---

## Protocolo de Ejecución

1. **Disparo en paralelo (SEC-1..SEC-5):** cada agente lee `.devin/skills/arm-seguridad/SKILL.md` y trabaja exclusivamente en su `OWNERSHIP`.
2. **Hallazgos cruzados:** si `SEC-2` o `SEC-3` detectan un problema en un archivo fuera de su ownership, lo registran en `docs/SECURITY_AUDIT.md` o lo delegan al dueño del track correspondiente.
3. **Cierre integrado:** al terminar los 5 tracks, el orquestador corre:
   - `php vendor/bin/phpunit --no-coverage` (suite completa + nuevos tests de seguridad)
   - `cd services/scraper && npm test`
   - `cd services/whatsapp && npm test`
   - Consolidación final en `docs/SECURITY_AUDIT.md`.
