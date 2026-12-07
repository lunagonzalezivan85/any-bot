<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$isEdit = $tenant !== null;
$action = $isEdit ? site_url('superadmin/tenants/' . (int) $tenant['id'] . '/update') : site_url('superadmin/tenants');
$errors = session()->getFlashdata('errors') ?? [];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><?= esc($isEdit ? 'Editar Tenant' : 'Nuevo Tenant') ?></h4>
    <a href="<?= site_url('superadmin/tenants') ?>" class="btn btn-outline-secondary">Volver</a>
</div>

<?= $this->include('superadmin/_nav', ['active' => 'tenants']) ?>

<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <form action="<?= esc($action, 'attr') ?>" method="post">
                    <?= csrf_field() ?>

                    <h6 class="text-muted text-uppercase mb-3">Datos de la empresa</h6>

                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre del tenant</label>
                        <input type="text" id="nombre" name="nombre"
                               class="form-control <?= isset($errors['nombre']) ? 'is-invalid' : '' ?>"
                               value="<?= esc(old('nombre', $tenant['nombre'] ?? '')) ?>" required>
                        <?php if (isset($errors['nombre'])): ?>
                            <div class="invalid-feedback"><?= esc($errors['nombre']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="plan_id" class="form-label">Plan</label>
                            <select id="plan_id" name="plan_id" class="form-select <?= isset($errors['plan_id']) ? 'is-invalid' : '' ?>" required>
                                <option value="">Seleccionar plan...</option>
                                <?php $selectedPlan = (string) old('plan_id', $tenant['plan_id'] ?? ''); ?>
                                <?php foreach ($plans as $plan): ?>
                                    <option value="<?= esc((string) $plan['id'], 'attr') ?>" <?= $selectedPlan === (string) $plan['id'] ? 'selected' : '' ?>>
                                        <?= esc($plan['nombre']) ?><?= ! $plan['activo'] ? ' (Inactivo)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['plan_id'])): ?>
                                <div class="invalid-feedback"><?= esc($errors['plan_id']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="pais" class="form-label">País</label>
                            <input type="text" id="pais" name="pais"
                                   class="form-control <?= isset($errors['pais']) ? 'is-invalid' : '' ?>"
                                   value="<?= esc(old('pais', $tenant['pais'] ?? 'AR')) ?>" required maxlength="2" placeholder="NI">
                            <div class="form-text">Código ISO de 2 letras (NI, AR, MX…). Define el prefijo telefónico de los hallazgos.</div>
                            <?php if (isset($errors['pais'])): ?>
                                <div class="invalid-feedback"><?= esc($errors['pais']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="estado" class="form-label">Estado</label>
                        <?php $selectedEstado = (string) old('estado', $tenant['estado'] ?? 'activo'); ?>
                        <select id="estado" name="estado" class="form-select <?= isset($errors['estado']) ? 'is-invalid' : '' ?>">
                            <option value="activo" <?= $selectedEstado === 'activo' ? 'selected' : '' ?>>Activo</option>
                            <option value="suspendido" <?= $selectedEstado === 'suspendido' ? 'selected' : '' ?>>Suspendido</option>
                        </select>
                        <?php if (isset($errors['estado'])): ?>
                            <div class="invalid-feedback"><?= esc($errors['estado']) ?></div>
                        <?php endif; ?>
                    </div>

                    <?php if (! $isEdit): ?>
                        <hr class="my-4">
                        <h6 class="text-muted text-uppercase mb-3">Usuario Administrador del Tenant</h6>

                        <div class="mb-3">
                            <label for="admin_nombre" class="form-label">Nombre completo</label>
                            <input type="text" id="admin_nombre" name="admin_nombre"
                                   class="form-control <?= isset($errors['admin_nombre']) ? 'is-invalid' : '' ?>"
                                   value="<?= esc(old('admin_nombre')) ?>" required>
                            <?php if (isset($errors['admin_nombre'])): ?>
                                <div class="invalid-feedback"><?= esc($errors['admin_nombre']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="admin_email" class="form-label">Email de acceso</label>
                            <input type="email" id="admin_email" name="admin_email"
                                   class="form-control <?= isset($errors['admin_email']) ? 'is-invalid' : '' ?>"
                                   value="<?= esc(old('admin_email')) ?>" required>
                            <?php if (isset($errors['admin_email'])): ?>
                                <div class="invalid-feedback"><?= esc($errors['admin_email']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="admin_password" class="form-label">Contraseña inicial</label>
                            <input type="password" id="admin_password" name="admin_password"
                                   class="form-control <?= isset($errors['admin_password']) ? 'is-invalid' : '' ?>"
                                   minlength="6" required>
                            <?php if (isset($errors['admin_password'])): ?>
                                <div class="invalid-feedback"><?= esc($errors['admin_password']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a href="<?= site_url('superadmin/tenants') ?>" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary"><?= esc($isEdit ? 'Guardar cambios' : 'Crear tenant') ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
