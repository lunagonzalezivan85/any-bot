# 🔍 Validación de Requerimientos y Lógica de Negocio — ARM

**Agente Responsable:** Paul (Business Analyst)
**Fecha de Generación:** 2026-12-03
**Revisión:** Rev1
**Basado en el Plan:** Morpheus_Plan_Rev1

---

## 1. Análisis de Viabilidad

ARM es una plataforma **multi-tenant SaaS** de prospección comercial. Cada tenant (negocio cliente) puede:

1. **Buscar negocios** vía scraping web (Google Maps, directorios locales configurables, redes sociales) filtrando por **rubro** y **zona**. Cada resultado incluye: fuente donde se encontró, teléfono, URL del sitio y reseñas.
2. **Gestionar prospectos**: los hallazgos van a una bandeja; el usuario decide cuáles convertir en prospecto. Clasificación por **etapas de pipeline** (fijas) + **etiquetas libres** por tenant.
3. **Chatear por WhatsApp interno** (API no oficial — Baileys): solo mensajes 1-a-1 a números registrados como prospecto, con **límite diario**. Prohibido envíos masivos. Soporta texto, imágenes/archivos, plantillas y bandeja de entrada con notificación en tiempo real.

**Viabilidad técnica:** Alta. Riesgos identificados en §3 y §6 (sobre todo: scraping de redes sociales y estabilidad de sesión Baileys).

**Decisión de stack (confirmada por usuario):**
- **CodeIgniter 4 + MySQL** — aplicación principal (multi-tenant, auth, admin, prospectos, dashboard).
- **Node.js** — microservicio interno para WhatsApp (Baileys) y scraping (Puppeteer).
- **MySQL compartida** — todas las tablas de tenant llevan `tenant_id`.

---

## 2. Casos de Uso Aprobados

### Módulo A — Núcleo Multi-tenant
- **CU-A1:** Superadmin crea un tenant asignándole un plan (define límites). Se crea el usuario *Admin del tenant*.
- **CU-A2:** Cualquier request autenticado resuelve el `tenant_id` desde la sesión del usuario y filtra TODA consulta por él. Sin excepciones.
- **CU-A3:** El sistema aplica límites del plan antes de cada operación (crear agente, buscar, enviar mensaje).

### Módulo B — Autenticación y Roles (3 niveles fijos)
- **CU-B1:** Login con email + contraseña. El rol determina la vista: `superadmin`, `tenant_admin`, `agente`.
- **CU-B2:** El `tenant_admin` crea/edita/desactiva agentes de su tenant (respetando límite del plan).
- **CU-B3:** El agente solo ve y opera prospectos del tenant (asignados o todos — ver §3-A).

### Módulo C — Buscador / Scraping
- **CU-C1:** El usuario ingresa **rubro** (ej. "dentistas") + **zona** (ej. "Palermo, Buenos Aires") + fuentes a consultar (Google Maps / directorios configurados / redes).
- **CU-C2:** El sistema envía el trabajo al microservicio Node (Puppeteer), que extrae por cada negocio: nombre, teléfono, sitio web, dirección, rubro, rating, nº de reseñas, reseñas destacadas, perfiles sociales y **fuente origen**.
- **CU-C3:** Los resultados caen en la **Bandeja de Hallazgos** (NO son prospectos todavía). Se deduplican por teléfono dentro del tenant.
- **CU-C4:** El usuario selecciona hallazgos → "Convertir a prospecto". Se copia la data y queda trazabilidad (`finding_id` → `prospect_id`).
- **CU-C5:** El `tenant_admin` configura sus **directorios locales** (URL + país) en ajustes del tenant.

### Módulo D — Prospectos y Clasificación
- **CU-D1:** CRUD de prospecto: nombre, teléfono, email, web, dirección, rubro, zona, fuente, etapa, etiquetas, notas, agente asignado.
- **CU-D2:** **Etapas fijas del pipeline:** `Nuevo → Contactado → Interesado → Negociación → Ganado | Perdido`.
- **CU-D3:** **Etiquetas libres por tenant** (ej. "VIP", "zona norte"). Crean/edita el tenant_admin.
- **CU-D4:** Importar prospectos desde CSV/Excel. Exportar prospectos/hallazgos a CSV.
- **CU-D5:** Historial de actividad por prospecto (cambios de etapa, notas, mensajes enviados).

