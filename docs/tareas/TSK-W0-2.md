# TSK-W0-2 — Migraciones + Models + Seeders

**Agente:** fundaciones   **Wave:** W0   **Estado:** done

## Resultado esperado
Todas las tablas del modelo de datos (`plans`, `tenants`, `users`, `directories`, `searches`, `findings`, `prospects`, `tags`, `prospect_tag`, `activities`, `wa_sessions`, `wa_messages`, `wa_templates`, `wa_daily_usage`, `notifications`) migradas en MariaDB, sus Models delgados con `$allowedFields` explícito, y `MainSeeder` ejecutado.

## OWNERSHIP
- `app/Database/Migrations/**`
- `app/Database/Seeds/**`
- `app/Models/**`
- `docs/tareas/TSK-W0-2.md`

## Consumo
- `docs/REQUERIMIENTOS.md` §4, `docs/contratos/API_INTERNA.md`

## Verificación
- `php spark migrate && php spark db:seed MainSeeder`

## Checklist de seguridad aplicado
- [x] Índice `tenant_id` en toda tabla tenant
- [x] `$allowedFields` explícito en cada Model (sin mass-assignment abierto)
- [x] Passwords con `password_hash(..., PASSWORD_DEFAULT)` en seeder

## Journal
- 2026-12-03T11:50:00-06:00 — `claimed` por `fundaciones`. Iniciando creación de migración inicial, models y `MainSeeder`.
- 2026-12-03T11:51:03-06:00 — `done`. Migración `2026-12-03-000001_InitialSchema` (15 tablas) y `MainSeeder` (2 planes, 2 tenants, 4 usuarios) ejecutados con éxito. Verificación: `php spark migrate && php spark db:seed MainSeeder` exit 0.
