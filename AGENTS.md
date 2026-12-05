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
php spark db:seed MainSeeder  # datos iniciales (planes, tenants y usuarios demo)
cd services/scraper && npm run dev    # servicio scraping (127.0.0.1:3101)
cd services/whatsapp && npm run dev   # servicio whatsapp (127.0.0.1:3102)
cd services/agents && npm run dev     # motor de agentes IA (127.0.0.1:3103)
```

## Cómo levantar y probar el proyecto (Windows / local)

### 1. Prerrequisitos y base de datos
- PHP 8.3+ (con extensiones `intl`, `mbstring`, `mysqli`, `pdo_mysql`, `curl`, `openssl`, `fileinfo`, `gd`, `zip`), Composer, Node.js 18+ y MariaDB/MySQL en `127.0.0.1:3306`.
- Copia `env` a `.env` y configura `database.default.*`, `database.tests.*` (`DBDriver = MySQLi`, `DBPrefix = ''`) y `ARM_INTERNAL_TOKEN`.
- Crea la BD `arm` (`utf8mb4_unicode_ci`) y ejecuta:
  ```powershell
  php spark migrate
  php spark db:seed MainSeeder
  ```

### 2. Levantar todos los servicios
En PowerShell desde la raíz del repo:
```powershell
.\start-services.ps1   # Inicia MariaDB (3306), CI4 (8080), Scraper (3101), WhatsApp (3102) y Agentes IA (3103)
.\stop-services.ps1    # Detiene los servicios
```
Credenciales demo (`MainSeeder`):
- Superadmin: `superadmin@arm.local` / `Admin123!` (`http://localhost:8080/index.php/superadmin`)
- Tenant Admin: `admin@alfa.local` / `Admin123!` (`http://localhost:8080/index.php/dashboard`)
- Agente: `agente@alfa.local` / `Admin123!`

### 3. Pruebas automatizadas
```powershell
# Suite PHPUnit completa (Wave 0..3 + QA destructivo)
php vendor/bin/phpunit --no-coverage

# Microservicios Node
cd services/scraper; npm test
cd services/whatsapp; npm test
```

## Stack

PHP 8 + CodeIgniter 4 · MySQL (BD compartida, `tenant_id`) · Node 18+ (Baileys + Puppeteer) · Bootstrap 5 + ApexCharts (template Silva en `template/`).
