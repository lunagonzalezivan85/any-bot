# 🤖 Fase 2 — ARM Agéntico (Ventas y Atención al Cliente Autónomos)

**Estado:** Planificado (Wave 4) · **Prerrequisito:** Waves 0–3 completadas

## 1. Propósito

Transformar la plataforma de un gestor de prospección manual en un **ARM (*Agent Relationship Management*) completo**, donde cada empresa cliente (`tenant`) configura su propia fuerza de agentes IA para **atender clientes, calificar prospectos, cotizar y cerrar ventas** por WhatsApp (con supervisión y *handoff* humano cuando corresponda).

---

## 2. Módulos de Fase 2

### Módulo I — Estudio de Agentes IA por Tenant
- **CU-I1:** El `tenant_admin` crea/configura sus agentes IA (`ventas`, `soporte`, `mixto`) con: nombre, objetivo, tono, instrucciones (*system prompt*), horario de atención, proveedor LLM (`ollama`, `openai`, `gemini`) y reglas (*guardrails*, ej. descuento máximo permitido).
- **CU-I2:** Activar/pausar agente por tenant. Límite de agentes IA configurable en `plans`.
- **CU-I3 (Sandbox de prueba):** Chat de prueba interno (`/agents/sandbox`) para conversar con el agente usando su conocimiento real antes de activarlo en el WhatsApp de producción.

### Módulo J — Catálogo y Base de Conocimiento (RAG por Tenant)
- **CU-J1 (Catálogo):** CRUD + **importación CSV/Excel** de productos y servicios (`products`: SKU, nombre, descripción, precio, moneda, stock/disponibilidad, URL/link de pago o agenda).
- **CU-J2 (FAQs y Documentos):** Carga de texto libre, pares pregunta/respuesta (FAQs), políticas de garantía/envío y **subida de archivos PDF/TXT** (`knowledge_docs` + `knowledge_chunks`), fragmentados e indexados por `tenant_id` para búsqueda semántica (RAG).
- **CU-J3 (Extracción web con ScrapeGraphAI):** El cliente pega la URL de su sitio web o landing page; **ScrapeGraphAI** extrae automáticamente sus servicios, precios y FAQs en estado `borrador` para que el `tenant_admin` los revise y apruebe antes de activarlos.

### Módulo K — Motor Autónomo de Conversación + Handoff Humano
- **CU-K1:** Cuando `services/whatsapp` recibe un mensaje entrante (`messages.upsert`), además de guardarlo en `wa_messages`, lo envía al motor agéntico (`services/agents` en `127.0.0.1:3103`) si el prospecto tiene `ai_paused = 0`.
- **CU-K2:** El agente lee contexto del prospecto, historial reciente de `wa_messages`, catálogo (`products`) y conocimiento (`knowledge_docs`), clasifica la intención (**venta** vs **soporte**) y responde automáticamente vía `services/whatsapp` (`POST /send`).
- **CU-K3:** **Auto-actualización del CRM/ARM:** el agente actualiza `prospects.etapa` (`Contactado → Interesado → Negociacion → Ganado`), agrega etiquetas y registra notas en `activities`.
- **CU-K4:** **Handoff a humano:** si el cliente solicita un humano, hay un reclamo crítico o se supera un *guardrail* (ej. descuento mayor al permitido), el agente marca `prospects.ai_paused = 1`, crea una `notification` de alta prioridad y cede el control al agente humano en `/chat` (con botón "Reactivar IA" en el chat).

### Módulo L — Cierre de Ventas y Tickets de Soporte
- **CU-L1 (Cierre de ventas):** El agente (o humano) genera **cotizaciones / pedidos** (`quotes`: items de `products`, total, descuento, link de pago o confirmación de cita, estado `borrador|enviada|aceptada|pagada`). Al marcarse `pagada`/`aceptada`, el prospecto pasa automáticamente a `Ganado`.
- **CU-L2 (Atención al cliente):** Creación y seguimiento de **tickets de soporte** (`tickets`: `tenant_id`, `prospect_id`, `asunto`, `prioridad`, `estado` `abierto|en_proceso|resuelto`, `assigned_to`) visibles en `/tickets` y en la ficha del prospecto.

---

## 3. Reglas de Negocio Nuevas (Fase 2)

- **R-K (Aislamiento de conocimiento):** El RAG/contexto de un agente NUNCA mezcla `products` ni `knowledge_docs` de otro `tenant_id`.
- **R-L (Control de alucinación de precios):** El agente solo puede cotizar precios existentes en `products` del tenant y aplicar descuentos dentro del límite configurado en `ai_agents.max_descuento_pct`.
- **R-M (Prioridad humana):** Si un agente humano escribe manualmente desde `/chat`, el sistema puede pausar la IA temporalmente (`ai_paused = 1`) para evitar respuestas cruzadas.
- **R-N (Límite de tokens/mensajes IA):** Respetar cuota mensual de respuestas IA definida en `plans` (sin bloquear respuestas manuales humanas).

---

## 4. Modelo de Datos Adicional (Wave 4)

| Tabla | Campos clave |
|---|---|
| `ai_agents` | `id, tenant_id, nombre, rol(ventas|soporte|mixto), provider, model, system_prompt, max_descuento_pct, horario_json, activo` |
| `products` | `id, tenant_id, sku, nombre, descripcion, precio, moneda, stock, payment_url, activo` |
| `knowledge_docs` | `id, tenant_id, titulo, tipo(faq|doc|pdf|url), contenido, archivo_path, estado(borrador|activo), activo` |
| `knowledge_chunks` | `id, tenant_id, doc_id, chunk_index, texto, embedding_json` |
| `quotes` | `id, tenant_id, prospect_id, created_by_ai(bool), items_json, total, estado(borrador|enviada|aceptada|pagada), payment_url, created_at` |
| `tickets` | `id, tenant_id, prospect_id, assigned_to, asunto, prioridad(baja|media|alta), estado(abierto|en_proceso|resuelto), created_at` |
| `prospects` (alter) | + `ai_paused TINYINT(1) DEFAULT 0` |

---

## 5. Desglose en Wave 4 (`docs/board.md`)

| TSK | Módulo | OWNERSHIP sugerido |
|---|---|---|
| `TSK-41` | Migraciones + Models Fase 2 (`ai_agents`, `products`, `knowledge_docs`, `quotes`, `tickets`, `ai_paused`) | `app/Database/Migrations/*Fase2*`, `app/Models/**` |
| `TSK-42` | Estudio de Agentes IA + Catálogo + Conocimiento (`/agents`, `/catalog`) | `Controllers/Agents/**`, `Views/agents/**`, `Config/Routes/Agents.php` |
| `TSK-43` | Microservicio Motor Agéntico Node (`services/agents/` en `127.0.0.1:3103`) + hook en `services/whatsapp` | `services/agents/**`, `services/whatsapp/src/whatsapp/sessionManager.js` |
| `TSK-44` | Cotizaciones + Tickets de Soporte (`/quotes`, `/tickets`) + botón Pausar/Reactivar IA en `/chat` | `Controllers/Quotes.php`, `Controllers/Tickets.php`, `Views/quotes/**`, `Views/tickets/**` |
| `TSK-45` | QA Fase 2 (aislamiento RAG entre tenants, guardrails de descuento, handoff humano) | `tests/qa/AgenticQaTest.php` |
