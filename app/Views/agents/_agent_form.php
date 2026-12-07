<?php

use App\Controllers\Agents\AiAgentsController;

$a       = $agent ?? [];
$prefix  = 'ag-' . ($a['id'] ?? 'new');
$horario = json_decode((string) ($a['horario_json'] ?? ''), true) ?: [];
$val     = static fn (string $field, string $default = '') => esc((string) ($a[$field] ?? old($field, $default)));
?>
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="<?= $prefix ?>-nombre">Nombre</label>
        <input type="text" class="form-control" id="<?= $prefix ?>-nombre" name="nombre" value="<?= $val('nombre') ?>" required minlength="2" maxlength="100" placeholder="Ej. Sofía — Ventas">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="<?= $prefix ?>-rol">Rol</label>
        <select class="form-select" id="<?= $prefix ?>-rol" name="rol">
            <?php foreach (AiAgentsController::ROLES as $key => $label): ?>
                <option value="<?= esc($key) ?>" <?= ($a['rol'] ?? 'mixto') === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label" for="<?= $prefix ?>-desc">Descuento máx. (%)</label>
        <input type="number" class="form-control" id="<?= $prefix ?>-desc" name="max_descuento_pct" value="<?= $val('max_descuento_pct', '0') ?>" min="0" max="100" step="0.5" required>
    </div>
    <div class="col-md-8">
        <label class="form-label" for="<?= $prefix ?>-objetivo">Objetivo</label>
        <input type="text" class="form-control" id="<?= $prefix ?>-objetivo" name="objetivo" value="<?= $val('objetivo') ?>" maxlength="255" placeholder="Ej. Calificar prospectos y agendar demos">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="<?= $prefix ?>-tono">Tono</label>
        <input type="text" class="form-control" id="<?= $prefix ?>-tono" name="tono" value="<?= $val('tono') ?>" maxlength="60" placeholder="Ej. Cercano y profesional">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="<?= $prefix ?>-provider">Proveedor LLM</label>
        <select class="form-select" id="<?= $prefix ?>-provider" name="provider">
            <?php foreach (AiAgentsController::PROVIDERS as $key => $label): ?>
                <option value="<?= esc($key) ?>" <?= ($a['provider'] ?? 'ollama') === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="<?= $prefix ?>-model">Modelo</label>
        <input type="text" class="form-control" id="<?= $prefix ?>-model" name="model" value="<?= $val('model', 'llama3.1') ?>" required maxlength="100" placeholder="Ej. llama3.1, gpt-4o-mini, gemini-1.5-flash">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="<?= $prefix ?>-key">API Key <a href="<?= site_url('agents/keys') ?>" class="small ms-1">Gestionar</a></label>
        <select class="form-select" id="<?= $prefix ?>-key" name="llm_key_id">
            <option value="">Por defecto (.env / Ollama)</option>
            <?php foreach ($llmKeys ?? [] as $k): ?>
                <option value="<?= (int) $k['id'] ?>" <?= (string) ($a['llm_key_id'] ?? '') === (string) $k['id'] ? 'selected' : '' ?>>
                    [<?= esc(strtoupper((string) $k['provider'])) ?>] <?= esc($k['nombre']) ?> (<?= esc($k['key_hint']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-12">
        <label class="form-label" for="<?= $prefix ?>-prompt">Instrucciones del agente</label>
        <textarea class="form-control" id="<?= $prefix ?>-prompt" name="system_prompt" rows="5" required minlength="10" maxlength="8000" placeholder="Eres el asistente de ventas de..."><?= $val('system_prompt') ?></textarea>
    </div>
    <div class="col-12">
        <label class="form-label mb-1">Horario de atención <span class="text-muted small">(vacío = 24/7)</span></label>
        <div class="d-flex flex-wrap align-items-center gap-3">
            <?php foreach (AiAgentsController::DAYS as $num => $label): ?>
                <div class="form-check form-check-inline m-0">
                    <input class="form-check-input" type="checkbox" id="<?= $prefix ?>-d<?= $num ?>" name="dias[]" value="<?= $num ?>" <?= in_array($num, $horario['dias'] ?? [1, 2, 3, 4, 5], true) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="<?= $prefix ?>-d<?= $num ?>"><?= esc($label) ?></label>
                </div>
            <?php endforeach; ?>
            <input type="time" class="form-control w-auto" name="desde" value="<?= esc($horario['desde'] ?? '') ?>" aria-label="Desde">
            <span class="text-muted">a</span>
            <input type="time" class="form-control w-auto" name="hasta" value="<?= esc($horario['hasta'] ?? '') ?>" aria-label="Hasta">
        </div>
    </div>
</div>
