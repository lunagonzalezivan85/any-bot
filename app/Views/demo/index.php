<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Demo Layout Silva (Claro / Oscuro)</h4>
    <span class="badge bg-primary-subtle text-primary">Wave 0 Verificada</span>
</div>

<div class="row">
    <?php foreach ($stats as $stat): ?>
    <div class="col-md-4 mb-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <p class="text-muted mb-1"><?= esc($stat['label']) ?></p>
                <h3 class="mb-0"><?= esc($stat['value']) ?></h3>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="card shadow-sm">
    <div class="card-header">
        <h5 class="card-title mb-0">Prospectos de ejemplo</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Negocio</th>
                        <th>Fuente</th>
                        <th>Etapa</th>
                        <th>Fecha (UTC)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($samples as $row): ?>
                    <tr>
                        <td><?= esc($row['nombre']) ?></td>
                        <td><?= esc($row['fuente']) ?></td>
                        <td><?= ui_badge($row['etapa'], ui_stage_color($row['etapa'])) ?></td>
                        <td><?= ui_date($row['fecha']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

