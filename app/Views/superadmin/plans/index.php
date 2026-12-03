<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Planes</h4>
    <a href="<?= site_url('superadmin/plans/new') ?>" class="btn btn-primary">
        <i data-feather="plus" class="me-1"></i> Nuevo Plan
    </a>
</div>

<?= $this->include('superadmin/_nav', ['active' => 'plans']) ?>

<div class="card shadow-sm">
    <div class="card-body">
        <?php if (empty($plans)): ?>
            <div class="text-center py-4">
                <p class="text-muted mb-2">No hay planes configurados.</p>
                <a href="<?= site_url('superadmin/plans/new') ?>" class="btn btn-primary btn-sm">Crear plan</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Búsquedas / mes</th>
                            <th>Máx. prospectos</th>
                            <th>Máx. agentes</th>
                            <th>Conv. WA / día</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($plans as $plan): ?>
                            <tr>
                                <td class="fw-medium"><?= esc($plan['nombre']) ?></td>
                                <td><?= esc((string) $plan['max_busquedas_mes']) ?></td>
                                <td><?= esc((string) $plan['max_prospectos']) ?></td>
                                <td><?= esc((string) $plan['max_agentes']) ?></td>
                                <td><?= esc((string) $plan['max_conv_wa_dia']) ?></td>
                                <td><?= ui_badge((int) $plan['activo'] === 1 ? 'Activo' : 'Inactivo', (int) $plan['activo'] === 1 ? 'success' : 'secondary') ?></td>
                                <td class="text-end">
                                    <a href="<?= site_url('superadmin/plans/' . (int) $plan['id'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary">Editar</a>
                                    <form action="<?= site_url('superadmin/plans/' . (int) $plan['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('¿Eliminar este plan?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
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
<?= $this->endSection() ?>
