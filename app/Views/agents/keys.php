<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= $this->include('agents/_nav') ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0">Gestor de API Keys LLM</h4>
        <small class="text-muted">Las claves se almacenan cifradas (AES-256-GCM) y nunca vuelven a mostrarse completas.</small>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-new-key">
        <i data-feather="plus" class="icon-xs me-1"></i> Nueva API Key
    </button>
</div>

<?php if (empty($keys)): ?>
    <div class="card shadow-sm">
        <div class="card-body text-center py-5">
            <i data-feather="key" class="text-muted mb-2" style="width:40px;height:40px;"></i>
            <h5 class="mb-1">Sin API Keys registradas</h5>
            <p class="text-muted mb-3">Agrega tus claves de OpenAI o Google Gemini para seleccionarlas en cada agente IA.</p>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-new-key">
                Agregar primera API Key
            </button>
        </div>
    </div>
<?php else: ?>
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Proveedor</th>
                            <th>Clave</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($keys as $k): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($k['nombre']) ?></td>
                            <td><span class="badge bg-info-subtle text-info text-uppercase"><?= esc($k['provider']) ?></span></td>
                            <td><code><?= esc($k['key_hint']) ?></code></td>
                            <td>
                                <?php if ((int) $k['activo'] === 1): ?>
                                    <span class="badge bg-success-subtle text-success">Activa</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary-subtle text-secondary">Inactiva</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <form method="post" action="<?= site_url('agents/keys/' . (int) $k['id'] . '/toggle') ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">
                                        <?= (int) $k['activo'] === 1 ? 'Desactivar' : 'Activar' ?>
                                    </button>
                                </form>
                                <form method="post" action="<?= site_url('agents/keys/' . (int) $k['id'] . '/delete') ?>" class="d-inline" onsubmit="return confirm('¿Eliminar esta API Key? Los agentes vinculados volverán a la clave por defecto.')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="modal fade" id="modal-new-key" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url('agents/keys') ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Agregar API Key LLM</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="key-nombre">Nombre identificativo</label>
                    <input type="text" class="form-control" id="key-nombre" name="nombre" required minlength="2" maxlength="80" placeholder="Ej. OpenAI Ventas Principal">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="key-provider">Proveedor</label>
                    <select class="form-select" id="key-provider" name="provider" required>
                        <?php foreach (\App\Controllers\Agents\LlmKeysController::PROVIDERS as $pKey => $pLabel): ?>
                            <option value="<?= esc($pKey) ?>"><?= esc($pLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label" for="key-secret">API Key</label>
                    <input type="password" class="form-control" id="key-secret" name="api_key" required minlength="8" maxlength="500" autocomplete="off" placeholder="sk-... / AIza...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar API Key</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
