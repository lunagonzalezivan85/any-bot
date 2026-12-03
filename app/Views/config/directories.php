<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="mb-1">Directorios Locales</h4>
        <p class="text-muted mb-0">Configura directorios web y selectores CSS opcionales para el scraper.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevoDirectorio">
        <i data-feather="plus" class="icon-xs me-1"></i>
        Nuevo directorio
    </button>
</div>

<?= $this->include('config/_tabs') ?>

<div class="card shadow-sm">
    <div class="card-body">
        <?php if ($directories === []): ?>
            <div class="text-center py-5">
                <i data-feather="globe" class="text-muted mb-2" style="width:40px;height:40px;"></i>
                <h5 class="mb-1">Sin directorios configurados</h5>
                <p class="text-muted mb-0">Agrega directorios comerciales locales para incluirlos en tus búsquedas.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>URL base</th>
                            <th>País</th>
                            <th>Selectores</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($directories as $dir): ?>
                            <tr>
                                <td class="fw-medium"><?= esc($dir['nombre']) ?></td>
                                <td><code><?= esc($dir['url_base']) ?></code></td>
                                <td><?= esc($dir['pais']) ?></td>
                                <td class="text-muted small">
                                    <?= $dir['selectores'] ? '<code>' . esc(mb_strimwidth((string) $dir['selectores'], 0, 60, '…')) . '</code>' : 'Heurística genérica' ?>
                                </td>
                                <td>
                                    <?php if ((int) $dir['activo'] === 1): ?>
                                        <span class="badge bg-success-subtle text-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <form method="post" action="<?= site_url('config/directories/' . (int) $dir['id'] . '/toggle') ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm <?= (int) $dir['activo'] === 1 ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                                            <?= (int) $dir['activo'] === 1 ? 'Desactivar' : 'Activar' ?>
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

<div class="modal fade" id="modalNuevoDirectorio" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url('config/directories') ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Nuevo directorio local</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="dir-nombre">Nombre</label>
                    <input type="text" class="form-control" id="dir-nombre" name="nombre" value="<?= esc(old('nombre')) ?>" required minlength="2" maxlength="120" placeholder="Ej. Páginas Amarillas">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="dir-url">URL base</label>
                    <input type="url" class="form-control" id="dir-url" name="url_base" value="<?= esc(old('url_base')) ?>" required maxlength="255" placeholder="https://ejemplo.com">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="dir-pais">País</label>
                    <input type="text" class="form-control" id="dir-pais" name="pais" value="<?= esc(old('pais') ?: 'AR') ?>" required minlength="2" maxlength="60" placeholder="AR">
                </div>
                <div class="mb-0">
                    <label class="form-label" for="dir-selectores">Selectores (JSON opcional)</label>
                    <textarea class="form-control font-monospace" id="dir-selectores" name="selectores" rows="3" maxlength="4000" placeholder='{"item": ".card", "nombre": "h2", "telefono": ".tel"}'><?= esc(old('selectores')) ?></textarea>
                    <div class="form-text">Déjalo vacío para usar heurística genérica.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar directorio</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
