<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$quotaUsed  = (int) ($quota['used'] ?? 0);
$quotaLimit = (int) ($quota['limit'] ?? 0);
$limitHit   = $quotaLimit > 0 && $quotaUsed >= $quotaLimit;
?>

<?php if ($warn = session()->getFlashdata('warning')): ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i data-feather="alert-triangle" class="me-1"></i>
        <?= esc($warn) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="mb-0">Buscador de Negocios</h4>
        <p class="text-muted mb-0">Extrae prospectos desde Google Maps y tus directorios configurados.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge <?= $limitHit ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' ?> fs-13 px-3 py-2">
            Uso mensual: <?= esc((string) $quotaUsed) ?> / <?= esc($quotaLimit > 0 ? (string) $quotaLimit : '∞') ?>
        </span>
        <a href="<?= site_url('findings') ?>" class="btn btn-outline-primary btn-sm">
            <i data-feather="inbox" class="me-1"></i> Ver hallazgos
        </a>
    </div>
</div>

<div class="row">
    <div class="col-lg-5 col-xl-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="card-title mb-0">Nueva búsqueda</h5>
            </div>
            <div class="card-body">
                <?php if ($limitHit): ?>
                    <div class="alert alert-warning mb-3" role="alert">
                        Límite mensual de búsquedas alcanzado (<?= esc((string) $quotaUsed) ?>/<?= esc((string) $quotaLimit) ?>). Actualiza tu plan para continuar.
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= site_url('search') ?>">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="rubro" class="form-label">Rubro o palabra clave</label>
                        <input type="text"
                               class="form-control"
                               id="rubro"
                               name="rubro"
                               value="<?= esc((string) old('rubro')) ?>"
                               placeholder="Ej. dentistas, clínicas estéticas"
                               required>
                    </div>

                    <div class="mb-3">
                        <label for="zona" class="form-label">Zona / Ciudad</label>
                        <input type="text"
                               class="form-control"
                               id="zona"
                               name="zona"
                               value="<?= esc((string) old('zona')) ?>"
                               placeholder="Ej. Palermo, Buenos Aires"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label d-block">Fuentes a consultar</label>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="fuentes[]" value="google_maps" id="src_gmaps" checked>
                            <label class="form-check-label" for="src_gmaps">
                                Google Maps
                            </label>
                        </div>

                        <?php $hasDirs = ! empty($directories); ?>
                        <div class="form-check">
                            <input class="form-check-input"
                                   type="checkbox"
                                   name="fuentes[]"
                                   value="directorios"
                                   id="src_dirs"
                                   <?= $hasDirs ? 'checked' : 'disabled' ?>>
                            <label class="form-check-label" for="src_dirs">
                                Directorios locales
                                <?php if ($hasDirs): ?>
                                    <span class="badge bg-info-subtle text-info ms-1"><?= esc((string) count($directories)) ?> activos</span>
                                <?php else: ?>
                                    <span class="text-muted small">(sin directorios activos)</span>
                                <?php endif; ?>
                            </label>
                        </div>
                        <?php if ($hasDirs): ?>
                            <div class="form-text mt-1">
                                Activos: <?= esc(implode(', ', array_column($directories, 'nombre'))) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary w-100" <?= $limitHit ? 'disabled' : '' ?>>
                        <i data-feather="search" class="me-1"></i> Iniciar búsqueda
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7 col-xl-8 mb-4">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Historial de búsquedas</h5>
                <span class="text-muted small"><?= esc((string) count($searches)) ?> recientes</span>
            </div>
            <div class="card-body">
                <?php if (empty($searches)): ?>
                    <div class="text-center py-4 text-muted">
                        <i data-feather="search" class="mb-2"></i>
                        <p class="mb-0">Todavía no realizaste ninguna búsqueda.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Rubro / Zona</th>
                                    <th>Fuentes</th>
                                    <th>Estado</th>
                                    <th>Hallazgos</th>
                                    <th>Fecha (UTC)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($searches as $s): ?>
                                    <?php
                                    $fuentesList = json_decode((string) ($s['fuentes'] ?? '[]'), true);
                                    if (! is_array($fuentesList)) {
                                        $fuentesList = [];
                                    }
                                    $estadoColor = match ($s['estado']) {
                                        'running' => 'info',
                                        'done'    => 'success',
                                        'error'   => 'danger',
                                        default   => 'secondary',
                                    };
                                    $count = $findingCounts[(int) $s['id']] ?? 0;
                                    ?>
                                    <tr>
                                        <td><?= esc((string) $s['id']) ?></td>
                                        <td>
                                            <div class="fw-semibold"><?= esc($s['rubro']) ?></div>
                                            <div class="text-muted small"><?= esc($s['zona']) ?></div>
                                        </td>
                                        <td>
                                            <?php foreach ($fuentesList as $f): ?>
                                                <?= ui_badge((string) $f, 'primary') ?>
                                            <?php endforeach; ?>
                                        </td>
                                        <td>
                                            <?= ui_badge((string) $s['estado'], $estadoColor) ?>
                                            <?php if (! empty($s['error_msg'])): ?>
                                                <div class="text-danger small mt-1"><?= esc($s['error_msg']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="<?= site_url('findings?search_id=' . (int) $s['id']) ?>" class="btn btn-sm btn-outline-secondary">
                                                <?= esc((string) $count) ?> ver
                                            </a>
                                        </td>
                                        <td class="text-muted small"><?= ui_date($s['created_at'] ?? null) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
