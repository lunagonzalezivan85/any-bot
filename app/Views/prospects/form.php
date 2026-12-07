<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $isEdit = $prospect !== null; ?>
<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-6">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h4 class="mb-0"><?= $isEdit ? 'Editar prospecto' : 'Nuevo prospecto' ?></h4>
            <a href="<?= $isEdit ? site_url('prospects/show/' . $prospect['id']) : site_url('prospects') ?>" class="btn btn-outline-secondary btn-sm">Volver</a>
        </div>

        <div class="card">
            <div class="card-body">
                <form method="post" action="<?= $isEdit ? site_url('prospects/update/' . $prospect['id']) : site_url('prospects/store') ?>">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label" for="nombre">Nombre <span class="text-danger">*</span></label>
                        <input type="text" id="nombre" name="nombre" class="form-control" required maxlength="180"
                               value="<?= esc(old('nombre', $prospect['nombre'] ?? '')) ?>">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="telefono">Teléfono (WhatsApp)</label>
                            <input type="text" id="telefono" name="telefono" class="form-control" maxlength="30"
                                   placeholder="Local (8956 7142) o con +país"
                                   value="<?= esc(old('telefono', $prospect['telefono'] ?? '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="email">Email</label>
                            <input type="email" id="email" name="email" class="form-control" maxlength="150"
                                   value="<?= esc(old('email', $prospect['email'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="etapa">Etapa</label>
                            <?php $currentStage = old('etapa', $prospect['etapa'] ?? 'Nuevo'); ?>
                            <select id="etapa" name="etapa" class="form-select">
                                <?php foreach ($stages as $s): ?>
                                    <option value="<?= esc($s, 'attr') ?>" <?= $currentStage === $s ? 'selected' : '' ?>><?= esc($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="assigned_to">Agente asignado</label>
                            <?php $currentAgent = (string) old('assigned_to', $prospect['assigned_to'] ?? ''); ?>
                            <select id="assigned_to" name="assigned_to" class="form-select">
                                <option value="">Sin asignar</option>
                                <?php foreach ($agents as $ag): ?>
                                    <option value="<?= esc((string) $ag['id'], 'attr') ?>" <?= $currentAgent === (string) $ag['id'] ? 'selected' : '' ?>>
                                        <?= esc($ag['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="rubro">Rubro</label>
                            <input type="text" id="rubro" name="rubro" class="form-control" maxlength="120"
                                   value="<?= esc(old('rubro', $prospect['rubro'] ?? '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="zona">Zona</label>
                            <input type="text" id="zona" name="zona" class="form-control" maxlength="150"
                                   value="<?= esc(old('zona', $prospect['zona'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="web">Sitio web</label>
                            <input type="text" id="web" name="web" class="form-control" maxlength="255"
                                   value="<?= esc(old('web', $prospect['web'] ?? '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="fuente">Fuente</label>
                            <input type="text" id="fuente" name="fuente" class="form-control" maxlength="60"
                                   value="<?= esc(old('fuente', $prospect['fuente'] ?? 'Manual')) ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="direccion">Dirección</label>
                        <input type="text" id="direccion" name="direccion" class="form-control" maxlength="255"
                               value="<?= esc(old('direccion', $prospect['direccion'] ?? '')) ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="notas">Notas</label>
                        <textarea id="notas" name="notas" rows="3" class="form-control"><?= esc(old('notas', $prospect['notas'] ?? '')) ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="<?= $isEdit ? site_url('prospects/show/' . $prospect['id']) : site_url('prospects') ?>" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Guardar cambios' : 'Crear prospecto' ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
