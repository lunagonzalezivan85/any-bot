<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h4 class="mb-1"><?= esc($prospect['nombre']) ?></h4>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <?= ui_badge($prospect['etapa'], ui_stage_color($prospect['etapa'])) ?>
            <?php foreach ($assignedTags as $tag): ?>
                <?= ui_badge($tag['nombre'], $tag['color'] ?: 'primary') ?>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= site_url('prospects') ?>" class="btn btn-outline-secondary">Volver</a>
        <a href="<?= site_url('prospects/edit/' . $prospect['id']) ?>" class="btn btn-outline-primary">Editar</a>
        <form method="post" action="<?= site_url('prospects/delete/' . $prospect['id']) ?>" onsubmit="return confirm('¿Eliminar este prospecto? Su chat queda archivado y no se le podrán enviar más mensajes.');">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-danger">Eliminar</button>
        </form>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header"><h5 class="card-title mb-0">Ficha del prospecto</h5></div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4 text-muted">Teléfono</dt>
                    <dd class="col-sm-8"><?= esc($prospect['telefono'] ?: '—') ?></dd>
                    <dt class="col-sm-4 text-muted">Email</dt>
                    <dd class="col-sm-8"><?= esc($prospect['email'] ?: '—') ?></dd>
                    <dt class="col-sm-4 text-muted">Sitio web</dt>
                    <dd class="col-sm-8"><?= esc($prospect['web'] ?: '—') ?></dd>
                    <dt class="col-sm-4 text-muted">Dirección</dt>
                    <dd class="col-sm-8"><?= esc($prospect['direccion'] ?: '—') ?></dd>
                    <dt class="col-sm-4 text-muted">Rubro / Zona</dt>
                    <dd class="col-sm-8"><?= esc(trim(($prospect['rubro'] ?? '') . ' ' . (! empty($prospect['zona']) ? '· ' . $prospect['zona'] : '')) ?: '—') ?></dd>
                    <dt class="col-sm-4 text-muted">Fuente</dt>
                    <dd class="col-sm-8"><?= esc($prospect['fuente'] ?: '—') ?></dd>
                    <dt class="col-sm-4 text-muted">Agente</dt>
                    <dd class="col-sm-8"><?= esc(! empty($prospect['assigned_to']) && isset($agentMap[$prospect['assigned_to']]) ? $agentMap[$prospect['assigned_to']] : 'Sin asignar') ?></dd>
                    <dt class="col-sm-4 text-muted">Notas</dt>
                    <dd class="col-sm-8 mb-0"><?= nl2br(esc($prospect['notas'] ?: '—')) ?></dd>
                </dl>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h5 class="card-title mb-0">Etapa y responsable</h5></div>
            <div class="card-body">
                <form method="post" action="<?= site_url('prospects/stage/' . $prospect['id']) ?>" class="mb-3">
                    <?= csrf_field() ?>
                    <label class="form-label" for="etapa">Cambiar etapa</label>
                    <div class="input-group">
                        <select id="etapa" name="etapa" class="form-select">
                            <?php foreach ($stages as $s): ?>
                                <option value="<?= esc($s, 'attr') ?>" <?= $prospect['etapa'] === $s ? 'selected' : '' ?>><?= esc($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-primary">Actualizar</button>
                    </div>
                </form>

                <form method="post" action="<?= site_url('prospects/assign/' . $prospect['id']) ?>">
                    <?= csrf_field() ?>
                    <label class="form-label" for="assigned_to">Asignar agente</label>
                    <div class="input-group">
                        <select id="assigned_to" name="assigned_to" class="form-select">
                            <option value="">Sin asignar</option>
                            <?php foreach ($agents as $ag): ?>
                                <option value="<?= esc((string) $ag['id'], 'attr') ?>" <?= (string) ($prospect['assigned_to'] ?? '') === (string) $ag['id'] ? 'selected' : '' ?>>
                                    <?= esc($ag['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-outline-primary">Asignar</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h5 class="card-title mb-0">Etiquetas</h5></div>
            <div class="card-body">
                <?php if ($allTags === []): ?>
                    <p class="text-muted small mb-0">No hay etiquetas creadas en el tenant.</p>
                <?php else: ?>
                    <form method="post" action="<?= site_url('prospects/tags/' . $prospect['id']) ?>">
                        <?= csrf_field() ?>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <?php foreach ($allTags as $tag): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="tag_ids[]"
                                           id="tag_<?= (int) $tag['id'] ?>" value="<?= (int) $tag['id'] ?>"
                                           <?= in_array((int) $tag['id'], $assignedTagIds, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="tag_<?= (int) $tag['id'] ?>">
                                        <?= ui_badge($tag['nombre'], $tag['color'] ?: 'primary') ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="btn btn-sm btn-outline-primary">Guardar etiquetas</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <?= view_cell('App\Cells\SalesCells::prospectPanel', ['prospectId' => (int) $prospect['id']]) ?>

        <div class="card mb-3">
            <div class="card-header"><h5 class="card-title mb-0">Agregar nota</h5></div>
            <div class="card-body">
                <form method="post" action="<?= site_url('prospects/note/' . $prospect['id']) ?>">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <textarea name="detalle" rows="2" class="form-control" required maxlength="2000" placeholder="Escribe una nota de seguimiento..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Guardar nota</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h5 class="card-title mb-0">Historial de actividad</h5></div>
            <div class="card-body">
                <?php if ($activities === []): ?>
                    <p class="text-muted mb-0">Sin actividades registradas.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($activities as $act): ?>
                            <li class="list-group-item px-0">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge bg-light text-dark text-uppercase"><?= esc($act['tipo']) ?></span>
                                    <small class="text-muted"><?= ui_date($act['created_at'] ?? null) ?></small>
                                </div>
                                <p class="mb-1 mt-1"><?= esc($act['detalle'] ?? '') ?></p>
                                <?php if (! empty($act['user_id']) && isset($userMap[$act['user_id']])): ?>
                                    <small class="text-muted">Por: <?= esc($userMap[$act['user_id']]) ?></small>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
