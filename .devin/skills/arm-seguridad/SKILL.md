# 🛡️ arm-seguridad — Checklist de Seguridad y Hardening Cloudflare (ARM)

Skill de auditoría y defensa en profundidad para ARM (CodeIgniter 4 + MariaDB + Node Scraper/WhatsApp + Cloudflare Edge).

## 1. Capa Edge / Cloudflare (cuando se expone a Internet)

- **Origin oculto (Cloudflare Tunnel / Authenticated Origin Pulls):** nunca exponer Apache/PHP (`8080`), MariaDB (`3306`) ni Node (`3101`, `3102`) directamente por IP pública. Solo `127.0.0.1` detrás de `cloudflared` o firewall restringido a IPs de Cloudflare.
- **SSL/TLS:** modo **Full (Strict)** + `Always Use HTTPS` + HSTS (`max-age=31536000; includeSubDomains`).
- **WAF & Rate Limiting:**
  - Regla de rate limit estricta en `POST /login` (ej. máx 5 intentos / minuto por IP) y `POST /chat/send`.
  - Activar **Cloudflare Managed Ruleset** + **OWASP Core Ruleset** (bloqueo SQLi, XSS, LFI, RCE).
  - **Bot Fight Mode** en `/login` y formularios públicos.
- **Zero Trust (Cloudflare Access):** proteger `/superadmin/*` con política de identidad adicional (email/OTP corporativo) antes de llegar a PHP.
- **Headers de confianza:** configurar `Config\App::$proxyIPs` en CI4 para leer `CF-Connecting-IP` solo desde rangos de Cloudflare (evitar spoofing de IP en logs/rate-limit).

## 2. Aplicación PHP / CodeIgniter 4

- **Aislamiento Multi-Tenant:** toda consulta en tablas tenant usa `TenantContext::requireId()` / `forTenant()`. Prohibido leer `tenant_id` desde POST/GET/JSON del cliente.
- **XSS y CSP:** toda variable en vistas usa `esc($var)` (contexto `html`, `attr`, `js`, `url`). Datos a JS vía `json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)`. Activar `ContentSecurityPolicy` + `SecureHeaders` en `Filters.php`.
- **CSRF y Sesiones:** `csrf` activo globalmente en POST/PUT/DELETE; cookies `HttpOnly`, `SameSite=Lax`, `Secure=true` en producción; `session()->regenerate(true)` al autenticar.
- **SQLi:** Query Builder o binds `?` únicamente. Cero interpolación de strings en SQL.
- **Uploads:** validar `isValid()`, MIME real (`getMimeType()`), extensión whitelist, tamaño máximo 5 MB y `getRandomName()` fuera de `public/`.

## 3. Microservicios Node (`services/scraper` y `services/whatsapp`)

- **Bind exclusivo `127.0.0.1`:** nunca `0.0.0.0`.
- **Autenticación interna:** `X-Internal-Token` validado con `crypto.timingSafeEqual`; rotar `ARM_INTERNAL_TOKEN` por entorno.
- **Anti-SSRF en Scraper (`directoryScraper.js`):** antes de hacer `fetch()` o `page.goto()` a URLs configuradas por un tenant en `directories`, validar esquema `https://` o `http://` y **bloquear IPs privadas/loopback/metadata** (`127.0.0.0/8`, `10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`, `169.254.169.254`, `::1`).
- **Límites de payload:** `express.json({ limit: '2mb' })` (ajustado según necesidad de media base64 en WhatsApp).
- **Credenciales Baileys:** `.wa_auth/` fuera de git (`.gitignore`) y con permisos restringidos al usuario del servicio.
