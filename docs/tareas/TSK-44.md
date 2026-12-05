# TSK-44 — Cotizaciones + Tickets de soporte + Pausar/Reactivar IA

**Agente:** claude-fase2   **Wave:** W4   **Estado:** claimed

## Resultado esperado (qué debe ser verdad al terminar)
- `/quotes` (CU-L1): listado con filtro por estado, cotización manual desde el catálogo activo (precios de `products`, descuento 0–100 %, total calculado en el servidor), detalle, envío por WhatsApp y avance de estado `borrador → enviada → aceptada → pagada` (solo hacia adelante). Al quedar `aceptada`/`pagada` el prospecto pasa a `Ganado` con actividad.
- `/tickets` (CU-L2): listado con filtros (estado, prioridad, míos), alta manual, detalle y actualización de estado/prioridad/responsable (solo usuarios del tenant).
- Ficha del prospecto: panel con sus cotizaciones y tickets.
- `/chat` (CU-K4, R-M): badge "IA pausada" en la lista y botón **Pausar / Reactivar IA** en la conversación; si un humano envía un mensaje manual y el tenant tiene agentes IA activos, la IA se pausa para ese prospecto.
- Menú lateral: Cotizaciones, Tickets y (solo admin) Agentes IA.
- Accesible a `tenant_admin` y `agente`; todo aislado por `tenant_id` vía `TenantContext`.

## OWNERSHIP (paths que PUEDO crear/editar — nada fuera de esto)
- `app/Controllers/Quotes.php`, `app/Controllers/Tickets.php`, `app/Controllers/Handoff.php`, `app/Config/Routes/Sales.php`
- `app/Libraries/QuoteService.php`, `app/Cells/SalesCells.php`
- `app/Views/quotes/**`, `app/Views/tickets/**`
- `tests/sales/**`
- Ediciones mínimas en archivos de waves cerradas (sin dueño en W4, declaradas aquí): `app/Controllers/Chat.php` (R-M al enviar), `app/Views/chat/index.php` (badge + botón IA), `app/Views/prospects/show.php` (panel vía `view_cell`), `app/Views/layouts/partials/sidebar.php` (enlaces)
- `docs/tareas/TSK-44.md`, `docs/board.md` (solo la fila TSK-44)

## Consumo (contratos/models/archivos ajenos que solo LEO)
- Models de TSK-41 (`QuoteModel`, `TicketModel`, `ProductModel`, `ProspectModel`, `AiAgentModel`, `ActivityModel`, `UserModel`)
- `App\Libraries\WaClient::sendMessage` (API_INTERNA §2), `App\Controllers\Config\BaseConfigController`
- Notificaciones `handoff` y filas `quotes`/`tickets` creadas por `services/agents` (TSK-43)

## Verificación (comando + resultado esperado)
- `php vendor/bin/phpunit --no-coverage tests/sales` → verde
- `php vendor/bin/phpunit --no-coverage` → suite completa verde
- Smoke en navegador: `/quotes`, `/tickets`, ficha del prospecto y botón IA en `/chat`

## Checklist de seguridad aplicado
- [ ] `esc()` en toda salida de vistas; CSRF en todos los formularios POST
- [ ] `tenant_id` solo desde `TenantContext`; prospecto, producto, cotización, ticket y responsable verificados contra el tenant
- [ ] Precios y totales de cotizaciones calculados en el servidor desde `products`
- [ ] Transiciones de estado validadas (lista blanca, solo hacia adelante)

## Journal
- 2026-12-05 — `claimed` por `claude-fase2`. Rama `tsk-44` encadenada sobre `tsk-43` (PR #4 sin fusionar).
