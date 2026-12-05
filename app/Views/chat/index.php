<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$sessionState = $waSession['estado'] ?? 'disconnected';
$sessionColor = match ($sessionState) {
    'connected' => 'success',
    'qr'        => 'warning',
    default     => 'secondary',
};
$sessionLabel = match ($sessionState) {
    'connected' => 'Conectado',
    'qr'        => 'Esperando QR',
    default     => 'Desconectado',
};
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <h4 class="mb-0">WhatsApp 1-a-1</h4>
        <?= ui_badge($sessionLabel, $sessionColor) ?>
        <?php if (! empty($unreadCount)): ?>
            <span class="badge bg-danger rounded-pill"><?= esc((string) $unreadCount) ?> sin leer</span>
        <?php endif; ?>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if ($isTenantAdmin): ?>
            <?php if ($sessionState === 'connected'): ?>
                <form method="post" action="<?= site_url('chat/session/logout') ?>" onsubmit="return confirm('¿Desvincular la sesión de WhatsApp de este tenant?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i data-feather="log-out" class="icon-xs me-1"></i>Desconectar
                    </button>
                </form>
            <?php else: ?>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#waQrModal" id="btn-open-qr">
                    <i data-feather="maximize" class="icon-xs me-1"></i>Vincular QR
                </button>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php if (! empty($waSession['offline'])): ?>
    <div class="alert alert-warning d-flex align-items-center gap-2" role="alert">
        <i data-feather="wifi-off" class="flex-shrink-0"></i>
        <div>
            <strong>Servicio de WhatsApp desconectado:</strong> el microservicio Node no responde en este momento. Puedes revisar el historial, pero el envío y la vinculación QR requieren que el servicio esté encendido.
        </div>
    </div>
<?php endif; ?>

