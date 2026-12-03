# 🤖 Plan de Trabajo Multi-Agente — ARM

**Fecha:** 2026-12-03 · **Revisión:** Rev1
**Basado en:** REQUERIMIENTOS.md Rev1 + patrones de [polywave-protocol](https://github.com/blackwell-systems/polywave-protocol), [orchestration-playbook](https://github.com/indiekitai/orchestration-playbook), [agent-os](https://github.com/buildermethods/agent-os)

---

## 1. Principios Innegociables

| # | Regla | Mecanismo |
|---|---|---|
| 1 | **Un archivo = un dueño por wave.** Nadie edita archivos fuera de su `OWNERSHIP`. Si necesita cambiar algo ajeno → lo pide al orquestador o crea un contrato. | Tabla de propiedad §4 |
| 2 | **Nada de espagueti.** Capas estrictas: `Controller → Service(Library) → Model → View`. Controladores delgados (≤ ~40 líneas/método), lógica de negocio en Services, queries en Models, cero PHP lógico en Views. | Skill `arm-arquitectura` |
| 3 | **Código compacto.** Sin comentarios obvios, sin duplicar validaciones, helpers compartidos en `app/Libraries` y `app/Helpers`. | Skill `arm-arquitectura` |
| 4 | **Seguridad en cada archivo, no al final.** Checklist de seguridad es parte del contrato de cada tarea (§6). | Skill `arm-arquitectura` §seguridad |
| 5 | **Contratos antes que código.** Toda dependencia entre módulos/agentes se define primero en `docs/contratos/`. | `docs/contratos/` |
| 6 | **Done = verificado.** Sin evidencia (comando + salida) no hay "terminado". Cada tarea declara su verificación. | Skill `arm-tarea` |
| 7 | **Serial en el mismo módulo, paralelo entre módulos.** Las waves solo juntan tareas con propiedad disjunta. | Tablero `docs/board.md` |
| 8 | **Un solo integrador.** Nadie mergea al checkout principal salvo el agente orquestador (o el humano). | Skill `arm-integracion` |

---

## 2. Mapa de Propiedad de Archivos (inmutable durante la wave)

```
ARM/
├── app/                          ← CodeIgniter 4
│   ├── Config/
│   │   ├── Routes.php            ← SOLO orquestador (incluye Routes/*.php)
│   │   ├── Filters.php           ← SOLO orquestador
│   │   └── Routes/<Modulo>.php   ← cada módulo tiene SU archivo de rutas (CI 4.5+)
│   ├── Controllers/<Area>/       ← 1 carpeta por agente
│   ├── Models/                   ← GENERADOS TODOS EN WAVE-0 → solo lectura después
│   ├── Libraries/                ← 1 archivo por agente, prefijo del módulo
│   ├── Views/<modulo>/           ← 1 carpeta por agente
│   │   └── layouts/              ← SOLO agente UI (Wave-0)
│   ├── Database/Migrations|Seeds ← SOLO Wave-0
│   └── Helpers/                  ← SOLO orquestador
├── services/
│   ├── scraper/                  ← 100% agente scraper (su propio package.json)
│   └── whatsapp/                 ← 100% agente whatsapp (su propio package.json)
├── public/assets/                ← SOLO Wave-0 (copia de Silva); luego read-only
├── template/                     ← referencia, read-only para todos
├── docs/
│   ├── board.md                  ← tablero de claims (append-only por agente)
│   ├── contratos/                ← contratos de interfaz entre módulos
│   └── tareas/TSK-*.md           ← journal por tarea (cada agente escribe SOLO el suyo)
└── tests/<modulo>/               ← espejo del módulo dueño
```

**Propiedad de escritura en BD:**
- PHP (CodeIgniter) escribe TODAS las tablas **excepto**: `findings` (INSERT), `searches.status`, `wa_messages`, `wa_sessions`, `notifications` (INSERT) → esas filas las escriben los servicios Node.
- Contrato exacto en `docs/contratos/API_INTERNA.md`.

---

## 3. Waves de Ejecución

### 🌊 WAVE 0 — Fundaciones (SERIAL, 1 agente: `fundaciones`)
Todo lo compartido nace aquí. Nadie más trabaja hasta que esta wave cierre verde.

| Tarea | Entregable | Verificación |
|---|---|---|
| W0-1 | Scaffolding CI4, `.env`, `git init`, conexión MySQL, `composer` deps | `php spark serve` responde 200 |
| W0-2 | **TODAS** las migraciones + **TODOS** los Models (clases delgadas) + seeders (plans, superadmin) | `php spark migrate && php spark db:seed MainSeeder` |
| W0-3 | Auth (login/logout) + Filters `auth`,`tenant`,`plan` + `TenantContext` library + `Routes/*.php` base | Login funciona; 2 tenants no se ven entre sí |
| W0-4 | Layout Silva en `app/Views/layouts/` + assets copiados a `public/assets/` + helper `ui` (badges, cards, `esc`) | Página demo renderiza claro/oscuro |

### 🌊 WAVE 1 — Módulos en paralelo (6 agentes, propiedad disjunta)

| Agente | Módulo | OWNERSHIP exclusivo |
|---|---|---|
| `ia-superadmin` | Panel superadmin: tenants, planes, suspensión | `Controllers/Superadmin/**`, `Views/superadmin/**`, `Config/Routes/Superadmin.php`, `tests/superadmin/` |
| `ia-config` | Config del tenant: agentes, etiquetas, plantillas WA, directorios, ajustes | `Controllers/Config/**`, `Views/config/**`, `Config/Routes/Config.php`, `tests/config/` |
| `ia-busqueda` | UI de búsqueda + bandeja de hallazgos + convertir a prospecto | `Controllers/Search.php`, `Controllers/Findings.php`, `Views/search/**`, `Views/findings/**`, `Libraries/ScraperClient.php`, `Config/Routes/Search.php`, `tests/busqueda/` |
| `ia-prospectos` | Prospectos: CRUD, pipeline, etiquetas, historial, import/export CSV | `Controllers/Prospects.php`, `Controllers/ProspectsIO.php`, `Views/prospects/**`, `Libraries/CsvHandler.php`, `Config/Routes/Prospects.php`, `tests/prospectos/` |
| `ia-scraper` | Microservicio scraping (Puppeteer): Maps + directorios + links sociales | `services/scraper/**` (carpeta COMPLETA) |
| `ia-whatsapp` | Microservicio Baileys: sesión QR, envío texto+media, recepción | `services/whatsapp/**` (carpeta COMPLETA) |

**Dependencias entre agentes se resuelven por contrato, no por edición:**
- `ia-busqueda` → consume `POST /scrape` de `ia-scraper` (contrato `API_INTERNA.md` §1). Puede desarrollar con mock si el servicio no está listo.
- `ia-prospectos` → usa Models de prospects/tags/activities (read-only, ya creados en W0).
- Ningún agente PHP escribe en `services/`, ningún servicio toca `app/`.

### 🌊 WAVE 2 — Integración (3 agentes, disjuntos)

| Agente | Módulo | OWNERSHIP |
|---|---|---|
| `ia-chat` | Chat WA 1-a-1 + bandeja entrada + plantillas + `Libraries/WaClient.php` | `Controllers/Chat.php`, `Views/chat/**`, `Config/Routes/Chat.php`, `tests/chat/` |
| `ia-dashboard` | Dashboard completo (embudo, actividad, fuentes) + endpoint notificaciones | `Controllers/Dashboard.php`, `Controllers/Notifications.php`, `Views/dashboard/**`, `Config/Routes/Dashboard.php`, `tests/dashboard/` |
| `ia-qa` | Pruebas destructivas: aislamiento tenant, límites, dedupe, sesión caída | `tests/qa/**`, `docs/QA_REPORT.md` |

### 🌊 WAVE 3 — Cierre (serial, orquestador)
Integración final, rutas consolidadas, seed demo, `AGENTS.md` final, entrega.

---

## 4. Contrato de Tarea (obligatorio para despachar)

Cada tarea en `docs/tareas/TSK-XX.md` DEBE tener este formato antes de asignarse:

```markdown
# TSK-XX — <título>
**Agente:** <ia-nombre>   **Wave:** W<n>   **Estado:** pending|claimed|done|blocked
## Resultado esperado (qué debe ser verdad al terminar)
## OWNERSHIP (paths que PUEDO crear/editar — nada fuera de esto)
## Consumo (contratos/models/archivos ajenos que solo LEO)
## Verificación (comando + resultado esperado)
## Checklist de seguridad aplicado
## Journal
- <fecha> <entrada append-only>
```

**Regla del claim:** el agente pone `Estado: claimed` + su nombre y hace commit inmediato ANTES de escribir código (optimistic locking). Si otro ya la reclamó, toma otra.

---

## 5. Protocolo de Continuación (cómo retoma cada IA)

1. Leer `AGENTS.md` → invocar skill `arm-arquitectura` + `arm-tarea`.
2. `git pull`/releer `docs/board.md` → tomar tarea `pending` de su wave cuyas dependencias estén `done`.
3. Marcar `claimed` + journal en su `TSK-XX.md`.
4. Trabajar SOLO en su ownership. Bloqueo real → `Estado: blocked` + motivo en journal (no workarounds fuera de su zona).
5. Verificar (su comando de verificación) → pegar salida en journal → `Estado: done`.
6. Commit con formato `TSK-XX: <qué>` (cada IA commitea solo sus archivos — `git add <sus paths>`).
7. Si fue la última de la wave → notifica al orquestador para integrar (skill `arm-integracion`).

**Si una IA muere a medias:** otra IA/humano lee el journal del TSK, ve `claimed` sin `done` → puede retomar (mismo ownership) o resetear a `pending`.

---

## 6. Seguridad — checklist por defecto (todo agente, todo archivo)

- [ ] Toda salida a vista con `esc()`; JS con `json_encode` + `JSON_HEX_*`.
- [ ] Queries: Query Builder o Model de CI4. **Prohibido** SQL crudo con interpolación.
- [ ] `tenant_id` filtrado en TODA consulta de tablas tenant (vía `TenantContext`, nunca a mano).
- [ ] Validación server-side con `$this->validate()` en cada entrada; CSRF activo en formularios.
- [ ] Passwords con `password_hash()`; secrets solo en `.env` (nunca commiteados).
- [ ] Uploads: validar mime/tamaño, renombrar, fuera de ejecución directa.
- [ ] Servicios Node: solo `127.0.0.1` + header `X-Internal-Token` verificado en cada request.
- [ ] Sin mass-assignment: `$allowedFields` explícito en cada Model.

---

## 7. Riesgos del esquema multi-agente

- **Contrato desalineado** (C espera campos que E no entrega) → mitigado: contratos firmados antes de la wave + mocks.
- **Dos agentes "necesitan" el mismo archivo nuevo** → el orquestador lo asigna a UNO y el otro lo consume; nunca ambos.
- **Drift de estilo** → skill `arm-arquitectura` + revisión cruzada al cerrar cada wave.
