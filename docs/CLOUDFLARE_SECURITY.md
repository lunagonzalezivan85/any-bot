# ☁️ Cloudflare y despliegue seguro — ARM (SEC-5)

Configuración de borde para publicar ARM en Internet. Complementa `.devin/skills/arm-seguridad/SKILL.md` §1 y los hallazgos de `docs/SECURITY_AUDIT.md`.

> Estado: **listo para aplicar**. Requiere un dominio en Cloudflare y acceso al panel; nada de esto se aplica solo desde el repositorio.

## 1. Arquitectura

```
Navegador ──HTTPS──▶ Cloudflare (WAF, rate limit, Access, TLS) ──túnel saliente──▶ cloudflared ──▶ 127.0.0.1:8080 (PHP)
                                                                                                    127.0.0.1:3101/3102/3103 (Node, solo locales)
                                                                                                    127.0.0.1:3306 (MariaDB, solo local)
```

- **Sin puertos abiertos:** el firewall del servidor puede bloquear todo el tráfico entrante. `cloudflared` sale hacia Cloudflare.
- Config del túnel: [`deploy/cloudflare/config.yml`](../deploy/cloudflare/config.yml). Solo publica la app PHP; el resto cae en `http_status:404`.

## 2. Checklist del panel de Cloudflare

| Área | Ajuste | Por qué |
|---|---|---|
| **SSL/TLS** | Modo **Full (strict)**; **Always Use HTTPS** activado; **Minimum TLS 1.2** | Con el túnel el origen no necesita certificado propio; *strict* evita downgrades si algún día se usa un origen con IP. |
| **HSTS** | `max-age=31536000; includeSubDomains` (activar después de confirmar que todo funciona por HTTPS) | El navegador nunca vuelve a pedir la app por HTTP. |
| **WAF administrado** | **Cloudflare Managed Ruleset** + **OWASP Core Ruleset** (sensibilidad media, acción *Block*) | SQLi, XSS, LFI, RCE genéricos antes de llegar a PHP. |
| **Bot Fight Mode** | Activado | Frena bots en `/login` y formularios. |
| **Rate limiting** | Reglas de la §3 | Segunda capa sobre `LoginThrottle` (que cuenta por IP en el servidor). |
| **Zero Trust Access** | Aplicación de la §4 | `/superadmin` exige identidad adicional antes de llegar a PHP. |
| **Caché** | Regla *Bypass cache* para todo salvo `/assets/*` | Páginas con sesión nunca en caché compartida. |

## 3. Reglas de rate limiting (Security → WAF → Rate limiting rules)

| Nombre | Expresión | Límite | Acción |
|---|---|---|---|
| Login | `http.request.method eq "POST" and (http.request.uri.path eq "/login" or http.request.uri.path eq "/index.php/login")` | 5 peticiones / 1 min por IP | Block 10 min |
| Envío WhatsApp | `http.request.method eq "POST" and http.request.uri.path contains "/chat/send"` | 30 / 1 min por IP | Managed Challenge |
| Búsquedas (scraping) | `http.request.method eq "POST" and http.request.uri.path contains "/search"` | 10 / 1 min por IP | Managed Challenge |
| Extracción web (IA) | `http.request.method eq "POST" and http.request.uri.path contains "/knowledge/extract"` | 5 / 1 min por IP | Block 5 min |

## 4. Zero Trust Access para `/superadmin`

1. Zero Trust → Access → Applications → **Self-hosted**.
2. Dominio `app.<TU-DOMINIO>.com`, rutas `superadmin` e `index.php/superadmin` (una aplicación con dos destinos).
3. Política **Allow**: *Emails* = los del equipo de plataforma (o *Emails ending in* el dominio corporativo) + método **One-time PIN** o el IdP corporativo.
4. Duración de sesión: 8 h.

El login de ARM sigue existiendo detrás: Access es una capa adicional, no un reemplazo.

## 5. Variables de producción (`.env` del servidor, nunca en git)

```ini
CI_ENVIRONMENT = production
app.baseURL = 'https://app.<TU-DOMINIO>.com/'
# app.forceGlobalSecureRequests se deja en false: HTTPS lo fuerza Cloudflare (Always Use HTTPS + HSTS).
database.default.username = arm_app          # usuario propio con permisos solo sobre la BD arm, nunca root
database.default.password = <aleatoria>
ARM_INTERNAL_TOKEN = <openssl rand -hex 32>   # distinto por entorno; rotarlo reinicia los 4 servicios
```

Con `CI_ENVIRONMENT = production` se activan solos: cookies `Secure`, CSP con `upgrade-insecure-requests`, errores sin detalle y sin barra de depuración.

## 6. Comprobaciones después de publicar

```bash
curl -sI https://app.<TU-DOMINIO>.com/login | grep -iE "strict-transport|content-security|x-frame|set-cookie"
# Esperado: HSTS, CSP, X-Frame-Options: SAMEORIGIN y cookies con "secure; HttpOnly; SameSite=Lax"
curl -s -o /dev/null -w "%{http_code}\n" https://app.<TU-DOMINIO>.com:3102/   # Esperado: sin respuesta (puerto no publicado)
```

- Abrir `/superadmin` en una ventana privada → debe aparecer la pantalla de Cloudflare Access, no el login de ARM.
- 6 logins fallidos seguidos → el 6.º lo bloquea Cloudflare (o, si no, `LoginThrottle`).
- Los logs de CI4 deben mostrar la IP real del visitante (no `127.0.0.1`): lo garantiza `App::$proxyIPs`.

## 7. Secretos

- `.env`, `*.env`, `.wa_auth/`, `writable/` y `build/` están en `.gitignore`; las credenciales del túnel (`~/.cloudflared/*.json`) viven fuera del repositorio.
- Escaneo del historial completo de git (SEC-5): ver `docs/SECURITY_AUDIT.md` § SEC-5.
