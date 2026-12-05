<?php use App\Controllers\Tickets; ?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="mb-1">Tickets de soporte</h4>
        <p class="text-muted mb-0">Casos abiertos por tus agentes IA o por el equipo. Los de prioridad alta aparecen primero.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevoTicket">
        <i data-feather="plus" class="icon-xs me-1"></i>
        Nuevo ticket
    </button>
</div>

<form method="get" action="<?= site_url('tickets') ?>" class="row g-2 align-items-end mb-3">
    <div class="col-sm-3">
        <label class="form-label small text-muted" for="f-estado">Estado</label>
        <select class="form-select form-select-sm" id="f-estado" name="estado">
            <option value="">Todos</option>
            <?php foreach (Tickets::STATES as $st): ?>
                <option value="<?= esc($st, 'attr') ?>" <?= $filters['estado'] === $st ? 'selected' : '' ?>><?= esc(Tickets::LABELS[$st]) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-sm-3">
        <label class="form-label small text-muted" for="f-prio">Prioridad</label>
        <select class="form-select form-select-sm" id="f-prio" name="prioridad">
            <option value="">Todas</option>
            <?php foreach (Tickets::PRIORITIES as $pr): ?>
                <option value="<?= esc($pr, 'attr') ?>" <?= $filters['prioridad'] === $pr ? 'selected' : '' ?>><?= esc(Tickets::LABELS[$pr]) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-sm-3">
        <div class="form-check mb-1">
            <input class="form-check-input" type="checkbox" id="f-mios" name="mios" value="1" <?= $filters['mios'] ? 'checked' : '' ?>>
            <label class="form-check-label" for="f-mios">Solo asignados a mí</label>
        </div>
    </div>
    <div class="col-sm-3 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-outline-primary">Filtrar</button>
        <a href="<?= site_url('tickets') ?>" class="btn btn-sm btn-link">Limpiar</a>
    </div>
</form>

<div class="card shadow-sm">
    <div class="card-body">
        <?php if ($tickets === []): ?>
            <div class="text-center py-5">
                <i data-feather="life-buoy" class="text-muted mb-2" style="width:40px;height:40px;"></i>
                <h5 class="mb-1">Sin tickets</h5>
                <p class="text-muted mb-0">No hay tickets con estos filtros.</p>
            </div>
        <?php else: ?>
            <?php $userMap = array_column($users, 'nombre', 'id'); ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Asunto</th>
                            <th>Prospecto</th>
                            <th>Prioridad</th>
                            <th>Estado</th>
                            <th>Responsable</th>
                            <th>Creado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tickets as $t): ?>
                            <tr>
                                <td class="text-muted">#<?= (int) $t['id'] ?></td>
                                <td><a href="<?= site_url('tickets/' . (int) $t['id']) ?>" class="fw-medium"><?= esc($t['asunto']) ?></a></td>
                                <td><?= esc($t['prospect_nombre']) ?></td>
                                <td><?= ui_badge(Tickets::LABELS[$t['prioridad']] ?? $t['prioridad'], Tickets::COLORS[$t['prioridad']] ?? 'secondary') ?></td>
                                <td><?= ui_badge(Tickets::LABELS[$t['estado']] ?? $t['estado'], Tickets::COLORS[$t['estado']] ?? 'secondary') ?></td>
                                <td><?= esc($userMap[$t['assigned_to']] ?? 'Sin asignar') ?></td>
                                <td class="text-muted text-nowrap"><?= ui_date($t['created_at'] ?? null) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="modalNuevoTicket" tabindex="-1" aria-labelledby="modalNuevoTicketLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="post" action="<?= site_url('tickets') ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title" id="modalNuevoTicketLabel">Nuevo ticket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="tk-prospect">Prospecto / cliente</label>
                    <select class="form-select" id="tk-prospect" name="prospect_id" required>
                        <option value="">Selecciona…</option>
                        <?php foreach ($prospects as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= $prospectId === (int) $p['id'] ? 'selected' : '' ?>><?= esc($p['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?= $this->include('tickets/_fields') ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Crear ticket</button>
            </div>
        </form>
    </div>
</div>

<?php if ($prospectId > 0): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalNuevoTicket')).show();
});
</script>
<?php endif; ?>
<?= $this->endSection() ?>
