<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h4 class="mb-0">Prospectos</h4>
        <p class="text-muted mb-0">Gestiona tu pipeline comercial, etiquetas e historial.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url('prospects/import') ?>" class="btn btn-outline-secondary">
            <i class="mdi mdi-upload me-1"></i> Importar CSV
        </a>
        <a href="<?= site_url('prospects/export') . ($etapa !== '' || $q !== '' ? '?' . http_build_query(['etapa' => $etapa, 'q' => $q]) : '') ?>" class="btn btn-outline-secondary">
            <i class="mdi mdi-download me-1"></i> Exportar CSV
        </a>
        <a href="<?= site_url('prospects/create') ?>" class="btn btn-primary">
            <i class="mdi mdi-plus me-1"></i> Nuevo prospecto
        </a>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" action="<?= site_url('prospects') ?>" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label" for="q">Buscar por nombre o teléfono</label>
                <input type="text" id="q" name="q" class="form-control" value="<?= esc($q) ?>" placeholder="Ej. Clínica Dental o +549...">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="etapa">Etapa</label>
                <select id="etapa" name="etapa" class="form-select">
                    <option value="">Todas las etapas</option>
                    <?php foreach ($stages as $s): ?>
                        <option value="<?= esc($s, 'attr') ?>" <?= $etapa === $s ? 'selected' : '' ?>><?= esc($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="view">Vista</label>
                <select id="view" name="view" class="form-select">
                    <option value="table" <?= $viewMode === 'table' ? 'selected' : '' ?>>Tabla</option>
                    <option value="pipeline" <?= $viewMode === 'pipeline' ? 'selected' : '' ?>>Pipeline</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                <?php if ($etapa !== '' || $q !== ''): ?>
                    <a href="<?= site_url('prospects?view=' . esc($viewMode, 'url')) ?>" class="btn btn-outline-secondary">Limpiar</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php if ($prospects === []): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="mdi mdi-account-search-outline fs-1 text-muted"></i>
            <h5 class="mt-2">No hay prospectos para mostrar</h5>
            <p class="text-muted">Crea tu primer prospecto manualmente o importa un archivo CSV.</p>
            <div class="d-flex justify-content-center gap-2">
                <a href="<?= site_url('prospects/create') ?>" class="btn btn-primary">Crear prospecto</a>
                <a href="<?= site_url('prospects/import') ?>" class="btn btn-outline-secondary">Importar CSV</a>
            </div>
        </div>
    </div>
<?php elseif ($viewMode === 'pipeline'): ?>
    <div class="row g-3">
        <?php foreach ($stages as $stage): ?>
            <?php
            $colItems = array_filter($prospects, static fn (array $p): bool => ($p['etapa'] ?? 'Nuevo') === $stage);
            $color    = ui_stage_color($stage);
            ?>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span class="fw-semibold"><?= ui_badge($stage, $color) ?></span>
                        <span class="badge bg-light text-dark"><?= count($colItems) ?></span>
                    </div>
                    <div class="card-body d-flex flex-column gap-2">
                        <?php if ($colItems === []): ?>
                            <p class="text-muted small mb-0">Sin prospectos en esta etapa.</p>
                        <?php endif; ?>
                        <?php foreach ($colItems as $p): ?>
                            <div class="border rounded p-2">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <a href="<?= site_url('prospects/show/' . $p['id']) ?>" class="fw-semibold text-decoration-none">
                                        <?= esc($p['nombre']) ?>
                                    </a>
                                    <?php if (! empty($p['assigned_to']) && isset($agentMap[$p['assigned_to']])): ?>
                                        <span class="badge bg-secondary-subtle text-secondary"><?= esc($agentMap[$p['assigned_to']]) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="small text-muted mt-1"><?= esc($p['telefono'] ?: 'Sin teléfono') ?></div>
                                <?php if (! empty($prospectTags[$p['id']])): ?>
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        <?php foreach ($prospectTags[$p['id']] as $tag): ?>
                                            <?= ui_badge($tag['nombre'], $tag['color'] ?: 'primary') ?>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <form method="post" action="<?= site_url('prospects/stage/' . $p['id']) ?>" class="mt-2 d-flex gap-1">
                                    <?= csrf_field() ?>
                                    <select name="etapa" class="form-select form-select-sm">
                                        <?php foreach ($stages as $opt): ?>
                                            <option value="<?= esc($opt, 'attr') ?>" <?= $opt === $stage ? 'selected' : '' ?>><?= esc($opt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Mover</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Teléfono</th>
                            <th>Etapa</th>
                            <th>Etiquetas</th>
                            <th>Agente</th>
                            <th>Creado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($prospects as $p): ?>
                            <tr>
                                <td>
                                    <a href="<?= site_url('prospects/show/' . $p['id']) ?>" class="fw-semibold text-decoration-none">
                                        <?= esc($p['nombre']) ?>
                                    </a>
                                    <?php if (! empty($p['rubro']) || ! empty($p['zona'])): ?>
                                        <div class="small text-muted">
                                            <?= esc(trim(($p['rubro'] ?? '') . ' ' . ($p['zona'] ? '· ' . $p['zona'] : ''))) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc($p['telefono'] ?: '—') ?></td>
                                <td><?= ui_badge($p['etapa'], ui_stage_color($p['etapa'])) ?></td>
                                <td>
                                    <?php foreach ($prospectTags[$p['id']] ?? [] as $tag): ?>
                                        <?= ui_badge($tag['nombre'], $tag['color'] ?: 'primary') ?>
                                    <?php endforeach; ?>
                                </td>
                                <td><?= esc(! empty($p['assigned_to']) && isset($agentMap[$p['assigned_to']]) ? $agentMap[$p['assigned_to']] : 'Sin asignar') ?></td>
                                <td class="small text-muted"><?= ui_date($p['created_at'] ?? null) ?></td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="<?= site_url('prospects/show/' . $p['id']) ?>" class="btn btn-sm btn-outline-primary">Ver</a>
                                        <a href="<?= site_url('prospects/edit/' . $p['id']) ?>" class="btn btn-sm btn-outline-secondary">Editar</a>
                                        <form method="post" action="<?= site_url('prospects/delete/' . $p['id']) ?>" onsubmit="return confirm('¿Eliminar este prospecto? Su chat queda archivado y no se le podrán enviar más mensajes.');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
