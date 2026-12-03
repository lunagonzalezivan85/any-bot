# 🏛️ arm-arquitectura — Reglas de código ARM (OBLIGATORIA antes de codificar)

Skill de constitución técnica. Toda IA que escriba código en ARM la invoca primero.

## Capas (anti-espagueti)

```
Controller  →  Library (Service)  →  Model  →  View
   delgado      lógica negocio      queries     solo render
```

- **Controllers** (`app/Controllers/<Area>/X.php`): validan input, llaman libraries, retornan vista/JSON. Sin queries, sin lógica de negocio. Métodos cortos.
- **Libraries** (`app/Libraries/<Modulo><Accion>.php`): lógica de negocio, clientes HTTP (`ScraperClient`, `WaClient`), helpers de dominio (`CsvHandler`). Clases compactas, un propósito.
- **Models** (`app/Models/XModel.php`): YA EXISTEN (Wave-0). Solo lectura para agentes de wave 1+. `$allowedFields` explícito. Tenant-scope se aplica vía `TenantContext`.
- **Views** (`app/Views/<modulo>/*.php`): extienden `layouts/main`. Cero lógica; solo `esc()`, `foreach`, parciales. Reutilizar componentes Silva (cards, badges, tables).
- **Routes**: cada módulo escribe SOLO `app/Config/Routes/<Modulo>.php`. Nunca `Routes.php` (eso es del orquestador).

## Convenciones

- PHP 8 + CI4: `declare(strict_types=1)` no requerido; tipar retornos. Nombres en inglés en código, UI en español.
- Respuestas AJAX: `['ok'=>bool,'data'=>…,'error'=>…]`.
- Fechas UTC en BD; helpers `ui_date()` para mostrar.
- Sin try/catch por línea: un boundary por capa (controller convierte excepción → respuesta).

## Checklist de seguridad (aplicar SIEMPRE, es parte de "done")

1. `esc()` en toda salida HTML · `JSON_HEX_TAG|JSON_HEX_AMP` para datos en JS.
2. Query Builder/Model únicamente. SQL crudo solo con binds `?`.
3. `tenant_id` desde `TenantContext::id()` en toda consulta de tabla tenant. **Nunca** desde input del usuario.
4. `$this->validate($rules)` en cada POST/PUT antes de tocar BD. CSRF token en formularios.
5. `$allowedFields` cerrado en models (sin mass-assignment abierto).
6. Uploads: `isValid()`, mime whitelist, `getRandomName()`, máx 5MB.
7. Endpoints internos PHP (`/internal/*`) y servicios Node: verifican `X-Internal-Token` vs `ARM_INTERNAL_TOKEN` de `.env`. Node escucha solo `127.0.0.1`.
8. Datos de WhatsApp/archivos sensibles: nunca en logs ni en respuestas a otros tenants.

## Prohibido

- Editar archivos fuera de tu `OWNERSHIP` (ver tu TSK).
- Models nuevos, migraciones, `Routes.php`, `Filters.php`, layouts, `public/assets` → eso es Wave-0/orquestador. Pedir vía `blocked` si falta algo.
- `SELECT *` implícito sin tenant, `file_get_contents` a URLs externas, `eval`, credenciales hardcodeadas.
