<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="mb-1">Catálogo</h4>
        <p class="text-muted mb-0">Productos y servicios que tus agentes IA pueden ofrecer y cotizar. Solo cotizan lo que esté activo aquí.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalImportarCatalogo">
            <i data-feather="upload" class="icon-xs me-1"></i>
            Importar CSV
        </button>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevoProducto">
            <i data-feather="plus" class="icon-xs me-1"></i>
            Nuevo producto
        </button>
    </div>
</div>

<?= $this->include('agents/_nav') ?>

<div class="card shadow-sm">
    <div class="card-body">
        <?php if ($products === []): ?>
            <div class="text-center py-5">
                <i data-feather="package" class="text-muted mb-2" style="width:40px;height:40px;"></i>
                <h5 class="mb-1">Catálogo vacío</h5>
                <p class="text-muted mb-0">Agrega productos a mano, impórtalos desde CSV o extráelos de tu sitio web en Conocimiento.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>SKU</th>
                            <th class="text-end">Precio</th>
                            <th class="text-end">Stock</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $pr): ?>
                            <tr>
                                <td>
                                    <div class="fw-medium"><?= esc($pr['nombre']) ?></div>
                                    <div class="text-muted small"><?= esc(mb_strimwidth((string) $pr['descripcion'], 0, 90, '…')) ?></div>
                                </td>
                                <td class="text-muted"><?= esc((string) $pr['sku']) ?></td>
                                <td class="text-end text-nowrap"><?= esc(number_format((float) $pr['precio'], 2, ',', '.')) ?> <?= esc($pr['moneda']) ?></td>
                                <td class="text-end"><?= $pr['stock'] === null ? '<span class="text-muted">—</span>' : (int) $pr['stock'] ?></td>
                                <td><?= (int) $pr['activo'] === 1 ? ui_badge('Activo', 'success') : ui_badge('Borrador / inactivo', 'warning') ?></td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#modalEditarProducto<?= (int) $pr['id'] ?>">Editar</button>
                                    <form method="post" action="<?= site_url('catalog/' . (int) $pr['id'] . '/toggle') ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm <?= (int) $pr['activo'] === 1 ? 'btn-outline-warning' : 'btn-outline-success' ?> me-1">
                                            <?= (int) $pr['activo'] === 1 ? 'Desactivar' : 'Aprobar' ?>
                                        </button>
                                    </form>
                                    <form method="post" action="<?= site_url('catalog/' . (int) $pr['id'] . '/delete') ?>" class="d-inline"
                                          onsubmit="return confirm('¿Eliminar este producto?');">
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

<?php foreach ($products as $pr): ?>
    <div class="modal fade" id="modalEditarProducto<?= (int) $pr['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form method="post" action="<?= site_url('catalog/' . (int) $pr['id']) ?>" class="modal-content">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Editar producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body"><?= $this->setData(['product' => $pr])->include('agents/_product_form') ?></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach; ?>

<div class="modal fade" id="modalNuevoProducto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="post" action="<?= site_url('catalog') ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Nuevo producto o servicio</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body"><?= $this->setData(['product' => null])->include('agents/_product_form') ?></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar producto</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalImportarCatalogo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url('catalog/import') ?>" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Importar catálogo desde CSV</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="file" class="form-control mb-3" name="csv_file" accept=".csv,text/csv" required>
                <p class="small text-muted mb-1">Columnas reconocidas: <code>sku, nombre, descripcion, precio, moneda, stock, payment_url</code>. Separador coma o punto y coma, máx. 5 MB.</p>
                <p class="small text-muted mb-0">Si el SKU ya existe se actualiza el producto. Si usas Excel, guárdalo como CSV.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Importar</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
