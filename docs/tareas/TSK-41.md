# TSK-41 — Migraciones + Models Fase 2 (ARM Agéntico)

**Agente:** claude-fase2   **Wave:** W4   **Estado:** done

## Resultado esperado (qué debe ser verdad al terminar)
- Migración `*_Fase2AgenticSchema` crea `ai_agents`, `products`, `knowledge_docs`, `knowledge_chunks`, `quotes`, `tickets` (todas con `tenant_id` indexado + FK a `tenants`).
- Altera `prospects` (+`ai_paused`), `plans` (+`max_ai_agents`, `max_ai_respuestas_mes` para CU-I2 / R-N) y `wa_messages` (+`ai_agent_id`, para contar respuestas IA del mes sin tabla extra).
- `down()` revierte todo limpio (`migrate:rollback` deja el esquema de W0).
- Models delgados con `$allowedFields` explícito: `AiAgentModel`, `ProductModel`, `KnowledgeDocModel`, `KnowledgeChunkModel`, `QuoteModel`, `TicketModel`; se amplían `ProspectModel`, `PlanModel`, `WaMessageModel`.

## OWNERSHIP (paths que PUEDO crear/editar — nada fuera de esto)
- `app/Database/Migrations/*Fase2*`
- `app/Models/**`
- `docs/tareas/TSK-41.md`, `docs/board.md` (solo la fila TSK-41)

## Consumo (contratos/models/archivos ajenos que solo LEO)
- `docs/FASE2_ARM_AGENTICO.md` §4, `docs/contratos/API_AGENTES.md`, migración `InitialSchema`

## Verificación (comando + resultado esperado)
- `php spark migrate` → aplica `Fase2AgenticSchema`
- `php spark migrate:rollback` + `php spark migrate` → ida y vuelta sin errores
- `php vendor/bin/phpunit --no-coverage` → suite existente en verde
- Smoke de models: insert + `forTenant()` aísla por tenant en las 6 tablas nuevas

## Checklist de seguridad aplicado
- [x] Índice `tenant_id` + FK `CASCADE` en toda tabla nueva
- [x] `$allowedFields` explícito en cada Model (sin mass-assignment abierto)
- [x] Sin secretos de proveedores LLM en BD (las API keys van en `.env`)

## Journal
- 2026-12-04T16:21:06-06:00 — `claimed` por `claude-fase2`. Rama local `tsk-41`.
- 2026-12-04T16:23:11-06:00 — `done`. Migración `2026-12-04-000001_Fase2AgenticSchema` (6 tablas + `prospects.ai_paused`, `plans.max_ai_agents`/`max_ai_respuestas_mes`, `wa_messages.ai_agent_id` + índice `idx_wa_messages_ai`) y 6 Models nuevos; `ProspectModel`, `PlanModel`, `WaMessageModel` ampliados. Verificación (MariaDB 10.4 XAMPP, PHP 8.5):
  - `php spark migrate` → `Running: Fase2AgenticSchema … Migrations complete.`
  - `php spark migrate:rollback -f` → vuelve a las 15 tablas de W0 sin columnas Fase 2; `php spark migrate` de nuevo → ok.
  - BD vacía: `migrate` (InitialSchema + Fase2AgenticSchema) + `db:seed MainSeeder` → ok, 22 tablas.
  - `php vendor/bin/phpunit --no-coverage` → `OK (37 tests, 369 assertions)`.
  - Smoke de models (test ad-hoc, no commiteado): insert en las 6 tablas para 2 tenants + `forTenant()` aísla → `OK (1 test, 16 assertions)`, 0 residuos.
- Decisiones: `ai_agents.activo` nace en 0 (se prueba en sandbox antes de activar, CU-I3); productos borrador de CU-J3 = `products.activo = 0`; `knowledge_docs.fuente_url` para CU-J3; `tickets.descripcion` opcional; `quotes.descuento_pct` para validar R-L. Las API keys de OpenAI/Gemini NO van en BD (`.env`).
- Para el orquestador: `MainSeeder` (fuera de mi ownership) no fija `max_ai_agents`/`max_ai_respuestas_mes` por plan → Starter y Pro quedan con los defaults (1 / 500).
