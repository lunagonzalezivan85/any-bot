<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2">
    <div>
        <a href="<?= site_url('quotes') ?>" class="text-muted small">&larr; Cotizaciones</a>
        <h4 class="mb-1 mt-1">
            Cotización #<?= (int) $quote['id'] ?>
            <?= ui_badge(ucfirst($quote['estado']), \App\Libraries\QuoteService::COLORS[$quote['estado']] ?? 'secondary') ?>
            <?= (int) $quote['created_by_ai'] === 1 ? ui_badge('Creada por IA', 'info') : '' ?>
        </h4>
        <p class="text-muted mb-0">
            Para <a href="<?= site_url('prospects/show/' . (int) $quote['prospect_id']) ?>"><?= esc($prospect['nombre'] ?? '—') ?></a>
            · <?= ui_date($quote['created_at'] ?? null) ?>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <form method="post" action="<?= site_url('quotes/' . (int) $quote['id'] . '/send') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-success">
                <i data-feather="send" class="icon-xs me-1"></i>
                <?= $quote['estado'] === 'borrador' ? 'Enviar por WhatsApp' : 'Reenviar por WhatsApp' ?>
            </button>
        </form>
        <?php foreach ($next as $st): ?>
            <form method="post" action="<?= site_url('quotes/' . (int) $quote['id'] . '/estado') ?>"
                  <?= in_array($st, ['aceptada', 'pagada'], true) ? 'onsubmit="return confirm(\'El prospecto pasará a Ganado. ¿Continuar?\');"' : '' ?>>
                <?= csrf_field() ?>
                <input type="hidden" name="estado" value="<?= esc($st, 'attr') ?>">
                <button type="submit" class="btn btn-outline-primary">Marcar <?= esc($st) ?></button>
            </form>
        <?php endforeach; ?>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Producto</th>
                    <th class="text-end">Cantidad</th>
                    <th class="text-end">Precio</th>
                    <th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td>
                            <div class="fw-medium"><?= esc((string) $it['nombre']) ?></div>
                            <div class="text-muted small"><?= esc((string) ($it['sku'] ?? '')) ?></div>
                        </td>
                        <td class="text-end"><?= (int) $it['qty'] ?></td>
                        <td class="text-end text-nowrap"><?= esc(number_format((float) $it['precio'], 2, ',', '.')) ?> <?= esc($currency) ?></td>
                        <td class="text-end text-nowrap"><?= esc(number_format((float) $it['subtotal'], 2, ',', '.')) ?> <?= esc($currency) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <?php if ((float) $quote['descuento_pct'] > 0): ?>
                    <tr>
                        <td colspan="3" class="text-end text-muted">Descuento</td>
                        <td class="text-end"><?= esc((string) (float) $quote['descuento_pct']) ?> %</td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <th colspan="3" class="text-end">Total</th>
                    <th class="text-end text-nowrap"><?= esc(number_format((float) $quote['total'], 2, ',', '.')) ?> <?= esc($currency) ?></th>
                </tr>
            </tfoot>
        </table>
    </div>
    <?php if (! empty($quote['payment_url'])): ?>
        <div class="card-footer">
            Link de pago: <a href="<?= esc($quote['payment_url'], 'attr') ?>" target="_blank" rel="noopener noreferrer"><?= esc($quote['payment_url']) ?></a>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
