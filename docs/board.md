# 📋 Board de Tareas — ARM

> Protocolo: leer → elegir `pending` sin dependencias rotas → `claimed` + commit → trabajar → `done` con evidencia. Reglas en `docs/PLAN_MULTIAGENTE.md` y skills `arm-*`.

## WAVE 0 — Fundaciones (serial) `🟢 completada`

| TSK | Agente | Estado | Depende de | Verificación |
|---|---|---|---|---|
| TSK-W0-1 scaffolding-ci4 | fundaciones | done | — | `php spark serve` → 200 |
| TSK-W0-2 migraciones+models+seed | fundaciones | done | W0-1 | `php spark migrate` ok |
| TSK-W0-3 auth+filters+tenant | fundaciones | done | W0-2 | login + aislamiento |
| TSK-W0-4 layout-silva+assets | fundaciones | done | W0-1 | demo claro/oscuro |

## WAVE 1 — Módulos paralelos `🟢 completada`

| TSK | Agente | Estado | Depende de |
|---|---|---|---|
| TSK-11 superadmin-panel | ia-superadmin | done | W0 |
| TSK-12 tenant-config | ia-config | done | W0 |
| TSK-13 busqueda+hallazgos | ia-busqueda | done | W0 |
| TSK-14 prospectos+csv | ia-prospectos | done | W0 |
| TSK-15 servicio-scraper | ia-scraper | done | contrato API_INTERNA §1 |
| TSK-16 servicio-whatsapp | ia-whatsapp | done | contrato API_INTERNA §2 |

## WAVE 2 — Integración `🟢 completada`

| TSK | Agente | Estado | Depende de |
|---|---|---|---|
| TSK-21 chat-wa | ia-chat | done | TSK-16, TSK-14 |
| TSK-22 dashboard+notif | ia-dashboard | done | TSK-14, TSK-13 |
| TSK-23 qa-destructivo | ia-qa | done | W1 completa |

## WAVE 3 — Cierre `🟢 completada`

| TSK | Agente | Estado |
|---|---|---|
| TSK-31 integracion-final | orquestador | done |

## WAVE 4 — ARM Agéntico: Ventas y Soporte (Fase 2) `🟢 completada`

> Especificación en `docs/FASE2_ARM_AGENTICO.md` y contrato en `docs/contratos/API_AGENTES.md`.

| TSK | Agente | Estado | Depende de |
|---|---|---|---|
| TSK-41 migraciones+models-fase2 | claude-fase2 | done | W3 |
| TSK-42 estudio-agentes+catalogo | claude-fase2 | done | TSK-41 |
| TSK-43 motor-agentes-node | claude-fase2 | done | TSK-41, API_AGENTES |
| TSK-44 cotizaciones+tickets+handoff | claude-fase2 | done | TSK-41, TSK-43 |
| TSK-45 qa-fase2-agentico | claude-fase2 | done | TSK-42, TSK-43, TSK-44 |

## WAVE SEC — Análisis de seguridad (paralela) `🟢 completada`

> Plan en `docs/PLAN_SEGURIDAD_PARALELO.md`, checklist en `.devin/skills/arm-seguridad/SKILL.md`, hallazgos en `docs/SECURITY_AUDIT.md`.

| TSK | Agente | Estado | Alcance |
|---|---|---|---|
| SEC-1 auth+sesiones+cabeceras | claude-fase2 | done | login, sesión, CSRF, cookies, `secureheaders`, `proxyIPs` |
| SEC-2 tenant+idor | claude-fase2 | done | `TenantContext`, IDOR, mass-assignment, SQLi, uploads |
| SEC-3 xss+vistas | claude-fase2 | done | `esc()` en vistas, JS inline, CSP |
| SEC-4 node | claude-fase2 | done | SSRF scraper, límites de payload, `timingSafeEqual`, `.wa_auth` |
| SEC-5 cloudflare | claude-fase2 | done | Tunnel, WAF, rate limiting, Access, TLS, secretos |
