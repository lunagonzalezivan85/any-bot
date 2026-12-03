<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="mb-1">Etiquetas de Prospectos</h4>
        <p class="text-muted mb-0">Clasifica prospectos con etiquetas personalizadas para tu equipo.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevaEtiqueta">
        <i data-feather="plus" class="icon-xs me-1"></i>
        Nueva etiqueta
    </button>
</div>

<?= $this->include('config/_tabs') ?>

<div class="card shadow-sm">
    <div class="card-body">
        <?php if ($tags === []): ?>
            <div class="text-center py-5">
                <i data-feather="tag" class="text-muted mb-2" style="width:40px;height:40px;"></i>
                <h5 class="mb-1">Sin etiquetas creadas</h5>
                <p class="text-muted mb-0">Crea etiquetas como "VIP" o "Zona Norte" para organizar tus prospectos.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Etiqueta</th>
                            <th>Color</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tags as $tag): ?>
                            <?php $color = esc($tag['color'] ?? 'primary'); ?>
                            <tr>
                                <td>
                                    <span class="badge bg-<?= $color ?>-subtle text-<?= $color ?> fs-6">
                                        <?= esc($tag['nombre']) ?>
                                    </span>
                                </td>
                                <td class="text-muted"><?= $color ?></td>
                                <td class="text-end">
                                    <form method="post" action="<?= site_url('config/tags/' . (int) $tag['id'] . '/delete') ?>" class="d-inline"
                                          onsubmit="return confirm('¿Eliminar esta etiqueta?');">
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

<div class="modal fade" id="modalNuevaEtiqueta" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url('config/tags') ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Nueva etiqueta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="tag-nombre">Nombre</label>
                    <input type="text" class="form-control" id="tag-nombre" name="nombre" value="<?= esc(old('nombre')) ?>" required maxlength="60" placeholder="Ej. VIP">
                </div>
                <div class="mb-0">
                    <label class="form-label" for="tag-color">Color</label>
                    <select class="form-select" id="tag-color" name="color" required>
                        <?php foreach ($colors as $c): ?>
                            <option value="<?= esc($c) ?>" <?= old('color') === $c ? 'selected' : '' ?>>
                                <?= esc(ucfirst($c)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar etiqueta</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
