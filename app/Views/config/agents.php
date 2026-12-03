<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="mb-1">Agentes del Tenant</h4>
        <p class="text-muted mb-0">
            Uso del plan (<?= esc($usage['plan_nombre']) ?>):
            <strong><?= esc((string) $usage['active_count']) ?> / <?= esc((string) $usage['max_agentes']) ?></strong> usuarios activos
        </p>
    </div>
    <button type="button"
            class="btn btn-primary"
            data-bs-toggle="modal"
            data-bs-target="#modalNuevoAgente"
            <?= $usage['limit_reached'] ? 'disabled' : '' ?>>
        <i data-feather="user-plus" class="icon-xs me-1"></i>
        Nuevo agente
    </button>
</div>

<?= $this->include('config/_tabs') ?>

<?php if ($usage['limit_reached']): ?>
    <div class="alert alert-warning" role="alert">
        Límite del plan alcanzado (<?= esc((string) $usage['max_agentes']) ?> usuarios activos). Actualiza tu plan o desactiva un agente para crear otro.
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <?php if ($agents === []): ?>
            <div class="text-center py-5">
                <i data-feather="users" class="text-muted mb-2" style="width:40px;height:40px;"></i>
                <h5 class="mb-1">Sin agentes registrados</h5>
                <p class="text-muted mb-3">Crea tu primer agente comercial para asignar prospectos.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Correo electrónico</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($agents as $agent): ?>
                            <tr>
                                <td class="fw-medium"><?= esc($agent['nombre']) ?></td>
                                <td><?= esc($agent['email']) ?></td>
                                <td>
                                    <?php if ((int) $agent['activo'] === 1): ?>
                                        <span class="badge bg-success-subtle text-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <form method="post" action="<?= site_url('config/agents/' . (int) $agent['id'] . '/toggle') ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm <?= (int) $agent['activo'] === 1 ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                                            <?= (int) $agent['activo'] === 1 ? 'Desactivar' : 'Activar' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="modalNuevoAgente" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url('config/agents') ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Nuevo agente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="agent-nombre">Nombre completo</label>
                    <input type="text" class="form-control" id="agent-nombre" name="nombre" value="<?= esc(old('nombre')) ?>" required minlength="2" maxlength="120">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="agent-email">Correo electrónico</label>
                    <input type="email" class="form-control" id="agent-email" name="email" value="<?= esc(old('email')) ?>" required maxlength="150">
                </div>
                <div class="mb-0">
                    <label class="form-label" for="agent-password">Contraseña inicial</label>
                    <input type="password" class="form-control" id="agent-password" name="password" required minlength="8" maxlength="100">
                    <div class="form-text">Mínimo 8 caracteres.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Crear agente</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
