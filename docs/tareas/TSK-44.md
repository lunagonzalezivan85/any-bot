# TSK-44 — Cotizaciones + Tickets de soporte + Pausar/Reactivar IA

**Agente:** claude-fase2   **Wave:** W4   **Estado:** done

## Resultado esperado (qué debe ser verdad al terminar)
- `/quotes` (CU-L1): listado con filtro por estado, cotización manual desde el catálogo activo (precios de `products`, descuento 0–100 %, total calculado en el servidor), detalle, envío por WhatsApp y avance de estado `borrador → enviada → aceptada → pagada` (solo hacia adelante). Al quedar `aceptada`/`pagada` el prospecto pasa a `Ganado` con actividad.
- `/tickets` (CU-L2): listado con filtros (estado, prioridad, míos), alta manual, detalle y actualización de estado/prioridad/responsable (solo usuarios del tenant).
- Ficha del prospecto: panel con sus cotizaciones y tickets.
- `/chat` (CU-K4, R-M): badge "IA pausada" en la lista y botón **Pausar / Reactivar IA** en la conversación; si un humano envía un mensaje manual y el tenant tiene agentes IA activos, la IA se pausa para ese prospecto.
- Menú lateral: Cotizaciones, Tickets y (solo admin) Agentes IA.
- Accesible a `tenant_admin` y `agente`; todo aislado por `tenant_id` vía `TenantContext`.

## OWNERSHIP (paths que PUEDO crear/editar — nada fuera de esto)
- `app/Controllers/Quotes.php`, `app/Controllers/Tickets.php`, `app/Controllers/Handoff.php`, `app/Config/Routes/Sales.php`
- `app/Libraries/QuoteService.php`, `app/Libraries/AiHandoff.php`, `app/Cells/SalesCells.php`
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
- [x] `esc()` en toda salida de vistas; CSRF en todos los formularios POST
- [x] `tenant_id` solo desde `TenantContext`; prospecto, producto, cotización, ticket y responsable verificados contra el tenant
- [x] Precios y totales de cotizaciones calculados en el servidor desde `products`
- [x] Transiciones de estado validadas (lista blanca, solo hacia adelante)

## Journal
- 2026-12-05 — `claimed` por `claude-fase2`. Rama `tsk-44` encadenada sobre `tsk-43` (PR #4 sin fusionar).
- 2026-12-05 — `done`. Evidencia:
  - **Capas:** controladores delgados `Quotes`, `Tickets`, `Handoff` (extienden `BaseConfigController`: `findOwnedRecord`, respuestas JSON/flash) → `QuoteService` (armado desde `products`, estados, envío WA) y `AiHandoff` (pausar/reactivar, R-M) → models de TSK-41. Rutas en `app/Config/Routes/Sales.php` (filtros `auth`, `tenant`; cargadas por el glob de `Routes.php`, sin tocarlo).
  - **Cotizaciones:** total = Σ(precio BD × cantidad) × (1 − desc.); se ignora cualquier precio del formulario; rechaza productos inactivos o de otro tenant, monedas mezcladas, cantidades fuera de 0–1000 y descuento > 100 %. Estados solo hacia adelante; `aceptada`/`pagada` → prospecto `Ganado` + actividad `etapa` (una sola vez). Envío por WhatsApp registra `wa_messages` saliente con `user_id`, actividad `wa_sent`, pasa `borrador → enviada` y aplica R-M. Las cotizaciones de la IA (sin moneda por ítem) toman la moneda del producto.
  - **Tickets:** alta/edición con lista blanca de prioridad/estado; responsable de otro tenant se descarta (queda sin asignar); filtros estado/prioridad/"míos"; orden abierto → alta primero.
  - **Ficha y chat sin tocar sus controladores:** `view_cell(SalesCells::prospectPanel)` en `prospects/show.php` y `view_cell(SalesCells::aiToggle)` en `chat/index.php` (el botón solo aparece si el tenant tiene agentes IA activos o la IA ya está pausada). Badge "IA pausada" en la lista de conversaciones. En `Chat::send` 1 llamada a `AiHandoff::pauseForHumanReply` (R-M: solo si el tenant tiene agentes IA activos).
  - **Menú:** Cotizaciones y Tickets para todos los roles del tenant; Agentes IA en Administración (solo admin) — cierra el hueco de navegación de TSK-42.
  - `php vendor/bin/phpunit --no-coverage tests/sales` → `OK (7 tests, 88 assertions)`: páginas y menú por rol; cotización con precios de BD + 6 rechazos + aislamiento; estados hacia adelante y Ganado; envío WA con registro, R-M y error offline 502; tickets CRUD/filtros/aislamiento + panel en la ficha; botón IA y toggle con aislamiento; R-M en `/chat/send` con y sin agentes IA.
  - `php vendor/bin/phpunit --no-coverage` → `OK (52 tests, 545 assertions)`.
  - **Smoke en navegador** (`localhost:8081`, admin Alfa, datos QA temporales ya borrados): menú con Cotizaciones/Tickets/Agentes IA; `/chat/prospect/N` con badge "IA pausada" y botón Reactivar IA → "IA reactivada para este prospecto" + badge "IA activa"/Pausar IA; cotización IA #2 (160,00 USD, "Creada por IA"); cotización manual desde el formulario 2×80 + 1×150 − 5 % = **294,50 USD**; "Enviar por WhatsApp" con el servicio apagado → "El servicio de WhatsApp no está disponible en este momento."; ficha con paneles de cotizaciones y tickets; "Nuevo" ticket abre el modal con el prospecto preseleccionado. Consola sin errores.
  - **Notas para el orquestador:** (1) ediciones mínimas en archivos de waves cerradas declaradas en OWNERSHIP (`Chat.php`, `chat/index.php`, `prospects/show.php`, `sidebar.php`); (2) el desplegable de notificaciones del topbar solo muestra el contador, así que las notificaciones `handoff` se cuentan pero no se listan — falta una lista de notificaciones (fuera de alcance); (3) el formulario de cotización lista todo el catálogo activo y los selects de prospectos se limitan a 500 (suficiente para el MVP; buscador si crece); (4) TSK-45 (QA Fase 2) ya puede arrancar.
