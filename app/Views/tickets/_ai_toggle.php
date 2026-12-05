<form method="post" action="<?= site_url('handoff/' . $prospectId . '/toggle') ?>" class="d-inline-flex align-items-center gap-2">
    <?= csrf_field() ?>
    <?php if ($paused): ?>
        <?= ui_badge('IA pausada · atiende una persona', 'warning') ?>
        <button type="submit" class="btn btn-sm btn-success" title="El agente IA volverá a responder los mensajes de este prospecto">
            <i data-feather="play" class="icon-xs me-1"></i>Reactivar IA
        </button>
    <?php else: ?>
        <?= ui_badge('IA activa', 'success') ?>
        <button type="submit" class="btn btn-sm btn-outline-warning" title="El agente IA deja de responder y tomas tú la conversación">
            <i data-feather="pause" class="icon-xs me-1"></i>Pausar IA
        </button>
    <?php endif; ?>
</form>
