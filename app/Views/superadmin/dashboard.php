<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Panel Superadmin</h4>
    <a href="<?= site_url('superadmin/tenants/new') ?>" class="btn btn-primary">
        <i data-feather="plus" class="me-1"></i> Nuevo Tenant
    </a>
</div>

<?= $this->include('superadmin/_nav', ['active' => 'dashboard']) ?>

<div class="row">
    <div class="col-md-6 col-xl-3 mb-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <p class="text-muted mb-1">Tenants activos</p>
                <h3 class="mb-0 text-success"><?= esc((string) $metrics['tenants_activos']) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3 mb-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <p class="text-muted mb-1">Tenants suspendidos</p>
                <h3 class="mb-0 text-danger"><?= esc((string) $metrics['tenants_suspendidos']) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3 mb-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <p class="text-muted mb-1">Total prospectos</p>
                <h3 class="mb-0"><?= esc((string) $metrics['total_prospectos']) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3 mb-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <p class="text-muted mb-1">Búsquedas del mes</p>
                <h3 class="mb-0 text-primary"><?= esc((string) $metrics['busquedas_mes']) ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Tenants registrados</h5>
        <a href="<?= site_url('superadmin/tenants') ?>" class="btn btn-sm btn-outline-secondary">Ver todos</a>
    </div>
    <div class="card-body">
        <?php if (empty($tenants)): ?>
            <div class="text-center py-4">
                <p class="text-muted mb-2">Todavía no hay tenants registrados.</p>
                <a href="<?= site_url('superadmin/tenants/new') ?>" class="btn btn-primary btn-sm">Crear primer tenant</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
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
                                <td class="fw-medium"><?= esc($tenant['nombre']) ?></td>
                                <td><?= esc($tenant['pais']) ?></td>
                                <td><?= ui_badge((string) ($tenant['plan_nombre'] ?? 'Sin plan'), 'primary') ?></td>
                                <td><?= ui_badge($isActivo ? 'Activo' : 'Suspendido', $isActivo ? 'success' : 'danger') ?></td>
                                <td><?= ui_date($tenant['created_at'] ?? null) ?></td>
                                <td class="text-end">
                                    <form action="<?= site_url('superadmin/tenants/' . (int) $tenant['id'] . '/toggle') ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm <?= $isActivo ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                            <?= $isActivo ? 'Suspender' : 'Reactivar' ?>
                                        </button>
                                    </form>
                                    <a href="<?= site_url('superadmin/tenants/' . (int) $tenant['id'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary">Editar</a>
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
