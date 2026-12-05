<?php

use App\Controllers\Tickets;
use App\Libraries\QuoteService;

?>
<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Cotizaciones</h5>
        <a href="<?= site_url('quotes/new?prospect=' . $prospectId) ?>" class="btn btn-sm btn-outline-primary">Nueva</a>
    </div>
    <div class="card-body">
        <?php if ($quotes === []): ?>
            <p class="text-muted mb-0">Sin cotizaciones.</p>
        <?php else: ?>
            <ul class="list-group list-group-flush">
                <?php foreach ($quotes as $q): ?>
                    <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                        <a href="<?= site_url('quotes/' . (int) $q['id']) ?>">#<?= (int) $q['id'] ?> · <?= esc(number_format((float) $q['total'], 2, ',', '.')) ?> <?= esc($q['moneda']) ?></a>
                        <span>
                            <?= (int) $q['created_by_ai'] === 1 ? ui_badge('IA', 'info') : '' ?>
                            <?= ui_badge(ucfirst($q['estado']), QuoteService::COLORS[$q['estado']] ?? 'secondary') ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Tickets de soporte</h5>
        <a href="<?= site_url('tickets?prospect=' . $prospectId) ?>" class="btn btn-sm btn-outline-primary">Nuevo</a>
    </div>
    <div class="card-body">
        <?php if ($tickets === []): ?>
            <p class="text-muted mb-0">Sin tickets.</p>
        <?php else: ?>
            <ul class="list-group list-group-flush">
                <?php foreach ($tickets as $t): ?>
                    <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">
                        <a href="<?= site_url('tickets/' . (int) $t['id']) ?>" class="text-truncate"><?= esc($t['asunto']) ?></a>
                        <span class="text-nowrap">
                            <?= ui_badge(Tickets::LABELS[$t['prioridad']] ?? $t['prioridad'], Tickets::COLORS[$t['prioridad']] ?? 'secondary') ?>
                            <?= ui_badge(Tickets::LABELS[$t['estado']] ?? $t['estado'], Tickets::COLORS[$t['estado']] ?? 'secondary') ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