### Módulo E — WhatsApp Interno (Baileys)
- **CU-E1:** Una sesión/número de WhatsApp **por tenant**. El tenant_admin vincula por QR desde ajustes.
- **CU-E2:** Chat 1-a-1 embebido en la ficha del prospecto. **Regla anti-spam:** solo se puede escribir a números que existen como prospecto del tenant.
- **CU-E3:** **Límite diario** de conversaciones nuevas por tenant (definido por el plan; el superadmin lo ajusta). Al alcanzarlo se bloquean nuevos envíos hasta el día siguiente (responder dentro de una conversación existente NO consume el límite).
- **CU-E4:** Envío de texto, imágenes y archivos. Plantillas guardadas por tenant.
- **CU-E5:** Bandeja de entrada: las respuestas de prospectos llegan a la app. Badge de notificación en tiempo real (WebSocket/SSE desde el servicio Node).
- **CU-E6:** Estado de sesión visible (conectado / esperando QR / desvinculado). Nunca se expone el número ni datos de sesión a otros tenants.

### Módulo F — Panel Superadmin
- **CU-F1:** CRUD de tenants y planes. Métricas globales (tenants activos, uso por tenant).
- **CU-F2:** Ajuste de límites por plan: búsquedas/mes, prospectos máx, agentes máx, conversaciones WA/día.
- **CU-F3:** Suspender/reactivar tenant (bloquea login de todos sus usuarios).

### Módulo G — Dashboard y Notificaciones
- **CU-G1:** Dashboard completo: embudo de conversión, hallazgos nuevos, mensajes enviados, actividad por agente, fuentes que más convierten.
- **CU-G2:** Badge global en tiempo real cuando llega un mensaje de WhatsApp.

### Módulo H — UI/UX
- **CU-H1:** Diseño basado en la plantilla **Silva (ZoyoThemes)** — espejada en `template/silva/html/` como referencia de componentes (sidebar, topbar, cards, tablas, formularios, modals, ApexCharts, DataTables, Feather icons). Estética limpia tipo One UI. ⚠️ Plantilla comercial: se usa como referencia; para producción se requiere licencia o reimplementación.
- **CU-H2:** Tema **claro + oscuro** con toggle persistente (Silva soporta `data-menu-color`/`data-sidebar`). Idioma: **español**.

---

## 3. Ambigüedades y Excepciones (Resueltas / Reglas de Negocio)

> Las siguientes decisiones quedan fijadas como reglas de negocio:

- **R-A (Visibilidad de agentes):** Por defecto el agente ve **todos** los prospectos del tenant; existe campo `assigned_to` para responsable. Si se requiere restricción por agente, será flag configurable en fase 2.
- **R-B (Dedupe):** Un hallazgo/prospecto se considera duplicado si coincide el **teléfono normalizado** (E.164) dentro del mismo `tenant_id`. El duplicado no se crea; se enlaza al existente. Los números locales (Google Maps no da prefijo) toman el código del país del tenant (`tenants.pais`, ISO-2).
- **R-C (Límite diario WA):** Cuenta solo **conversaciones nuevas iniciadas** por día. Responder en conversación abierta es libre. Mensaje bloqueado → error claro "Límite diario alcanzado (N). Intenta mañana."
- **R-D (Número sin WhatsApp):** Si Baileys reporta que el número no existe en WhatsApp, el prospecto se marca `wa_valid = false` y se deshabilita el chat para él.
- **R-E (Sesión caída):** Si la sesión WA se desvincula, se muestra estado "Desconectado" con botón para re-vincular QR. Los mensajes entrantes en ese periodo se pierden (limitación de la API no oficial — documentado).
- **R-F (Redes sociales):** En MVP se capturan **links a perfiles sociales** encontrados en Google Maps/sitio del negocio. El scraping profundo de Instagram/Facebook (login, seguidores, posts) queda **fuera del MVP** por restricciones de ToS — queda como fase 2 evaluable.
- **R-G (Directorios configurables):** Cada directorio configurado guarda URL base + selectores/patrón genérico. El scraper aplica heurística genérica; si un directorio requiere scraper dedicado se marca como pendiente de plugin.
- **R-H (Plan alcanzado):** Superar límite de búsquedas/prospectos/agentes → operación bloqueada con aviso "Actualiza tu plan" (sin cobro automático en MVP).
- **R-I (Prospecto eliminado con chat):** El chat se archiva; no se pueden enviar más mensajes a ese número desde la app.
- **R-J (Seguridad):** El microservicio Node solo escucha en `127.0.0.1` y exige token interno compartido. Credenciales Baileys cifradas en disco por sesión/tenant.

