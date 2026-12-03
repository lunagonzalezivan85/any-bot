<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="mb-1">Plantillas de WhatsApp</h4>
        <p class="text-muted mb-0">Mensajes predefinidos para agilizar la atención 1-a-1.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevaPlantilla">
        <i data-feather="plus" class="icon-xs me-1"></i>
        Nueva plantilla
    </button>
</div>

<?= $this->include('config/_tabs') ?>

<div class="card shadow-sm">
    <div class="card-body">
        <?php if ($templates === []): ?>
            <div class="text-center py-5">
                <i data-feather="message-square" class="text-muted mb-2" style="width:40px;height:40px;"></i>
                <h5 class="mb-1">Sin plantillas guardadas</h5>
                <p class="text-muted mb-0">Crea plantillas de bienvenida o seguimiento para usar en el chat.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Cuerpo</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($templates as $tpl): ?>
                            <tr>
                                <td class="fw-medium"><?= esc($tpl['nombre']) ?></td>
                                <td class="text-muted"><?= esc(mb_strimwidth((string) $tpl['cuerpo'], 0, 120, '…')) ?></td>
                                <td class="text-end text-nowrap">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary me-1"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditarPlantilla<?= (int) $tpl['id'] ?>">
                                        Editar
                                    </button>
                                    <form method="post" action="<?= site_url('config/templates/' . (int) $tpl['id'] . '/delete') ?>" class="d-inline"
                                          onsubmit="return confirm('¿Eliminar esta plantilla?');">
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

<?php foreach ($templates as $tpl): ?>
    <div class="modal fade" id="modalEditarPlantilla<?= (int) $tpl['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="post" action="<?= site_url('config/templates/' . (int) $tpl['id']) ?>" class="modal-content">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Editar plantilla</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="tpl-nombre-<?= (int) $tpl['id'] ?>">Nombre</label>
                        <input type="text" class="form-control" id="tpl-nombre-<?= (int) $tpl['id'] ?>" name="nombre" value="<?= esc($tpl['nombre']) ?>" required minlength="2" maxlength="100">
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="tpl-cuerpo-<?= (int) $tpl['id'] ?>">Cuerpo del mensaje</label>
                        <textarea class="form-control" id="tpl-cuerpo-<?= (int) $tpl['id'] ?>" name="cuerpo" rows="4" required minlength="2" maxlength="2000"><?= esc($tpl['cuerpo']) ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach; ?>

<div class="modal fade" id="modalNuevaPlantilla" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url('config/templates') ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Nueva plantilla WhatsApp</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="tpl-nombre">Nombre</label>
                    <input type="text" class="form-control" id="tpl-nombre" name="nombre" value="<?= esc(old('nombre')) ?>" required minlength="2" maxlength="100" placeholder="Ej. Primer contacto">
                </div>
                <div class="mb-0">
                    <label class="form-label" for="tpl-cuerpo">Cuerpo del mensaje</label>
                    <textarea class="form-control" id="tpl-cuerpo" name="cuerpo" rows="4" required minlength="2" maxlength="2000" placeholder="Hola, nos comunicamos de..."><?= esc(old('cuerpo')) ?></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar plantilla</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
