# 📋 Board de Tareas — ARM

> Protocolo: leer → elegir `pending` sin dependencias rotas → `claimed` + commit → trabajar → `done` con evidencia. Reglas en `docs/PLAN_MULTIAGENTE.md` y skills `arm-*`.

## WAVE 0 — Fundaciones (serial) `🟢 completada`

| TSK | Agente | Estado | Depende de | Verificación |
|---|---|---|---|---|
| TSK-W0-1 scaffolding-ci4 | fundaciones | done | — | `php spark serve` → 200 |
| TSK-W0-2 migraciones+models+seed | fundaciones | done | W0-1 | `php spark migrate` ok |
| TSK-W0-3 auth+filters+tenant | fundaciones | done | W0-2 | login + aislamiento |
| TSK-W0-4 layout-silva+assets | fundaciones | done | W0-1 | demo claro/oscuro |

## WAVE 1 — Módulos paralelos `🟢 abierta (W0 completa)`

| TSK | Agente | Estado | Depende de |
|---|---|---|---|
| TSK-11 superadmin-panel | — | pending | W0 |
| TSK-12 tenant-config | — | pending | W0 |
| TSK-13 busqueda+hallazgos | — | pending | W0 |
| TSK-14 prospectos+csv | — | pending | W0 |
| TSK-15 servicio-scraper | — | pending | contrato API_INTERNA §1 |
| TSK-16 servicio-whatsapp | — | pending | contrato API_INTERNA §2 |

## WAVE 2 — Integración `⚪ bloqueada`

| TSK | Agente | Estado | Depende de |
|---|---|---|---|
| TSK-21 chat-wa | — | pending | TSK-16, TSK-14 |
| TSK-22 dashboard+notif | — | pending | TSK-14, TSK-13 |
| TSK-23 qa-destructivo | — | pending | W1 completa |

## WAVE 3 — Cierre `⚪`

| TSK | Agente | Estado |
|---|---|---|
| TSK-31 integracion-final | orquestador | pending |
