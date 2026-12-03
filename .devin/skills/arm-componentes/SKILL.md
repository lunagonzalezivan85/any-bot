# 🧩 arm-componentes — Catálogo de componentes (copiar de `template/silva/html/`)

Skill de referencia: antes de construir una vista, busca aquí qué archivo de Silva tiene el patrón y **cópialo adaptado** — nunca inventes markup nuevo si ya existe en el template.

## Mapa necesidad → archivo de referencia

| Necesito | Ver en template | Notas |
|---|---|---|
| Shell de página (sidebar+topbar) | `index.html` | Estructura `#app-layout`, `data-menu-color`, dropdown usuario + notificaciones |
| Tarjetas de métricas (contadores + %) | `index.html` (Sales Overview) | `card` + `card-body` + valor grande + badge delta |
| Tabla de registros/prospectos | `index.html` (Leads Report) + `tables-datatables` | `table` + badges de estado + columna acciones |
| DataTables con búsqueda/paginación | `tables-datatables` | libs en `assets/libs/datatables*` |
| Formularios validados | `forms-elements`, `forms-validation` | `form-label`, `is-invalid`, feedback |
| Modals de confirmación/creación | `ui-modals` | Confirm destructive = `btn-danger` |
| Badges/etiquetas de estado | `ui-badges` | `bg-*-subtle text-*` para tags de prospecto |
| Filtros/toolbar sobre lista | `apps-contacts` | Buscador + dropdowns + botón primario |
| Chat (layout conversación) | `apps-contacts`/`widgets` + patrón burbuja propio | Burbujas: propio `bg-primary-subtle` derecha, ajeno `bg-light` izquierda |
| Pipeline kanban-ish | `apps-todolist` + `ui-cards` | Columnas por etapa con cards arrastrables (drag simple) |
| Auth (login/register/recover) | `auth-login`, `auth-register`, `auth-recoverpw` | Layout centrado sin sidebar |
| Errores (404/500/sin permiso) | `error-404`, `error-500` | Reutilizar para `403 tenant` y `límite de plan` |
| Gráficos embudo/barras/línea | `charts-funnel`, `charts-column`, `charts-line` | ApexCharts, ya en `assets/libs/apexcharts` |
| Empty state / coming soon | `pages-coming-soon`, `pages-faqs` | Icono grande + texto + CTA |
| Pricing (para planes) | `pages-pricing` | Cards de plan con límites |
| Timeline de actividad | `pages-timeline` | Historial del prospecto |
| Toasts/notificaciones | `extended-notifications`, `ui-alerts` | Toast top-right para "mensaje WA recibido" |
| Offcanvas (filtros móvil, detalle) | `extended-offcanvas` | Ficha rápida de hallazgo/prospecto |
| Wizard/stepper de búsqueda | `forms-pickers` + `ui-tabs` | Tabs rubro→zona→fuentes→resultados |

## Snippets base (convención del proyecto)

```php
// Badge de etapa de prospecto
<span class="badge bg-<?= $color ?>-subtle text-<?= $color ?>"><?= esc($etapa) ?></span>

// Card contador
<div class="card"><div class="card-body">
  <p class="text-muted mb-1"><?= esc($label) ?></p>
  <h3 class="mb-0"><?= esc($valor) ?></h3>
</div></div>
```

**Reglas:** copiar estructura Silva → traducir textos al español → reemplazar datos por `esc($var)` → si el patrón no existe en el template, construirlo con clases Bootstrap estándar y anotarlo en el journal del TSK.
