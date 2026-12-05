# TSK-45 — QA Fase 2 (ARM Agéntico)

**Agente:** claude-fase2   **Wave:** W4   **Estado:** claimed

## Resultado esperado (qué debe ser verdad al terminar)
Suite destructiva de la Fase 2 ejecutada y documentada, cubriendo:
1. **Aislamiento multi-tenant (IDOR)** en agentes IA, catálogo, conocimiento, cotizaciones, tickets y botón de IA; mass-assignment de `tenant_id` ignorado.
2. **RBAC y CSRF:** `agente` bloqueado en el Estudio de Agentes y permitido en cotizaciones/tickets; `superadmin` sin tenant fuera de los módulos de tenant; POST sin CSRF rechazado.
3. **Guardrails (R-L):** precios manipulados, descuentos fuera de rango, productos ajenos/inactivos; XSS escapado en vistas.
4. **Handoff humano (CU-K4, R-M):** pausa/reactivación y pausa automática al responder un humano.
5. **Motor Node contra MySQL real (R-K, R-L, R-N, CU-K4):** el contexto del LLM solo trae datos del tenant, la cotización usa precios de la BD, el handoff escribe pausa + notificación, la cuota mensual se cuenta con SQL real, la ingesta indexa chunks.
6. Resultados reales en `docs/QA_REPORT.md`.

## OWNERSHIP (paths que PUEDO crear/editar — nada fuera de esto)
- `tests/qa/AgenticQaTest.php`
- `services/agents/test/integration.test.js`
- `docs/QA_REPORT.md` (sección Fase 2)
- `docs/tareas/TSK-45.md`, `docs/board.md` (solo la fila TSK-45)

## Consumo (contratos/models/archivos ajenos que solo LEO)
- `docs/FASE2_ARM_AGENTICO.md`, `docs/contratos/API_AGENTES.md`
- `app/**` y `services/**` de TSK-41…TSK-44 (solo lectura; los hallazgos se reportan, no se corrigen aquí salvo que sean triviales y se documenten)

## Verificación (comando + resultado esperado)
- `php vendor/bin/phpunit --no-coverage tests/qa` → verde
- `php vendor/bin/phpunit --no-coverage` → suite completa verde
- `cd services/agents && npm test` → verde (incluye integración contra `arm_test`)
- `cd services/whatsapp && npm test` → verde

## Checklist de seguridad aplicado
- [ ] Sin modificar `app/` ni `services/*/src` (solo tests y documentación), salvo hallazgos documentados
- [ ] Limpieza de registros de prueba en `tearDown()` / `after()` para no contaminar la BD

## Journal
- 2026-12-05 — `claimed` por `claude-fase2`. Rama `tsk-45` encadenada sobre `tsk-44` (PR #2…#5 sin fusionar).