<div class="row g-3">
    <!-- Bandeja de conversaciones -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <form method="get" action="<?= site_url($activeProspect ? 'chat/prospect/' . $activeProspect['id'] : 'chat') ?>">
                    <div class="input-group input-group-sm">
                        <input type="text" name="q" class="form-control" placeholder="Buscar prospecto o teléfono..." value="<?= esc($q ?? '', 'attr') ?>">
                        <button type="submit" class="btn btn-outline-secondary">Buscar</button>
                    </div>
                </form>
            </div>
            <div class="list-group list-group-flush overflow-auto" style="max-height: 68vh;">
                <?php if ($conversations === []): ?>
                    <div class="p-4 text-center text-muted">
                        <i data-feather="users" class="mb-2"></i>
                        <p class="mb-2">No hay prospectos disponibles para chatear.</p>
                        <a href="<?= site_url('prospects') ?>" class="btn btn-sm btn-outline-primary">Ir a Prospectos</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($conversations as $conv): ?>
                        <?php
                        $isActive = $activeProspect && (int) $activeProspect['id'] === (int) $conv['id'];
                        $last     = $conv['last_message'] ?? null;
                        $waValid  = (int) ($conv['wa_valid'] ?? 1) === 1;
                        ?>
                        <a href="<?= site_url('chat/prospect/' . $conv['id']) ?>"
                           class="list-group-item list-group-item-action <?= $isActive ? 'bg-primary-subtle' : '' ?>">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="fw-semibold text-truncate"><?= esc($conv['nombre']) ?></div>
                                <?php if ($last): ?>
                                    <small class="text-muted text-nowrap"><?= ui_date($last['created_at'] ?? null, 'd/m H:i') ?></small>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-1 gap-2">
                                <small class="text-muted text-truncate">
                                    <?php if ($last): ?>
                                        <?= ($last['direccion'] ?? '') === 'out' ? 'Tú: ' : '' ?><?= esc(mb_strimwidth((string) ($last['cuerpo'] ?? ''), 0, 42, '...')) ?>
                                    <?php else: ?>
                                        <?= esc($conv['telefono'] ?: 'Sin teléfono') ?>
                                    <?php endif; ?>
                                </small>
                                <?php if (! $waValid): ?>
                                    <?= ui_badge('Sin WA', 'danger') ?>
                                <?php endif; ?>
                                <?php if ((int) ($conv['ai_paused'] ?? 0) === 1): ?>
                                    <?= ui_badge('IA pausada', 'warning') ?>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Panel de chat 1-a-1 -->
    <div class="col-lg-8">
        <?php if ($activeProspect === null): ?>
            <div class="card h-100">
                <div class="card-body d-flex flex-column align-items-center justify-content-center text-center py-5">
                    <i data-feather="message-circle" class="text-primary mb-3" style="width: 48px; height: 48px;"></i>
                    <h5>Selecciona un prospecto</h5>
                    <p class="text-muted mb-3">Elige una conversación de la izquierda para ver el historial y enviar mensajes 1-a-1 por WhatsApp.</p>
                    <a href="<?= site_url('prospects') ?>" class="btn btn-outline-primary btn-sm">Ver todos los prospectos</a>
                </div>
            </div>
        <?php else: ?>
            <?php
            $canSend = (int) ($activeProspect['wa_valid'] ?? 0) === 1
                && trim((string) ($activeProspect['telefono'] ?? '')) !== '';
            ?>
            <div class="card h-100 d-flex flex-column">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h5 class="mb-0"><?= esc($activeProspect['nombre']) ?></h5>
                        <small class="text-muted">
                            <?= esc($activeProspect['telefono'] ?: 'Sin teléfono') ?>
                            · <?= ui_badge($activeProspect['etapa'] ?? 'Nuevo', ui_stage_color($activeProspect['etapa'] ?? 'Nuevo')) ?>
                            <?php if ((int) ($activeProspect['wa_valid'] ?? 0) !== 1): ?>
                                · <?= ui_badge('Número sin WhatsApp', 'danger') ?>
                            <?php endif; ?>
                        </small>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <?= view_cell('App\Cells\SalesCells::aiToggle', ['prospect' => $activeProspect]) ?>
                        <a href="<?= site_url('prospects/show/' . $activeProspect['id']) ?>" class="btn btn-outline-secondary btn-sm">
                            Ver ficha
                        </a>
                    </div>
                </div>

                <div class="card-body overflow-auto flex-grow-1" id="chat-messages" style="max-height: 50vh; min-height: 300px;">
                    <?php if ($messages === []): ?>
                        <div class="text-center text-muted py-5">
                            <p class="mb-0">Aún no hay mensajes registrados con este prospecto.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $m): ?>
                            <?php $isOut = ($m['direccion'] ?? 'out') === 'out'; ?>
                            <div class="d-flex <?= $isOut ? 'justify-content-end' : 'justify-content-start' ?> mb-2">
                                <div class="<?= $isOut ? 'bg-primary-subtle' : 'bg-body-secondary' ?> rounded-3 px-3 py-2" style="max-width: 75%;">
                                    <?php if (($m['tipo'] ?? 'text') !== 'text'): ?>
                                        <div class="mb-1"><?= ui_badge(strtoupper((string) $m['tipo']), 'info') ?></div>
                                    <?php endif; ?>
                                    <div class="text-break"><?= nl2br(esc((string) ($m['cuerpo'] ?? ''))) ?></div>
                                    <div class="text-end mt-1">
                                        <small class="text-muted">
                                            <?= ui_date($m['created_at'] ?? null, 'd/m H:i') ?>
                                            <?php if ($isOut && ! empty($m['estado'])): ?>
                                                · <?= esc($m['estado']) ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="card-footer">
                    <?php if ((int) ($activeProspect['wa_valid'] ?? 0) !== 1): ?>
                        <div class="alert alert-danger mb-0" role="alert">
                            Este prospecto no tiene WhatsApp válido (<code>wa_valid = 0</code>). El chat está deshabilitado.
                        </div>
                    <?php elseif (trim((string) ($activeProspect['telefono'] ?? '')) === ''): ?>
                        <div class="alert alert-warning mb-0" role="alert">
                            El prospecto no tiene un número de teléfono registrado. Edita su ficha para habilitar el chat.
                        </div>
                    <?php else: ?>
                        <form method="post" action="<?= site_url('chat/send') ?>" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="prospect_id" value="<?= esc((string) $activeProspect['id'], 'attr') ?>">

                            <div class="row g-2 mb-2">
                                <?php if ($templates !== []): ?>
                                    <div class="col-md-6">
                                        <select id="wa-template-select" class="form-select form-select-sm" aria-label="Plantilla de mensaje">
                                            <option value="">Insertar plantilla...</option>
                                            <?php foreach ($templates as $tpl): ?>
                                                <option value="<?= esc((string) $tpl['id'], 'attr') ?>" data-body="<?= esc((string) $tpl['cuerpo'], 'attr') ?>">
                                                    <?= esc($tpl['nombre']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>
                                <div class="col-md-3">
                                    <select name="tipo" id="wa-msg-tipo" class="form-select form-select-sm" aria-label="Tipo de mensaje">
                                        <option value="text">Texto</option>
                                        <option value="image">Imagen</option>
                                        <option value="document">Documento</option>
                                    </select>
                                </div>
                                <div class="col-md-3 d-none" id="wa-media-wrapper">
                                    <input type="file" name="media" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx">
                                </div>
                            </div>

                            <div class="input-group">
                                <textarea name="body" id="wa-message-body" class="form-control" rows="2" placeholder="Escribe un mensaje 1-a-1..."></textarea>
                                <button type="submit" class="btn btn-primary">
                                    <i data-feather="send" class="icon-xs me-1"></i>Enviar
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($isTenantAdmin): ?>
<div class="modal fade" id="waQrModal" tabindex="-1" aria-labelledby="waQrModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="waQrModalLabel">Vincular WhatsApp por QR</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body text-center" id="wa-qr-body">
                <?php if (! empty($waSession['qr'])): ?>
                    <img src="<?= esc((string) $waSession['qr'], 'attr') ?>" alt="Código QR de WhatsApp" class="img-fluid rounded border p-2 mb-2" style="max-width: 260px;">
                    <p class="text-muted small mb-0">Escanea este código desde WhatsApp &rarr; Dispositivos vinculados.</p>
                <?php elseif (! empty($waSession['offline'])): ?>
                    <p class="text-danger mb-0">El servicio de WhatsApp no está en línea. Enciende el microservicio Node para generar el código QR.</p>
                <?php else: ?>
                    <p class="text-muted mb-0">Esperando código QR del servicio de WhatsApp...</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var msgBox = document.getElementById('chat-messages');
    if (msgBox) {
        msgBox.scrollTop = msgBox.scrollHeight;
    }

    var tplSelect = document.getElementById('wa-template-select');
    var bodyInput = document.getElementById('wa-message-body');
    if (tplSelect && bodyInput) {
        tplSelect.addEventListener('change', function () {
            var opt = tplSelect.options[tplSelect.selectedIndex];
            var text = opt ? opt.getAttribute('data-body') : '';
            if (text) {
                bodyInput.value = text;
                bodyInput.focus();
            }
        });
    }

    var tipoSelect = document.getElementById('wa-msg-tipo');
    var mediaWrap = document.getElementById('wa-media-wrapper');
    if (tipoSelect && mediaWrap) {
        tipoSelect.addEventListener('change', function () {
            mediaWrap.classList.toggle('d-none', tipoSelect.value === 'text');
        });
    }

    var qrModal = document.getElementById('waQrModal');
    if (qrModal) {
        qrModal.addEventListener('shown.bs.modal', function () {
            fetch('<?= site_url('chat/session/status') ?>', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                var container = document.getElementById('wa-qr-body');
                if (!container || !res || !res.data) return;
                if (res.data.estado === 'connected') {
                    container.innerHTML = '<div class="alert alert-success mb-0">WhatsApp conectado correctamente. Recarga la página.</div>';
                } else if (res.data.qr) {
                    var img = document.createElement('img');
                    img.src = res.data.qr;
                    img.alt = 'Código QR de WhatsApp';
                    img.className = 'img-fluid rounded border p-2 mb-2';
                    img.style.maxWidth = '260px';
                    var p = document.createElement('p');
                    p.className = 'text-muted small mb-0';
                    p.textContent = 'Escanea este código desde WhatsApp → Dispositivos vinculados.';
                    container.innerHTML = '';
                    container.appendChild(img);
                    container.appendChild(p);
                }
            })
            .catch(function () {});
        });
    }
})();
</script>
<?= $this->endSection() ?>