---

## 4. Modelo de Datos (preliminar)

| Tabla | Campos clave |
|---|---|
| `plans` | id, nombre, max_busquedas_mes, max_prospectos, max_agentes, max_conv_wa_dia |
| `tenants` | id, nombre, plan_id, pais, estado, created_at |
| `users` | id, tenant_id (null=superadmin), nombre, email, password, rol(`superadmin`,`tenant_admin`,`agente`), activo |
| `directories` | id, tenant_id, nombre, url_base, pais, activo |
| `searches` | id, tenant_id, user_id, rubro, zona, fuentes(json), estado, created_at |
| `findings` | id, tenant_id, search_id, nombre, telefono, web, direccion, rubro, zona, rating, num_resenas, resenas(json), sociales(json), fuente, fuente_url, convertido(bool) |
| `prospects` | id, tenant_id, finding_id(null), assigned_to, nombre, telefono, email, web, direccion, rubro, zona, fuente, etapa, wa_valid, created_at |
| `tags` / `prospect_tag` | id, tenant_id, nombre, color / pivot |
| `activities` | id, tenant_id, prospect_id, user_id, tipo, detalle, created_at |
| `wa_sessions` | id, tenant_id, telefono, estado, ultimo_qr_at |
| `wa_messages` | id, tenant_id, prospect_id, user_id, direccion, tipo, cuerpo, media_path, estado, wa_msg_id, created_at |
| `wa_templates` | id, tenant_id, nombre, cuerpo |
| `wa_daily_usage` | tenant_id, fecha, conversaciones_nuevas |
| `notifications` | id, tenant_id, user_id, tipo, payload, leida, created_at |

Toda tabla con `tenant_id` (salvo `plans`) → índice obligatorio.

---

## 5. Arquitectura

```
C:\xampp\htdocs\ARM\
├── app/                     ← CodeIgniter 4 (PHP 8.x)
│   ├── Controllers, Models, Views (UI One UI, claro+oscuro)
│   └── Filtros: auth + tenant_scope + plan_limits
├── services/node/           ← Microservicio Node.js (solo 127.0.0.1 + token)
│   ├── whatsapp/            ← Baileys: sesión por tenant, envío, recepción
│   ├── scraper/             ← Puppeteer: Google Maps + directorios + links sociales
│   └── index.js             ← REST interno + SSE/WebSocket a PHP (vía callback/DB)
└── docs/
```

- PHP ↔ Node: HTTP interno con token compartido (`ARM_INTERNAL_TOKEN`).
- Eventos entrantes WA → Node escribe `wa_messages` + `notifications` (BD compartida) y emite SSE; el frontend hace polling/SSE a PHP.
- Scraping es asíncrono: PHP crea `searches(estado=pending)` → Node procesa → escribe `findings` → estado `done`.

---

## 6. Riesgos

- **Baileys** puede desvincularse por cambios de WhatsApp → flujo de re-vinculación QR ya contemplado (R-E).
- **Google Maps scraping** puede rate-limitar → cola de trabajos, delays, user-agent realista, límite de resultados por búsqueda (ej. 60).
- **API no oficial ≠ WhatsApp Business API**: riesgo de baneo si se abusa → ya mitigado por regla CU-E2/CU-E3. Se documenta al tenant.

---

## 7. Veredicto

- [x] **APROBADO PARA DESARROLLO** — con las reglas R-A…R-J fijadas.
