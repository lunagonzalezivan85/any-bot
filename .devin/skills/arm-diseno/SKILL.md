# 🎨 arm-diseno — Sistema de diseño ARM (OBLIGATORIA antes de crear/modificar vistas)

Base visual: **Silva (ZoyoThemes)** sobre Bootstrap 5.3, con principios **Samsung One UI** (limpio, respirable, una acción principal por pantalla).

## Design tokens reales (de `template/.../assets/css/app.min.css`)

| Token | Valor |
|---|---|
| Fuente UI | `"Public Sans", sans-serif` |
| Primario | `#287F71` (verde-teal) — `--bs-primary` |
| Acentos | azul `#2786f1`, rojo `#ec344c`, naranja `#c26316`, amarillo `#f59440`, cian `#73bbe2` |
| Grises | `--bs-gray-100…900` (texto secundario: `gray-600`, bordes: `gray-200`) |
| Iconos | Feather (`fe-*`) + Material Design Icons (`mdi-*`) — ya en `icons.min.css` |

**Regla:** usar SIEMPRE variables `var(--bs-*)` y clases Bootstrap — nunca hex hardcodeado ni estilos inline (salvo excepción justificada). Así el tema oscuro funciona gratis.

## Temas claro/oscuro

- Se controla con atributos en `<body>`: `data-bs-theme="light|dark"`, `data-menu-color`, `data-sidebar`.
- El toggle persiste en `localStorage` y se aplica ANTES del primer render (script en `<head>` del layout para evitar flash).
- Nunca un color fijo que rompa el modo oscuro — si un componente necesita color custom, definirlo por `[data-bs-theme=dark]` en un solo CSS del módulo.

## Principios One UI aplicados

1. **Jerarquía única**: cada pantalla tiene UN título grande (h4/h5), UNA acción primaria (botón primario arriba a la derecha o bottom-right en móvil) y el resto secundario (`btn-outline-*`, links).
2. **Respiración**: `py-3/py-4` entre secciones; cards con `card-body` estándar; nunca apretar con `<br>` ni márgenes negativos.
3. **Esquinas y suavidad**: radios de Bootstrap (`rounded`, `rounded-3`); sombras suaves (`shadow-sm`), nunca `shadow-lg` salvo modals.
4. **Contenido ancho = malo**: formularios en columnas `col-lg-8 col-xl-6` centrados; solo tablas/grids usan ancho completo.
5. **Densidad adaptativa**: sidebar colapsable; en móvil la acción principal baja (patrón One UI "reachability").
6. **Estados siempre presentes**: toda lista/tabla tiene estado `cargando` (spinner/skeleton), `vacío` (ilustración + CTA) y `error` (alert + reintentar).

## Prohibido en diseño

- CSS por página en `<style>` inline o `style=""` — salvo ajuste puntual de 1-2 líneas.
- Fuentes o iconos externos nuevos (ya están Public Sans, Feather, MDI).
- Colores fuera de la paleta Bootstrap/Silva.
- Modals anidados, auto-play de animaciones, tablas sin `table-responsive`.
