# SEC-5 — Cloudflare (Tunnel, WAF, rate limiting, Access, TLS) y secretos

**Agente:** claude-fase2   **Wave:** SEC (plan `docs/PLAN_SEGURIDAD_PARALELO.md`)   **Estado:** done

## Resultado esperado (qué debe ser verdad al terminar)
1. Configuración de túnel lista para usar que publica solo la app PHP (Node y MariaDB nunca expuestos).
2. Checklist aplicable del panel: TLS Full (strict), HSTS, WAF administrado + OWASP, Bot Fight, rate limiting con expresiones exactas, Access para `/superadmin`, caché.
3. Variables de producción y comprobaciones posteriores al despliegue.
4. Escaneo de secretos en el árbol y en todo el historial de git.

## OWNERSHIP
- `deploy/cloudflare/config.yml`, `docs/CLOUDFLARE_SECURITY.md`
- `docs/SECURITY_AUDIT.md` (sección SEC-5 + cierre de la wave), `docs/tareas/SEC-5.md`, `docs/board.md` (fila SEC-5 y cabecera de la wave)

## Verificación
- Checklist de cabeceras/WAF documentado; rutas de las reglas verificadas contra `php spark routes`.
- Escaneo de secretos en git (árbol + historial completo).
- Cierre de la wave: suite PHPUnit completa + `npm test` en los 3 servicios.

## Checklist de seguridad aplicado
- [x] Origen sin puertos públicos (túnel saliente, ingress con 404 por defecto)
- [x] Rate limiting en login, envío de WhatsApp, búsquedas y extracción web
- [x] Access delante de `/superadmin`
- [x] Sin secretos del proyecto en git

## Journal
- 2026-12-05 — `claimed` por `claude-fase2`. Rama `sec-5` encadenada sobre `sec-4`.
- 2026-12-05 — Sin cuenta de Cloudflare conectada: se entrega la configuración y la guía lista para aplicar; nada se aplicó en un panel real.
- 2026-12-05 — Escaneo de secretos: ningún `.env`, clave privada, credencial de Baileys ni token del proyecto en el árbol ni en el historial (139 675 líneas de `git log --all -p`). Única coincidencia: una API key de Google Maps del **template de terceros** (`template/silva/html/maps-google`, referencia de solo lectura, no servida por la app). Documentada, sin tocar el template.
- 2026-12-05 — `done`. Evidencia del cierre de la wave en `docs/SECURITY_AUDIT.md` § Cierre.
