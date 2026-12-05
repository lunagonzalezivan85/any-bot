<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="mb-1">Cotizaciones</h4>
        <p class="text-muted mb-0">Pedidos generados por tus agentes IA o por tu equipo. Al marcar una cotización como aceptada o pagada, el prospecto pasa a Ganado.</p>
    </div>
    <a href="<?= site_url('quotes/new') ?>" class="btn btn-primary">
        <i data-feather="plus" class="icon-xs me-1"></i>
        Nueva cotización
    </a>
</div>

<ul class="nav nav-pills mb-3 gap-2">
    <li class="nav-item">
        <a class="nav-link <?= $estado === '' ? 'active' : 'bg-body-tertiary text-body' ?>" href="<?= site_url('quotes') ?>">Todas</a>
    </li>
    <?php foreach ($states as $st): ?>
        <li class="nav-item">
            <a class="nav-link <?= $estado === $st ? 'active' : 'bg-body-tertiary text-body' ?>" href="<?= site_url('quotes?estado=' . $st) ?>"><?= esc(ucfirst($st)) ?></a>
        </li>
    <?php endforeach; ?>
</ul>

<div class="card shadow-sm">
    <div class="card-body">
        <?php if ($quotes === []): ?>
            <div class="text-center py-5">
                <i data-feather="file-text" class="text-muted mb-2" style="width:40px;height:40px;"></i>
                <h5 class="mb-1">Sin cotizaciones</h5>
                <p class="text-muted mb-0">Las cotizaciones aparecen aquí cuando un agente IA cotiza por WhatsApp o cuando creas una a mano.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Prospecto</th>
                            <th class="text-end">Ítems</th>
                            <th class="text-end">Total</th>
                            <th>Estado</th>
                            <th>Origen</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($quotes as $q): ?>
                            <tr>
                                <td><a href="<?= site_url('quotes/' . (int) $q['id']) ?>" class="fw-medium">#<?= (int) $q['id'] ?></a></td>
                                <td><?= esc($q['prospect_nombre']) ?></td>
                                <td class="text-end"><?= (int) $q['n_items'] ?></td>
                                <td class="text-end text-nowrap"><?= esc(number_format((float) $q['total'], 2, ',', '.')) ?> <?= esc($q['moneda']) ?></td>
                                <td><?= ui_badge(ucfirst($q['estado']), \App\Libraries\QuoteService::COLORS[$q['estado']] ?? 'secondary') ?></td>
                                <td><?= (int) $q['created_by_ai'] === 1 ? ui_badge('IA', 'info') : ui_badge('Equipo', 'light') ?></td>
                                <td class="text-muted text-nowrap"><?= ui_date($q['created_at'] ?? null) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
