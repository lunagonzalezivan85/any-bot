# 📌 arm-tarea — Ciclo de vida de una tarea (claim → código → verificación → handoff)

Skill de procedimiento para cualquier IA que ejecute una TSK del board (`docs/board.md`).

## Antes de empezar

1. Invoca `arm-arquitectura` (reglas de código) — obligatorio.
2. Lee `docs/board.md`. Elige tarea `pending` de la wave ACTIVA (las waves se abren en orden; una tarea con dependencia no-`done` está bloqueada).
3. Verifica que tus `OWNERSHIP` paths no se solapen con otro agente `claimed` en esta wave. Si se solapan → avisa al orquestador, NO improvises.

## Claim (bloqueo optimista)

1. En `docs/tareas/TSK-XX.md` pon `Estado: claimed`, `Agente: <tu-nombre>` y tu primera entrada de journal.
2. `git add docs/tareas/TSK-XX.md docs/board.md && git commit -m "claim TSK-XX" && git push` **inmediatamente**.
3. Si el push falla por conflicto → otro llegó primero: `git pull`, elige otra tarea.

## Durante

- Solo escribes dentro de tus `OWNERSHIP`. ¿Te falta algo ajeno (modelo, ruta base, contrato)? → marca `Estado: blocked`, escribe el motivo en journal, termina. Nunca edites lo ajeno.
- Journal append-only en tu TSK: decisiones, bloqueos, avances. Es lo que leerá quien te releve.
- Commitea seguido SOLO tus paths: `git add <mis paths> docs/tareas/TSK-XX.md`.

## Para cerrar (done = verificado)

1. Corre el comando de **Verificación** de tu TSK y pega la salida real en el journal.
2. Marca cada ítem del checklist de seguridad como aplicado.
3. `Estado: done` + commit `TSK-XX: done`.

## Si te quedas sin contexto / mueres

Escribe en journal: `HANDOFF: en X.php falta Y; verificación pendiente`. Quien retome empieza leyendo tu journal.

## Estados

`pending` → `claimed` → `done` | `blocked` (blocked puede volver a pending cuando el orquestador resuelva el bloqueo).
