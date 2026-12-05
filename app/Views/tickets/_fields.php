<?php

use App\Controllers\Tickets;

$t      = $ticket ?? [];
$prefix = 'tk-' . ($t['id'] ?? 'new');
?>
<div class="row g-3">
    <div class="col-12">
        <label class="form-label" for="<?= $prefix ?>-asunto">Asunto</label>
        <input type="text" class="form-control" id="<?= $prefix ?>-asunto" name="asunto" value="<?= esc((string) ($t['asunto'] ?? old('asunto', '')), 'attr') ?>" required minlength="3" maxlength="200">
    </div>
    <div class="col-12">
        <label class="form-label" for="<?= $prefix ?>-desc">Descripción</label>
        <textarea class="form-control" id="<?= $prefix ?>-desc" name="descripcion" rows="4" maxlength="5000"><?= esc((string) ($t['descripcion'] ?? old('descripcion', ''))) ?></textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="<?= $prefix ?>-prio">Prioridad</label>
        <select class="form-select" id="<?= $prefix ?>-prio" name="prioridad">
            <?php foreach (Tickets::PRIORITIES as $pr): ?>
                <option value="<?= esc($pr, 'attr') ?>" <?= ($t['prioridad'] ?? 'media') === $pr ? 'selected' : '' ?>><?= esc(Tickets::LABELS[$pr]) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="<?= $prefix ?>-user">Responsable</label>
        <select class="form-select" id="<?= $prefix ?>-user" name="assigned_to">
            <option value="">Sin asignar</option>
            <?php foreach ($users as $u): ?>
                <option value="<?= (int) $u['id'] ?>" <?= (int) ($t['assigned_to'] ?? 0) === (int) $u['id'] ? 'selected' : '' ?>><?= esc($u['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>
