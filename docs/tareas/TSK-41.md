# TSK-41 — Migraciones + Models Fase 2 (ARM Agéntico)

**Agente:** claude-fase2   **Wave:** W4   **Estado:** claimed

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
- [ ] Índice `tenant_id` + FK `CASCADE` en toda tabla nueva
- [ ] `$allowedFields` explícito en cada Model (sin mass-assignment abierto)
- [ ] Sin secretos de proveedores LLM en BD (las API keys van en `.env`)

## Journal
- 2026-12-04T16:21:06-06:00 — `claimed` por `claude-fase2`. Rama local `tsk-41`.
