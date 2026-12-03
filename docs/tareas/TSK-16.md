# TSK-16 — Microservicio WhatsApp (Baileys Node)
**Agente:** ia-whatsapp   **Wave:** W1   **Estado:** done

## Resultado esperado
Microservicio Node.js en `services/whatsapp/` escuchando exclusivamente en `127.0.0.1:3102`:
- Middleware de autenticación con header `X-Internal-Token` vs `process.env.ARM_INTERNAL_TOKEN` (cargado desde `../../.env`) → `401` si falta o no coincide.
- Endpoints según `docs/contratos/API_INTERNA.md` §2:
  - `GET /session/:tenant_id` → `{ ok: true, data: { estado: "qr"|"connected"|"disconnected", qr: "<data-url>|null" } }`
  - `POST /session/:tenant_id/logout` → desvincula sesión, limpia auth dir del tenant y actualiza `wa_sessions`.
  - `POST /send` (`{ tenant_id, to, tipo, body?, media_base64?, prospect_id }`) → verifica que `prospect_id` pertenezca al `tenant_id`, verifica sesión conectada (`no_session`), verifica límite diario (`wa_daily_usage` vs `plans.max_conv_wa_dia` SOLO si es conversación nueva hoy; responder en chat abierto no consume), envía vía Baileys (o adapter inyectable), inserta en `wa_messages`, y si el número no existe en WA marca `prospects.wa_valid = 0` (`not_on_whatsapp`).
  - `GET /chats/:tenant_id/unread` → `{ ok: true, data: { conversaciones_no_leidas } }`.
- Handler de mensajes entrantes: inserta en `wa_messages` (`direccion='in'`) + `notifications` (`tipo='wa_message'`).
- Tests automatizados (`npm test` usando `node --test`) con Baileys y DB mockeados/inyectables cubriendo: 401 sin token, límite diario (`limit_reached` en conversación nueva vs permitido en chat abierto), y registro de mensaje entrante + notificación.

## OWNERSHIP (paths que PUEDO crear/editar — nada fuera de esto)
- `services/whatsapp/**`
- `docs/tareas/TSK-16.md`

## Consumo (contratos/models/archivos ajenos que solo LEO)
- `docs/contratos/API_INTERNA.md` (§2)
- `docs/REQUERIMIENTOS.md` (CU-E1..CU-E6, R-C, R-D, R-E, R-J)
- `app/Database/Migrations/2026-12-03-000001_InitialSchema.php`
- `.env`

## Verificación
`cd services/whatsapp && npm install && npm test`

## Checklist de seguridad aplicado
- [x] Escucha exclusivamente en `127.0.0.1:3102`
- [x] Middleware `X-Internal-Token` contra `ARM_INTERNAL_TOKEN` (timing-safe o comparación estricta, 401 si falta o no coincide)
- [x] Queries parametrizadas (`?`) con `mysql2/promise` (sin SQL interpolado)
- [x] Aislamiento multi-tenant: verificación estricta de `tenant_id` en `prospects`, `wa_sessions`, `wa_messages`, `wa_daily_usage`, `notifications`
- [x] Credenciales/auth dir de Baileys aisladas por tenant y sin exposición en logs ni respuestas a otros tenants

## Journal
- 2026-12-03T19:11:03Z Tarea reclamada por `ia-whatsapp`. Leídos `API_INTERNA.md`, `arm-arquitectura/SKILL.md`, `REQUERIMIENTOS.md` e `InitialSchema.php`.
- 2026-12-03T19:13:32Z Implementado microservicio en `services/whatsapp/` (`package.json`, `src/config.js`, `src/db.js`, `src/repository.js`, `src/middleware/auth.js`, `src/whatsapp/baileysAdapter.js`, `src/whatsapp/sessionManager.js`, `src/app.js`, `src/index.js`, `tests/whatsapp.test.js`).
- 2026-12-03T19:13:32Z Verificación ejecutada (`cd services/whatsapp && npm install && npm test`):
```text
added 185 packages, and audited 186 packages in 13s
found 0 vulnerabilities

> arm-whatsapp-service@1.0.0 test
> node --test tests/*.test.js

▶ WhatsApp Microservice (TSK-16)
  ✔ rechaza con 401 si falta X-Internal-Token o no coincide (80.358ms)
  ✔ aplica límite diario solo en conversación nueva y permite responder en chat abierto (64.8279ms)
  ✔ registra mensaje entrante en wa_messages y notificación en notifications (87.72ms)
  ✔ emite QR en GET /session/:tenant_id y limpia auth dir en logout (39.7058ms)
✔ WhatsApp Microservice (TSK-16) (274.724ms)
ℹ tests 4
ℹ suites 1
ℹ pass 4
ℹ fail 0
ℹ cancelled 0
ℹ skipped 0
ℹ todo 0
ℹ duration_ms 539.8966
```
- 2026-12-03T19:13:37Z Verificación de sintaxis (`node --check`) en módulos principales exitosa (exit 0). Tarea marcada como `done`.
