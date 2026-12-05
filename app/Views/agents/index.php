<?php

use App\Controllers\Agents\AiAgentsController;

?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="mb-1">Agentes IA</h4>
        <p class="text-muted mb-0">
            Tu fuerza de ventas y soporte autónoma por WhatsApp.
            <span class="ms-1"><?= ui_badge($usage['count'] . ' / ' . $usage['max'] . ' del plan', $usage['limit_reached'] ? 'warning' : 'secondary') ?></span>
        </p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevoAgente" <?= $usage['limit_reached'] ? 'disabled' : '' ?>>
        <i data-feather="plus" class="icon-xs me-1"></i>
        Nuevo agente IA
    </button>
</div>

<?= $this->include('agents/_nav') ?>

<?php if ($usage['limit_reached']): ?>
    <div class="alert alert-warning">Alcanzaste el límite de agentes IA de tu plan. Actualiza tu plan para crear más.</div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <?php if ($agents === []): ?>
            <div class="text-center py-5">
                <i data-feather="cpu" class="text-muted mb-2" style="width:40px;height:40px;"></i>
                <h5 class="mb-1">Aún no tienes agentes IA</h5>
                <p class="text-muted mb-0">Crea tu primer agente, cárgale catálogo y conocimiento, y pruébalo en el sandbox.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Agente</th>
                            <th>Rol</th>
                            <th>Modelo</th>
                            <th>Desc. máx.</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($agents as $ag): ?>
                            <tr>
                                <td>
                                    <div class="fw-medium"><?= esc($ag['nombre']) ?></div>
                                    <div class="text-muted small"><?= esc((string) $ag['objetivo']) ?></div>
                                </td>
                                <td><?= esc(AiAgentsController::ROLES[$ag['rol']] ?? $ag['rol']) ?></td>
                                <td class="text-muted small"><?= esc(AiAgentsController::PROVIDERS[$ag['provider']] ?? $ag['provider']) ?> · <?= esc($ag['model']) ?></td>
                                <td><?= esc(rtrim(rtrim((string) $ag['max_descuento_pct'], '0'), '.')) ?>%</td>
                                <td><?= (int) $ag['activo'] === 1 ? ui_badge('Activo', 'success') : ui_badge('Pausado', 'secondary') ?></td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= site_url('agents/sandbox?agent=' . (int) $ag['id']) ?>" class="btn btn-sm btn-outline-secondary me-1">Probar</a>
                                    <button type="button" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#modalEditarAgente<?= (int) $ag['id'] ?>">Editar</button>
                                    <form method="post" action="<?= site_url('agents/' . (int) $ag['id'] . '/toggle') ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm <?= (int) $ag['activo'] === 1 ? 'btn-outline-warning' : 'btn-outline-success' ?> me-1">
                                            <?= (int) $ag['activo'] === 1 ? 'Pausar' : 'Activar' ?>
                                        </button>
                                    </form>
                                    <form method="post" action="<?= site_url('agents/' . (int) $ag['id'] . '/delete') ?>" class="d-inline"
                                          onsubmit="return confirm('¿Eliminar este agente IA?');">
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

<?php foreach ($agents as $ag): ?>
    <div class="modal fade" id="modalEditarAgente<?= (int) $ag['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form method="post" action="<?= site_url('agents/' . (int) $ag['id']) ?>" class="modal-content">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Editar agente IA</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body"><?= $this->setData(['agent' => $ag])->include('agents/_agent_form') ?></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach; ?>

<div class="modal fade" id="modalNuevoAgente" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="post" action="<?= site_url('agents') ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Nuevo agente IA</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <?= $this->setData(['agent' => null])->include('agents/_agent_form') ?>
                <p class="text-muted small mt-3 mb-0">El agente se crea pausado. Pruébalo en el sandbox y actívalo cuando esté listo.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Crear agente</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
