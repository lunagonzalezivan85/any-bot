# ARM

Plataforma **multi-tenant** de prospección comercial: buscador de negocios con scraping web, gestión de prospectos con pipeline y WhatsApp interno 1-a-1.

## Qué hace

- **Buscador de negocios**: scraping por rubro y zona (Google Maps, directorios locales configurables, perfiles sociales). Cada hallazgo incluye fuente, teléfono, web y reseñas.
- **Bandeja de hallazgos** → el usuario convierte a prospecto. Dedupe por teléfono.
- **Prospectos**: pipeline `Nuevo→Contactado→Interesado→Negociación→Ganado|Perdido` + etiquetas personalizables. Importar/exportar CSV.
- **WhatsApp interno**: una sesión por tenant (QR, API no oficial Baileys). Chat 1-a-1 solo a prospectos, límite diario anti-spam, plantillas, media, bandeja de entrada.
- **Superadmin**: tenants, planes con límites, métricas globales.

## Stack

| Capa | Tecnología |
|---|---|
| App + admin | CodeIgniter 4 (PHP 8) sobre XAMPP |
| BD | MySQL compartida (`tenant_id` en cada tabla) |
| Scraping | Microservicio Node + Puppeteer |
| WhatsApp | Microservicio Node + Baileys |
| UI | Bootstrap 5 (base: template Silva en `template/`), claro + oscuro |

## Desarrollo multi-agente

Este repo está diseñado para que **varias IAs trabajen en paralelo sin interferirse**. Ver:

- `NEURONA.md` — índice maestro (empieza aquí)
- `docs/PLAN_MULTIAGENTE.md` — waves, ownership de archivos, protocolo
- `docs/board.md` — tablero de tareas
- `docs/REQUERIMIENTOS.md` — especificación completa
- `AGENTS.md` — reglas rápidas
- `docs/contratos/API_INTERNA.md` — contratos PHP↔Node

## Estado

📄 Fase de documentación/coordinación completada. Siguiente: **WAVE 0** — scaffolding CodeIgniter + migraciones + auth + layout.

## Aviso

La plantilla Silva (`template/`) es comercial (ZoyoThemes/ThemeForest): incluida como referencia de componentes; para producción se requiere licencia o reimplementación de los estilos.
