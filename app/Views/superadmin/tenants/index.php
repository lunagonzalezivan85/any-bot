<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Tenants</h4>
    <a href="<?= site_url('superadmin/tenants/new') ?>" class="btn btn-primary">
        <i data-feather="plus" class="me-1"></i> Nuevo Tenant
    </a>
</div>

<?= $this->include('superadmin/_nav', ['active' => 'tenants']) ?>

<div class="card shadow-sm">
    <div class="card-body">
        <?php if (empty($tenants)): ?>
            <div class="text-center py-4">
                <p class="text-muted mb-2">No hay tenants registrados.</p>
                <a href="<?= site_url('superadmin/tenants/new') ?>" class="btn btn-primary btn-sm">Crear tenant</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Empresa</th>
                            <th>País</th>
                            <th>Plan</th>
                            <th>Estado</th>
                            <th>Alta (UTC)</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tenants as $tenant): ?>
                            <?php $isActivo = $tenant['estado'] === 'activo'; ?>
                            <tr>
                                <td><?= esc((string) $tenant['id']) ?></td>
                                <td class="fw-medium"><?= esc($tenant['nombre']) ?></td>
                                <td><?= esc($tenant['pais']) ?></td>
                                <td><?= ui_badge((string) ($tenant['plan_nombre'] ?? 'Sin plan'), 'primary') ?></td>
                                <td><?= ui_badge($isActivo ? 'Activo' : 'Suspendido', $isActivo ? 'success' : 'danger') ?></td>
                                <td><?= ui_date($tenant['created_at'] ?? null) ?></td>
                                <td class="text-end">
                                    <form action="<?= site_url('superadmin/tenants/' . (int) $tenant['id'] . '/toggle') ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm <?= $isActivo ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                                            <?= $isActivo ? 'Suspender' : 'Reactivar' ?>
                                        </button>
                                    </form>
                                    <a href="<?= site_url('superadmin/tenants/' . (int) $tenant['id'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary">Editar</a>
                                    <form action="<?= site_url('superadmin/tenants/' . (int) $tenant['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('¿Eliminar este tenant y todos sus datos?');">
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
