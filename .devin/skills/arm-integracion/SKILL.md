# 🔀 arm-integracion — Protocolo del orquestador (único que integra)

Skill para el agente coordinador. Nadie más ejecuta merges al checkout principal.

## Al cerrar una wave

1. Verifica que TODAS las TSK de la wave estén `done` en `docs/board.md` con evidencia de verificación en sus journals.
2. `git pull` → integra cada branch/agente **en orden de dependencia** (superadmin/config → busqueda/prospectos → servicios).
3. Consolida `app/Config/Routes.php` (requires a `Routes/*.php` nuevos) y `Filters.php` si algún módulo declaró filtros en su contrato.
4. Gate de wave (obligatorio antes de abrir la siguiente):
   - `php spark routes` sin errores
   - `php spark migrate:status` aplicado
   - `php -l` limpio en archivos nuevos · `composer validate`
   - Smoke: login + una pantalla de cada módulo responde 200
5. Si un merge toca archivos que NO estaban en el ownership del agente → rechaza, devuelve la tarea a `blocked` con nota.
6. Marca la wave como cerrada en `docs/board.md` y abre la siguiente.

## Conflictos de merge

- Se resuelven por **intención de ambas tareas** (leer sus TSK journals), no por conflict markers a ciegas.
- Si dos tareas hacen cosas semánticamente incompatibles → escala al humano, no adivines.

## Resolución de `blocked`

Al ver `blocked` en el board: lee el motivo → o bien creas el artefacto faltante (contrato, modelo, ruta) tú mismo como orquestador, o reasignas. Vuelve la tarea a `pending` y anota en su journal quién desbloqueó.
