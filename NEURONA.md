# 🧠 NEURONA — Mapa Maestro del Proyecto ARM

> **Este archivo es el índice central. Toda IA que trabaje aquí lo consulta PRIMERO.**
> Si algo cambia de estructura, ownership o reglas → se actualiza NEURONA + CHANGELOG.

---

## 1. Qué es ARM

SaaS **multi-tenant** de prospección comercial. Cada tenant: busca negocios por rubro+zona vía scraping (Google Maps, directorios configurables, links sociales) → los convierte en **prospectos** (pipeline fijo + etiquetas) → los contacta por **WhatsApp interno** (Baileys, 1-a-1, solo prospectos, límite diario). Superadmin gestiona tenants y planes.

## 2. Estado actual

| Wave | Estado | Ver |
|---|---|---|
| Documentación + skills + coordinación | ✅ Hecho | `docs/`, `.devin/skills/` |
| W0 — Fundaciones (CI4, migraciones, auth, layout) | ⏳ pending | `docs/board.md` |
| W1 — Módulos paralelos (6 agentes) | ⚪ bloqueada por W0 | `docs/board.md` |
| W2 — Chat/Dashboard/QA | ⚪ | `docs/board.md` |

## 3. Mapa del repo (quién es dueño de qué)

```
ARM/
├── NEURONA.md            ← ESTE archivo: índice maestro
├── AGENTS.md             ← reglas rápidas para agentes (punto de entrada)
├── README.md             ← descripción pública del proyecto
├── CHANGELOG.md          ← historial de cambios relevantes
├── docs/
│   ├── REQUERIMIENTOS.md     ← spec validada (módulos A–H, reglas R-A…R-J)
│   ├── PLAN_PROYECTO.md      ← plan general (Morpheus)
│   ├── PLAN_MULTIAGENTE.md   ← ⭐ waves, ownership, contratos, protocolo
│   ├── board.md              ← tablero de tareas con claims (append-only)
│   ├── contratos/API_INTERNA.md ← endpoints PHP↔Node firmados
│   └── tareas/TSK-*.md       ← journal por tarea (1 archivo por tarea)
├── app/                    ← CodeIgniter 4 (se crea en W0)
│   ├── Config/Routes/<Modulo>.php  ← rutas por módulo (CI 4.5+)
│   ├── Controllers/<Area>/   ← 1 carpeta por agente
│   ├── Models/               ← SOLO Wave-0 los crea; luego read-only
│   ├── Libraries/            ← 1 archivo por agente con prefijo de módulo
│   └── Views/<modulo>/       ← 1 carpeta por agente; layouts/ solo UI
├── services/
│   ├── scraper/            ← 100% agente ia-scraper (Puppeteer)
│   └── whatsapp/           ← 100% agente ia-whatsapp (Baileys)
├── template/silva/html/    ← referencia UI (read-only para todos)
├── tools/                  ← scripts auxiliares (mirror_template.py)
└── tests/<modulo>/         ← espejo del módulo dueño
```

## 4. Índice de consulta rápida

| Necesito… | Consultar |
|---|---|
| Saber qué tarea tomar | `docs/board.md` → `pending` de la wave activa |
| Reglas de código/capas/seguridad | skill `arm-arquitectura` |
| Auditoría de seguridad y Cloudflare | skill `arm-seguridad` + `docs/PLAN_SEGURIDAD_PARALELO.md` |
| Diseño: tokens, tema claro/oscuro, One UI | skill `arm-diseno` |
| Qué componente usar (mapa Silva) | skill `arm-componentes` |
| Estados, feedback, copy, accesibilidad | skill `arm-ux` |
| Cómo reclamar y cerrar una tarea | skill `arm-tarea` |
| Integrar una wave (solo orquestador) | skill `arm-integracion` |
| Qué construye cada módulo | `docs/REQUERIMIENTOS.md` §2 (CU-*) |
| Endpoint PHP↔Node | `docs/contratos/API_INTERNA.md` |
| Componentes UI (card, tabla, modal…) | `template/silva/html/ui-*.html` |
| Reglas de negocio fijas | `docs/REQUERIMIENTOS.md` §3 (R-A…R-J) |

## 5. Decisiones fijas (resumen — detalle en REQUERIMIENTOS §3)

- Tenancy: BD compartida, `tenant_id` en toda tabla tenant vía `TenantContext`.
- Roles: `superadmin` / `tenant_admin` / `agente` (3 fijos).
- Pipeline: `Nuevo→Contactado→Interesado→Negociación→Ganado|Perdido` + tags libres.
- WhatsApp: 1 sesión/tenant, solo a prospectos, límite diario = conversaciones nuevas.
- Scraping: resultados → bandeja de hallazgos → usuario convierte a prospecto. Dedupe por teléfono.
- Node solo escribe: `findings`, `searches.status`, `wa_*`, `notifications`. PHP el resto.

## 6. Flujo de cualquier IA

`NEURONA.md` → `AGENTS.md` → skill `arm-arquitectura` + `arm-tarea` (+ `arm-diseno`/`arm-componentes`/`arm-ux` si toca vistas) → `board.md` (claim) → trabajar en ownership → verificar → journal → `done`.

## 7. Registro de cambios estructurales

Ver `CHANGELOG.md`. Toda decisión que altere este mapa, ownership o contratos se registra ahí.
