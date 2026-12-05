<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $isConverted = (int) ($finding['convertido'] ?? 0) === 1; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <a href="<?= site_url('findings') ?>" class="text-muted small text-decoration-none">
            &larr; Volver a hallazgos
        </a>
        <h4 class="mb-0 mt-1"><?= esc($finding['nombre']) ?></h4>
    </div>
    <div class="d-flex align-items-center gap-2">
        <?= $isConverted ? ui_badge('Convertido', 'success') : ui_badge('Pendiente', 'warning') ?>
        <?php if (! $isConverted): ?>
            <form method="post" action="<?= site_url('findings/' . (int) $finding['id'] . '/convert') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i data-feather="user-plus" class="me-1"></i> Convertir a prospecto
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-lg-6 mb-3">
        <div class="card shadow-sm h-100">
            <div class="card-header">
                <h5 class="card-title mb-0">Datos del negocio</h5>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4 text-muted">Teléfono</dt>
                    <dd class="col-sm-8"><?= esc($finding['telefono'] ?: '—') ?></dd>

                    <dt class="col-sm-4 text-muted">Dirección</dt>
                    <dd class="col-sm-8"><?= esc($finding['direccion'] ?: '—') ?></dd>

                    <dt class="col-sm-4 text-muted">Rubro / Zona</dt>
                    <dd class="col-sm-8"><?= esc($finding['rubro'] ?: '—') ?> · <?= esc($finding['zona'] ?: '—') ?></dd>

                    <dt class="col-sm-4 text-muted">Sitio web</dt>
                    <dd class="col-sm-8">
                        <?php if (! empty($finding['web'])): ?>
                            <a href="<?= ui_url($finding['web']) ?>" target="_blank" rel="noopener"><?= esc($finding['web']) ?></a>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </dd>

                    <dt class="col-sm-4 text-muted">Fuente</dt>
                    <dd class="col-sm-8">
                        <?= ui_badge((string) $finding['fuente'], 'info') ?>
                        <?php if (! empty($finding['fuente_url'])): ?>
                            <a href="<?= ui_url($finding['fuente_url']) ?>" target="_blank" rel="noopener" class="ms-2 small">Ver origen</a>
                        <?php endif; ?>
                    </dd>

                    <dt class="col-sm-4 text-muted">Rating</dt>
                    <dd class="col-sm-8">
                        <?= $finding['rating'] !== null ? esc((string) $finding['rating']) . ' / 5' : '—' ?>
                        (<?= esc((string) ($finding['num_resenas'] ?? 0)) ?> reseñas)
                    </dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-6 mb-3">
        <div class="card shadow-sm mb-3">
            <div class="card-header">
                <h5 class="card-title mb-0">Redes sociales</h5>
            </div>
            <div class="card-body">
                <?php if (empty($finding['sociales_list'])): ?>
                    <p class="text-muted mb-0">Sin links sociales registrados.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($finding['sociales_list'] as $key => $url): ?>
                            <li class="mb-1">
                                <?php if (is_string($key)): ?>
                                    <strong class="text-capitalize"><?= esc($key) ?>:</strong>
                                <?php endif; ?>
                                <a href="<?= ui_url((string) $url) ?>" target="_blank" rel="noopener"><?= esc((string) $url) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="card-title mb-0">Reseñas destacadas</h5>
            </div>
            <div class="card-body">
                <?php if (empty($finding['resenas_list'])): ?>
                    <p class="text-muted mb-0">Sin reseñas registradas.</p>
                <?php else: ?>
                    <div class="d-grid gap-2">
                        <?php foreach ($finding['resenas_list'] as $review): ?>
                            <div class="p-2 rounded bg-body-tertiary">
                                <?php if (is_array($review)): ?>
                                    <div class="fw-semibold small"><?= esc((string) ($review['autor'] ?? $review['author'] ?? 'Cliente')) ?></div>
                                    <div class="small"><?= esc((string) ($review['texto'] ?? $review['text'] ?? '')) ?></div>
                                <?php else: ?>
                                    <div class="small"><?= esc((string) $review) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
