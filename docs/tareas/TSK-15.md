# TSK-15 — Microservicio Scraper Node
**Agente:** ia-scraper   **Wave:** W1   **Estado:** done

## Resultado esperado
Microservicio HTTP en `services/scraper/` escuchando solo en `127.0.0.1:3101` con autenticación `X-Internal-Token`:
- `POST /scrape`: valida `{ search_id, rubro, zona, fuentes, max_results }`, encola el trabajo asíncrono y responde `{ ok: true, data: { queued: true } }`.
- `GET /scrape/:search_id/status`: consulta `searches` + `COUNT(*) FROM findings WHERE search_id = ?` y responde `{ ok: true, data: { status, encontrados } }`.
- Worker/procesador: actualiza `searches.estado = 'running'`, ejecuta scrapers modulares (`mapsScraper.js`, `directoryScraper.js` con heurística genérica + extracción de links sociales), normaliza teléfono, deduplica por `(tenant_id, telefono)` antes de hacer INSERT en `findings`, y actualiza `searches.estado = 'done'` (o `'error'` con `error_msg`).
- Tests automatizados con `node --test` (`npm test`) cubriendo: rechazo 401 sin token, `POST /scrape` con token válido, `GET /scrape/:id/status`, y dedupe por teléfono normalizado.

## OWNERSHIP (paths que PUEDO crear/editar — nada fuera de esto)
- `services/scraper/**`
- `docs/tareas/TSK-15.md`

## Consumo (solo lectura)
- `docs/contratos/API_INTERNA.md` (§1)
- `docs/REQUERIMIENTOS.md` (CU-C2, CU-C3, R-B, R-F, R-G)
- `app/Database/Migrations/2026-12-03-000001_InitialSchema.php`
- `.env`

## Verificación
`cd services/scraper && npm install && npm test`

## Checklist de seguridad aplicado
- [x] Servidor escucha exclusivamente en `127.0.0.1:3101`
- [x] Middleware verifica `X-Internal-Token` contra `ARM_INTERNAL_TOKEN` (de `../../.env`) → 401 si falta o no coincide
- [x] Queries MySQL parametrizadas (`?` placeholders vía `mysql2/promise`), sin SQL interpolado
- [x] Dedupe por `(tenant_id, telefono)` normalizado dentro del mismo tenant antes de INSERT en `findings`
- [x] Sin credenciales hardcodeadas ni `eval`

## Salida de verificación
```text
$env:PUPPETEER_SKIP_DOWNLOAD="true"; Set-Location services/scraper; npm install; npm test

added 192 packages, and audited 193 packages in 20s

> arm-scraper-service@1.0.0 test
> node --test test/*.test.js

▶ ARM Scraper HTTP API
  ✔ rejects requests without X-Internal-Token with 401 (24.9204ms)
  ✔ accepts POST /scrape with valid token and enqueues job (4.232ms)
  ✔ returns 400 on invalid POST /scrape payload (1.7045ms)
  ✔ returns status and encontrados on GET /scrape/:search_id/status (2.7919ms)
✔ ARM Scraper HTTP API (57.3481ms)
▶ Phone normalization, dedupe, and worker
  ✔ normalizes phone numbers consistently to E.164-like format (0.4131ms)
  ✔ deduplicates findings by normalized (tenant_id, telefono) before INSERT (0.5702ms)
  ✔ extracts business cards and social links via directory heuristic (1.0936ms)
  ✔ loads ARM_INTERNAL_TOKEN from repo .env by default (1.6489ms)
✔ Phone normalization, dedupe, and worker (4.0515ms)
ℹ tests 8
ℹ suites 2
ℹ pass 8
ℹ fail 0
ℹ cancelled 0
ℹ skipped 0
ℹ todo 0
ℹ duration_ms 285.9737
```

## Journal
- 2026-12-03T19:11:05Z Tarea reclamada por `ia-scraper`. Leídos `API_INTERNA.md`, `arm-arquitectura/SKILL.md`, `REQUERIMIENTOS.md` y esquema `InitialSchema.php`. Diseñando estructura modular en `services/scraper/`.
- 2026-12-03T19:13:25Z Implementados `package.json`, `src/{config,db,phone,worker,app,index}.js`, `src/scrapers/{browser,mapsScraper,directoryScraper}.js` y `test/scraper.test.js`. Verificados 8/8 tests en verde con `node --test`. Estado actualizado a `done`.
