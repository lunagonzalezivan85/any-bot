# ARM — Guía para agentes de IA

Plataforma SaaS multi-tenant de prospección (CodeIgniter 4 + MySQL) con microservicios Node (scraping + WhatsApp/Baileys).

## Antes de tocar código — OBLIGATORIO

1. Lee `docs/PLAN_MULTIAGENTE.md` — propiedad de archivos, waves, reglas.
2. Invoca las skills del proyecto (`.devin/skills/`): **`arm-arquitectura`** (capas MVC+Service, seguridad) y **`arm-tarea`** (claim/verificación/handoff).
3. Revisa `docs/board.md` para ver qué tarea tomar y qué está `claimed`.
4. Contratos entre módulos: `docs/contratos/`. Referencia UI: `template/silva/html/` (read-only).

## Reglas rápidas

- Capas estrictas: Controller (delgado) → Library → Model → View. Sin espagueti, código compacto.
- Solo escribes dentro del `OWNERSHIP` de tu TSK. Un archivo = un dueño por wave.
- `tenant_id` siempre vía `TenantContext`. `esc()` en vistas. Query Builder, nunca SQL interpolado.
- Solo el orquestador integra a `Routes.php`, `Filters.php`, migraciones y merge final.
- `done` = verificación corrida con evidencia en el journal de tu TSK.

## Comandos

```bash
php spark serve          # app PHP (XAMPP: también vía http://localhost/ARM/public)
php spark migrate        # migraciones
cd services/scraper && npm run dev    # servicio scraping
cd services/whatsapp && npm run dev   # servicio whatsapp
```

## Stack

PHP 8 + CodeIgniter 4 · MySQL (BD compartida, `tenant_id`) · Node 18+ (Baileys + Puppeteer) · Bootstrap 5 + ApexCharts (template Silva en `template/`).
