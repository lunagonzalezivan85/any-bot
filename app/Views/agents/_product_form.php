<?php
$p      = $product ?? [];
$prefix = 'pr-' . ($p['id'] ?? 'new');
$val    = static fn (string $field, string $default = '') => esc((string) ($p[$field] ?? old($field, $default)));
?>
<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label" for="<?= $prefix ?>-nombre">Nombre</label>
        <input type="text" class="form-control" id="<?= $prefix ?>-nombre" name="nombre" value="<?= $val('nombre') ?>" required minlength="2" maxlength="180">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="<?= $prefix ?>-sku">SKU <span class="text-muted small">(opcional)</span></label>
        <input type="text" class="form-control" id="<?= $prefix ?>-sku" name="sku" value="<?= $val('sku') ?>" maxlength="60" pattern="[A-Za-z0-9_\-]+">
    </div>
    <div class="col-12">
        <label class="form-label" for="<?= $prefix ?>-desc">Descripción</label>
        <textarea class="form-control" id="<?= $prefix ?>-desc" name="descripcion" rows="3" maxlength="5000"><?= $val('descripcion') ?></textarea>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="<?= $prefix ?>-precio">Precio</label>
        <input type="number" class="form-control" id="<?= $prefix ?>-precio" name="precio" value="<?= $val('precio', '0') ?>" min="0" step="0.01" required>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="<?= $prefix ?>-moneda">Moneda</label>
        <input type="text" class="form-control text-uppercase" id="<?= $prefix ?>-moneda" name="moneda" value="<?= $val('moneda', 'USD') ?>" required pattern="[A-Z]{3}" maxlength="3" title="Código ISO de 3 letras, ej. USD, ARS, MXN">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="<?= $prefix ?>-stock">Stock <span class="text-muted small">(vacío = no aplica)</span></label>
        <input type="number" class="form-control" id="<?= $prefix ?>-stock" name="stock" value="<?= $val('stock') ?>" step="1">
    </div>
    <div class="col-12">
        <label class="form-label" for="<?= $prefix ?>-url">Link de pago o agenda</label>
        <input type="url" class="form-control" id="<?= $prefix ?>-url" name="payment_url" value="<?= $val('payment_url') ?>" maxlength="500" placeholder="https://">
    </div>
</div>
