<?php use App\Controllers\Tickets; ?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a href="<?= site_url('tickets') ?>" class="text-muted small">&larr; Tickets</a>
    <h4 class="mb-1 mt-1">
        Ticket #<?= (int) $ticket['id'] ?>
        <?= ui_badge(Tickets::LABELS[$ticket['estado']] ?? $ticket['estado'], Tickets::COLORS[$ticket['estado']] ?? 'secondary') ?>
        <?= ui_badge('Prioridad ' . (Tickets::LABELS[$ticket['prioridad']] ?? $ticket['prioridad']), Tickets::COLORS[$ticket['prioridad']] ?? 'secondary') ?>
    </h4>
    <p class="text-muted mb-0">
        Cliente: <a href="<?= site_url('prospects/show/' . (int) $ticket['prospect_id']) ?>"><?= esc($prospect['nombre'] ?? '—') ?></a>
        · <a href="<?= site_url('chat/prospect/' . (int) $ticket['prospect_id']) ?>">Abrir chat</a>
        · Creado <?= ui_date($ticket['created_at'] ?? null) ?>
    </p>
</div>

<div class="card shadow-sm">
    <form method="post" action="<?= site_url('tickets/' . (int) $ticket['id']) ?>" class="card-body">
        <?= csrf_field() ?>
        <?= $this->include('tickets/_fields') ?>
        <div class="row g-3 mt-0">
            <div class="col-md-6">
                <label class="form-label" for="tk-estado">Estado</label>
                <select class="form-select" id="tk-estado" name="estado">
                    <?php foreach (Tickets::STATES as $st): ?>
                        <option value="<?= esc($st, 'attr') ?>" <?= $ticket['estado'] === $st ? 'selected' : '' ?>><?= esc(Tickets::LABELS[$st]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-primary mt-3">Guardar cambios</button>
    </form>
</div>
<?= $this->endSection() ?>
