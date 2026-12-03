# 📋 Plan de Proyecto y Ejecución — ARM

**Agente Responsable:** Morpheus (Project Manager)
**Fecha de Generación:** 2026-12-03
**Revisión:** Rev1
**Proyecto:** ARM — Plataforma multi-tenant de prospección con scraping y WhatsApp interno

---

## 1. Visión Global ("The Big Picture")

Construir un SaaS multi-tenant donde cada negocio cliente puede **descubrir negocios por rubro y zona** (scraping de Google Maps, directorios locales configurables y perfiles sociales), **convertirlos en prospectos clasificados** (pipeline fijo + etiquetas) y **contactarlos por WhatsApp desde la app** (sesión única por tenant, 1-a-1, con límite diario anti-spam). Un superadmin gestiona tenants y planes con límites.

**Valor:** de "buscar a mano en Google" a un embudo de ventas completo con trazabilidad (fuente → hallazgo → prospecto → conversación → ganado).

---

## 2. Desglose de Épicas y Tareas

| ID Tarea | Descripción | Asignado a | Estado |
| :--- | :--- | :--- | :--- |
| TSK-01 | Documento de requerimientos validados (REQUERIMIENTOS.md) | Paul | ✅ Hecho |
| TSK-02 | Scaffolding CodeIgniter 4 + estructura de carpetas + conexión MySQL | Anderson | Pendiente |
| TSK-03 | Migraciones: plans, tenants, users, directories, searches, findings, prospects, tags, activities, wa_*, notifications | Anderson | Pendiente |
| TSK-04 | Auth + middleware `tenant_scope` + roles (superadmin / tenant_admin / agente) | Anderson | Pendiente |
| TSK-05 | Layout UI estilo One UI: tema claro/oscuro, sidebar, tarjetas, tipografía | Anderson | Pendiente |
| TSK-06 | Panel Superadmin: CRUD tenants, planes, límites, suspensión | Anderson | Pendiente |
| TSK-07 | Tenant admin: gestión de agentes, etiquetas, plantillas WA, directorios | Anderson | Pendiente |
| TSK-08 | Microservicio Node: servidor REST interno con token + estructura de colas | Anderson | Pendiente |
| TSK-09 | Scraper Google Maps (Puppeteer): rubro+zona → findings | Anderson | Pendiente |
| TSK-10 | Scraper de directorios configurables (heurística genérica) + extracción de links sociales | Anderson | Pendiente |
| TSK-11 | Bandeja de hallazgos: listado, filtros, dedupe, "convertir a prospecto" | Anderson | Pendiente |
| TSK-12 | Prospectos: CRUD, pipeline, etiquetas, historial, import/export CSV | Anderson | Pendiente |
| TSK-13 | Baileys: sesión por tenant (QR), envío texto+media, recepción, wa_valid, límite diario | Anderson | Pendiente |
| TSK-14 | Chat interno 1-a-1 + bandeja de entrada + plantillas | Anderson | Pendiente |
| TSK-15 | Notificaciones en tiempo real (badge SSE/polling) | Anderson | Pendiente |
| TSK-16 | Dashboard completo: embudo, actividad por agente, fuentes que convierten | Anderson | Pendiente |
| TSK-17 | Batería de pruebas destructivas: aislamiento tenant, límites, dedupe, WA caído | Smith | Pendiente |

---

## 3. Riesgos y Dependencias

* **Dependencia 1:** Entorno con PHP 8.x + Composer (XAMPP) y Node.js 18+ instalados.
* **Dependencia 2:** Chrome/Chromium para Puppeteer (se instala vía npm).
* **Riesgo 1:** Baileys puede requerir re-vinculación QR → flujo R-E ya diseñado.
* **Riesgo 2:** Rate-limiting de Google Maps → cola con delays y tope de resultados por búsqueda.
* **Riesgo 3:** Scraping profundo de redes sociales excluido del MVP (R-F) — solo captura de links.

---

## 4. Orden de Ejecución Sugerido

1. **Fase 0:** TSK-02 → TSK-04 (base funcional con login multi-tenant).
2. **Fase 1:** TSK-05 → TSK-07 (UI + administración).
3. **Fase 2:** TSK-08 → TSK-11 (scraping end-to-end: buscar → hallazgos → prospecto).
4. **Fase 3:** TSK-12 → TSK-15 (prospectos completo + WhatsApp + notificaciones).
5. **Fase 4:** TSK-16 → TSK-17 (dashboard + QA destructivo).

## 5. Próximos Pasos

Requerimientos APROBADOS por Paul. Al aprobar este plan, Anderson inicia con TSK-02 (scaffolding CodeIgniter 4).
