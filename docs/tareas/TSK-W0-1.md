# TSK-W0-1 — Scaffolding CodeIgniter 4 + .env + conexión MySQL

**Agente:** fundaciones   **Wave:** W0   **Estado:** done

## Resultado esperado
CodeIgniter 4.5+ instalado en la raíz del repo (`app/`, `public/`, `writable/`, `composer.json`, `spark`, `env`/`.env`), configurado para MariaDB/MySQL local, y `php spark serve` responde HTTP 200.

## OWNERSHIP
- `composer.json`, `composer.lock`, `spark`, `.env` (no commiteado), `env`, `.gitignore`
- `app/**` (estructura base CI4), `public/**`, `writable/**`
- `docs/tareas/TSK-W0-1.md`

## Consumo
- `docs/PLAN_MULTIAGENTE.md`, `docs/REQUERIMIENTOS.md`

## Verificación
- `php spark serve` responde HTTP 200 en `http://localhost:8080`
- Conexión a BD MariaDB/MySQL verificada (`php spark db:table` o `php spark migrate:status`)

## Checklist de seguridad aplicado
- [x] `.env` en `.gitignore` (nunca commiteado)
- [x] `CI_ENVIRONMENT = development` solo local; `ARM_INTERNAL_TOKEN` generado en `.env`

## Journal
- 2026-12-03T11:47:40-06:00 — `claimed` por `fundaciones`. PHP 8.3.37 + Composer 2.11.3 instalados vía winget/oficial; instalando MariaDB Server y creando scaffolding CI4.
- 2026-12-03T11:49:38-06:00 — `done`. MariaDB 13.1.2-MariaDB iniciada en 3306, BD `arm` creada. Verificación: `php spark migrate:status` → `No migrations were found.`; `php spark serve` → `HTTP_STATUS=200`.

