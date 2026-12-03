# Changelog — ARM

Formato: [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) · fechas ISO.
Registrar aquí: cambios estructurales, decisiones de arquitectura, waves completadas, cambios de contratos.

## [Unreleased]

### Added — 2026-12-03
- Documentación de requerimientos validada: `docs/REQUERIMIENTOS.md` (8 módulos, reglas R-A…R-J).
- Plan de proyecto: `docs/PLAN_PROYECTO.md` (17 tareas, 5 fases).
- Plan de trabajo multi-agente: `docs/PLAN_MULTIAGENTE.md` (propiedad disjunta de archivos, waves W0–W3, contratos, checklist de seguridad).
- Tablero de coordinación: `docs/board.md` (claims optimistas por tarea).
- Contrato API interna PHP↔Node: `docs/contratos/API_INTERNA.md` (scraper :3101, whatsapp :3102, token `X-Internal-Token`).
- Skills del proyecto en `.devin/skills/`: `arm-arquitectura`, `arm-tarea`, `arm-integracion`, `arm-diseno` (tokens Silva + One UI + tema), `arm-componentes` (mapa necesidad→archivo del template), `arm-ux` (estados, feedback, copy, accesibilidad).
- `NEURONA.md` — índice maestro para IAs. `AGENTS.md` — reglas rápidas. `README.md`.
- Template de referencia **Silva** espejada en `template/` (82 páginas + assets, 29MB, read-only).
- `tools/mirror_template.py` — script de mirroring usado.

### Added — 2026-12-03 (Waves 0–3 + Plan Fase 2)
- Completadas Waves 0–3 (scaffolding CI4, 15 tablas/modelos, auth/filtros/multi-tenant, layout Silva, Superadmin, Config, Buscador/Hallazgos, Prospectos/CSV, servicios Node Scraper y WhatsApp, Chat 1-a-1, Dashboard, QA destructivo).
- Documentada **Fase 2 (ARM Agéntico: Ventas y Atención al Cliente)** en `docs/FASE2_ARM_AGENTICO.md`, contrato `docs/contratos/API_AGENTES.md` y **Wave 4** (`TSK-41`..`TSK-45`) en `docs/board.md`.
