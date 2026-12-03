# ✨ arm-ux — Patrones de experiencia y feedback

Skill de UX: estados, feedback, copy en español y accesibilidad. Aplicar en toda vista.

## Los 4 estados de toda pantalla con datos

| Estado | Patrón |
|---|---|
| Cargando | Skeleton (`placeholder-glow`) o spinner centrado — nunca pantalla en blanco |
| Vacío | Icono Feather grande + mensaje en español + CTA ("No hay prospectos aún — Importa o busca negocios") |
| Error | `alert alert-danger` con botón "Reintentar" — sin stacktraces al usuario |
| Con datos | Tabla/lista con `table-responsive`, contador visible, paginación |

## Feedback de acciones

- **Guardar/convertir**: botón con spinner (`disabled` + `spinner-border spinner-border-sm`) → toast verde "Guardado" → actualizar sin reload cuando sea posible.
- **Eliminar/desvincular WA**: modal de confirmación con `btn-danger` y texto explícito ("Se eliminará X y no se podrá recuperar").
- **Límite de plan alcanzado**: `alert-warning` persistente con CTA "Ver planes" — no un error genérico.
- **Límite diario WhatsApp**: banner amarillo en el chat: "Límite diario alcanzado (N). Podrás iniciar nuevas conversaciones mañana."
- **Sesión WA caída**: banner rojo global en topbar "WhatsApp desconectado — Re-vincular" llevando a ajustes.
- **Scraping en curso**: polling con barra de progreso + "Buscando en Google Maps… (encontrados: n)" en vivo.

## Copy en español (tono)

- Frases cortas, verbos de acción: "Buscar negocios", "Convertir a prospecto", "Vincular WhatsApp".
- Confirmaciones claras, sin jerga técnica: "El número no tiene WhatsApp" (no "wa_valid=false").
- Botones primarios: imperativo ("Crear tenant"). Cancelar siempre presente.

## Accesibilidad y responsive

- `label` en todo input; `aria-label` en iconos-botón; contraste AA (los tokens Silva ya lo cumplen).
- Focus visible: no quitar outlines sin reemplazo.
- Móvil: acción principal alcanzable abajo (patrón One UI); tablas → `table-responsive` o cards apiladas.
- Navegación por teclado funcional en modals/dropdowns (Bootstrap ya lo da — no romperlo).

## Notificaciones en tiempo real

- Badge rojo con contador en campana del topbar (como Silva `index.html`) — actualización por polling/SSE cada ~5s.
- Clic en notificación → lleva a la conversación/hallazgo origen y la marca leída.
