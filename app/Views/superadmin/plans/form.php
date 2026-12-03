<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$isEdit = $plan !== null;
$action = $isEdit ? site_url('superadmin/plans/' . (int) $plan['id'] . '/update') : site_url('superadmin/plans');
$errors = session()->getFlashdata('errors') ?? [];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><?= esc($isEdit ? 'Editar Plan' : 'Nuevo Plan') ?></h4>
    <a href="<?= site_url('superadmin/plans') ?>" class="btn btn-outline-secondary">Volver</a>
</div>

<?= $this->include('superadmin/_nav', ['active' => 'plans']) ?>

<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <form action="<?= esc($action, 'attr') ?>" method="post">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre del plan</label>
                        <input type="text" id="nombre" name="nombre"
                               class="form-control <?= isset($errors['nombre']) ? 'is-invalid' : '' ?>"
                               value="<?= esc(old('nombre', $plan['nombre'] ?? '')) ?>" required>
                        <?php if (isset($errors['nombre'])): ?>
                            <div class="invalid-feedback"><?= esc($errors['nombre']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="max_busquedas_mes" class="form-label">Búsquedas por mes</label>
                            <input type="number" min="0" id="max_busquedas_mes" name="max_busquedas_mes"
                                   class="form-control <?= isset($errors['max_busquedas_mes']) ? 'is-invalid' : '' ?>"
                                   value="<?= esc((string) old('max_busquedas_mes', $plan['max_busquedas_mes'] ?? 50)) ?>" required>
                            <?php if (isset($errors['max_busquedas_mes'])): ?>
                                <div class="invalid-feedback"><?= esc($errors['max_busquedas_mes']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="max_prospectos" class="form-label">Máximo de prospectos</label>
                            <input type="number" min="0" id="max_prospectos" name="max_prospectos"
                                   class="form-control <?= isset($errors['max_prospectos']) ? 'is-invalid' : '' ?>"
                                   value="<?= esc((string) old('max_prospectos', $plan['max_prospectos'] ?? 500)) ?>" required>
                            <?php if (isset($errors['max_prospectos'])): ?>
                                <div class="invalid-feedback"><?= esc($errors['max_prospectos']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="max_agentes" class="form-label">Máximo de agentes</label>
                            <input type="number" min="0" id="max_agentes" name="max_agentes"
                                   class="form-control <?= isset($errors['max_agentes']) ? 'is-invalid' : '' ?>"
                                   value="<?= esc((string) old('max_agentes', $plan['max_agentes'] ?? 3)) ?>" required>
                            <?php if (isset($errors['max_agentes'])): ?>
                                <div class="invalid-feedback"><?= esc($errors['max_agentes']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="max_conv_wa_dia" class="form-label">Conversaciones WA por día</label>
                            <input type="number" min="0" id="max_conv_wa_dia" name="max_conv_wa_dia"
                                   class="form-control <?= isset($errors['max_conv_wa_dia']) ? 'is-invalid' : '' ?>"
                                   value="<?= esc((string) old('max_conv_wa_dia', $plan['max_conv_wa_dia'] ?? 30)) ?>" required>
                            <?php if (isset($errors['max_conv_wa_dia'])): ?>
                                <div class="invalid-feedback"><?= esc($errors['max_conv_wa_dia']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <?php $activo = (int) old('activo', $plan['activo'] ?? 1) === 1; ?>
                        <input class="form-check-input" type="checkbox" id="activo" name="activo" value="1" <?= $activo ? 'checked' : '' ?>>
                        <label class="form-check-label" for="activo">Plan activo</label>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a href="<?= site_url('superadmin/plans') ?>" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary"><?= esc($isEdit ? 'Guardar cambios' : 'Crear plan') ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
