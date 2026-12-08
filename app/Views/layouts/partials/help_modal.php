<?php
// Fuera de #app-layout: dentro del layout el modal quedaba detrás del fondo oscuro.
helper('ui');
$armHelp = ui_help(service('request')->getPath());
?>
<?php if ($armHelp !== null): ?>
<div class="modal fade" id="arm-help-modal" tabindex="-1" aria-labelledby="arm-help-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="arm-help-title">
                    <i data-feather="help-circle" class="icon-sm me-1"></i><?= esc($armHelp['titulo']) ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <h6 class="text-uppercase text-muted small mb-1">¿Para qué sirve?</h6>
                <p><?= esc($armHelp['para_que']) ?></p>
                <h6 class="text-uppercase text-muted small mb-1">Cómo se usa</h6>
                <ol class="ps-3 mb-0">
                    <?php foreach ($armHelp['pasos'] as $paso): ?>
                        <li class="mb-1"><?= esc($paso) ?></li>
                    <?php endforeach; ?>
                </ol>
                <?php if (! empty($armHelp['consejo'])): ?>
                    <div class="alert alert-info mt-3 mb-0 small"><strong>Consejo:</strong> <?= esc($armHelp['consejo']) ?></div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
