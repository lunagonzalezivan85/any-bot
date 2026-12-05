# TSK-45 — QA Fase 2 (ARM Agéntico)

**Agente:** claude-fase2   **Wave:** W4   **Estado:** done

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
- `phpunit.dist.xml` (aislar los tests de microservicios reales — hallazgo H-1)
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
- [x] Sin modificar `app/` ni `services/*/src` (solo tests, `phpunit.dist.xml` y documentación)
- [x] Limpieza de registros de prueba en `tearDown()` / `after()` para no contaminar la BD

## Journal
- 2026-12-05 — `claimed` por `claude-fase2`. Rama `tsk-45` encadenada sobre `tsk-44` (PR #2…#5 sin fusionar).
- 2026-12-05 — `done`. Evidencia (detalle en `docs/QA_REPORT.md` § TSK-45):
  - `php vendor/bin/phpunit --no-coverage tests/qa/AgenticQaTest.php` → `OK (8 tests)`: IDOR en 14 endpoints de la Fase 2, mass-assignment, RBAC/anónimo/superadmin, CSRF, guardrails R-L (7 rechazos + límite de agentes), XSS en 9 vistas, ciclo de handoff con registros de la IA, motor caído.
  - `cd services/agents && npm test` → `21/21` (incluye 5 de integración contra MySQL `arm_test`: ingest real, R-K en el prompt, R-L con SKUs/ids ajenos, handoff con notificación, R-N con cuota real).
  - `php vendor/bin/phpunit --no-coverage` → `OK (60 tests, 701 assertions)` con el motor IA del usuario encendido en `:3103`.
  - `services/whatsapp` 6/6, `services/scraper` 8/8.
  - **H-1 corregido:** la suite PHP hablaba con el motor real (BD `arm`) cuando estaba encendido → `phpunit.dist.xml` fuerza URLs de servicios a `127.0.0.1:9`. Verificado: `arm` sin chunks/docs/quotes/mensajes nuevos.
  - Hallazgos abiertos para el orquestador: H-2 (locale `en`, validaciones en inglés), H-3 (notificaciones `handoff` no listadas), H-4 (502 vs 422 al enviar cotización sin WhatsApp), H-5 (`start-services` sin `:3103` y contrato `API_AGENTES.md`).
  - `arm_test` limpio tras las suites (0 registros `QA45`, cuotas de planes restauradas).
