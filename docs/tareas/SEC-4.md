# SEC-4 — Microservicios Node (scraper, WhatsApp, agentes)

**Agente:** claude-fase2   **Wave:** SEC (plan `docs/PLAN_SEGURIDAD_PARALELO.md`)   **Estado:** done

## Resultado esperado (qué debe ser verdad al terminar)
1. El scraper no puede usarse para llegar a la red interna (SSRF) con las URLs de directorios que define cada tenant: ni por `fetch`, ni por redirección, ni por Puppeteer.
2. Los tres servicios escuchan solo en `127.0.0.1`, exigen `X-Internal-Token` comparado en tiempo constante y limitan el tamaño del JSON.
3. Credenciales de Baileys (`.wa_auth/`) fuera de git y con permisos solo del usuario del servicio.

## OWNERSHIP
- `services/scraper/src/ssrf.js`, `services/scraper/src/scrapers/directoryScraper.js`, `services/scraper/test/ssrf.test.js`
- `services/whatsapp/src/whatsapp/sessionManager.js` (permisos de `.wa_auth`)
- `docs/SECURITY_AUDIT.md` (sección SEC-4), `docs/tareas/SEC-4.md`, `docs/board.md` (fila SEC-4)

## Verificación
- `cd services/scraper && npm test` → verde (incluye `ssrf.test.js`)
- `cd services/whatsapp && npm test` y `cd services/agents && npm test` → verdes

## Checklist de seguridad aplicado
- [x] Bind `127.0.0.1` en los tres servicios
- [x] `timingSafeEqual` en los tres middlewares de token
- [x] Anti-SSRF en el scraper de directorios (y ya existente en `extract-url` del motor IA)
- [x] Límites de `express.json`
- [x] `.wa_auth/` en `.gitignore` y con modo `0700`

## Journal
- 2026-12-05 — `claimed` por `claude-fase2`. Rama `sec-4` encadenada sobre `sec-3`.
- 2026-12-05 — Validado que el test detecta el fallo: con el `directoryScraper.js` anterior, `scrapeDirectories no toca URLs internas…` falla (el scraper pide `169.254.169.254` y `interno.test`).
- 2026-12-05 — `done`. Evidencia:
  - `cd services/scraper && npm test` → `12/12` (4 nuevos de SSRF: IPs internas, esquemas y credenciales, DNS que resuelve a red privada, redirección a `127.0.0.1`).
  - `cd services/whatsapp && npm test` → `6/6`; `cd services/agents && npm test` → `21/21`.
