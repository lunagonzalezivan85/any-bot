<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a href="<?= site_url('quotes') ?>" class="text-muted small">&larr; Cotizaciones</a>
    <h4 class="mb-1 mt-1">Nueva cotización</h4>
    <p class="text-muted mb-0">Indica cantidades de tu catálogo activo. Los precios y el total se calculan con los precios del catálogo.</p>
</div>

<?php if ($products === []): ?>
    <div class="alert alert-warning">
        No tienes productos activos. <a href="<?= site_url('catalog') ?>" class="alert-link">Agrega productos al catálogo</a> antes de cotizar.
    </div>
<?php else: ?>
    <form method="post" action="<?= site_url('quotes') ?>">
        <?= csrf_field() ?>
        <div class="card shadow-sm mb-3">
            <div class="card-body row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="q-prospect">Prospecto</label>
                    <select class="form-select" id="q-prospect" name="prospect_id" required>
                        <option value="">Selecciona…</option>
                        <?php foreach ($prospects as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= (int) old('prospect_id', $prospectId) === (int) $p['id'] ? 'selected' : '' ?>><?= esc($p['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="q-desc">Descuento (%)</label>
                    <input type="number" class="form-control" id="q-desc" name="descuento_pct" value="<?= esc(old('descuento_pct', '0'), 'attr') ?>" min="0" max="100" step="0.5">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="q-pay">Link de pago o agenda <span class="text-muted small">(opcional)</span></label>
                    <input type="url" class="form-control" id="q-pay" name="payment_url" value="<?= esc(old('payment_url', ''), 'attr') ?>" maxlength="500" placeholder="Se usa el del producto si lo dejas vacío">
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th class="text-end">Precio</th>
                            <th style="width:140px">Cantidad</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $pr): ?>
                            <tr>
                                <td>
                                    <label class="fw-medium mb-0" for="qty-<?= (int) $pr['id'] ?>"><?= esc($pr['nombre']) ?></label>
                                    <div class="text-muted small"><?= esc((string) $pr['sku']) ?></div>
                                </td>
                                <td class="text-end text-nowrap"><?= esc(number_format((float) $pr['precio'], 2, ',', '.')) ?> <?= esc($pr['moneda']) ?></td>
                                <td>
                                    <input type="number" class="form-control form-control-sm" id="qty-<?= (int) $pr['id'] ?>"
                                           name="qty[<?= (int) $pr['id'] ?>]" value="<?= esc((string) (old('qty')[$pr['id']] ?? 0), 'attr') ?>" min="0" max="1000" step="1">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Crear cotización</button>
    </form>
<?php endif; ?>
<?= $this->endSection() ?>
