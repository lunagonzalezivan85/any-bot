<?php
helper('ui');
$armHelp = ui_help(service('request')->getPath());
?>
<div class="topbar-custom">
    <div class="container-fluid">
        <div class="d-flex justify-content-between">
            <ul class="list-unstyled topnav-menu mb-0 d-flex align-items-center">
                <li>
                    <button class="button-toggle-menu nav-link">
                        <i data-feather="menu" class="noti-icon"></i>
                    </button>
                </li>
                <li class="d-none d-lg-block">
                    <h5 class="mb-0"><?= esc($pageTitle ?? 'Panel ARM') ?></h5>
                </li>
            </ul>

            <ul class="list-unstyled topnav-menu mb-0 d-flex align-items-center gap-1">
                <?php if ($armHelp !== null): ?>
                <li>
                    <button type="button" class="btn nav-link" data-bs-toggle="modal" data-bs-target="#arm-help-modal"
                            title="¿Para qué sirve esta pantalla?" aria-label="Ayuda: ¿para qué sirve esta pantalla?">
                        <i data-feather="help-circle" class="noti-icon"></i>
                    </button>
                </li>
                <?php endif; ?>
                <li>
                    <button type="button" class="btn nav-link" id="arm-theme-toggle" title="Cambiar tema claro/oscuro">
                        <i data-feather="moon" class="noti-icon" id="arm-theme-icon"></i>
                    </button>
                </li>

                <li class="dropdown notification-list topbar-dropdown">
                    <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#" role="button" aria-expanded="false">
                        <i data-feather="bell" class="noti-icon"></i>
                        <span class="badge bg-danger rounded-circle noti-icon-badge d-none" id="arm-notif-badge">0</span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end dropdown-lg p-0">
                        <div class="dropdown-item noti-title d-flex justify-content-between align-items-center">
                            <h5 class="m-0">Notificaciones</h5>
                            <button type="button" class="btn btn-link btn-sm p-0 d-none" id="arm-notif-readall">Marcar como leídas</button>
                        </div>
                        <div id="arm-notif-list" style="max-height: 360px; overflow-y: auto;">
                            <div class="p-3 text-center text-muted small">Sin notificaciones nuevas</div>
                        </div>
                    </div>
                </li>

                <li class="dropdown notification-list topbar-dropdown">
                    <a class="nav-link dropdown-toggle nav-user me-0" data-bs-toggle="dropdown" href="#" role="button" aria-expanded="false">
                        <span class="pro-user-name ms-1">
                            <?= esc(session()->get('nombre') ?? 'Usuario') ?> <i class="mdi mdi-chevron-down"></i>
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end profile-dropdown">
                        <div class="dropdown-header noti-title">
                            <h6 class="text-overflow m-0"><?= esc(session()->get('rol') ?? '') ?></h6>
                        </div>
                        <div class="dropdown-divider"></div>
                        <form method="post" action="<?= site_url('logout') ?>" class="m-0">
                            <?= csrf_field() ?>
                            <button type="submit" class="dropdown-item notify-item text-danger">
                                <i class="mdi mdi-logout fs-16 align-middle me-1"></i>
                                <span>Cerrar sesión</span>
                            </button>
                        </form>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</div>

<?php if (session()->get('tenant_id')): ?>
<script>
// H-3: lista de notificaciones no leídas (WhatsApp entrante y traspasos de la IA a una persona).
(function () {
    var unreadUrl = <?= json_encode(site_url('notifications/unread'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var readAllUrl = <?= json_encode(site_url('notifications/read-all'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var chatUrl = <?= json_encode(site_url('chat/prospect/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var csrf = { header: <?= json_encode(config('Security')->headerName, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, hash: <?= json_encode(csrf_hash(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> };
    var motivos = {
        solicitud_humano: 'pidió hablar con una persona',
        descuento_excede_limite: 'pidió un descuento mayor al permitido',
        precio_no_catalogo: 'consultó un precio fuera del catálogo',
        monedas_mixtas: 'cotización con monedas distintas',
        respuesta_invalida: 'la IA no pudo responder',
        decision_agente: 'la IA lo derivó'
    };

    function el(tag, cls, text) {
        var node = document.createElement(tag);
        if (cls) { node.className = cls; }
        if (text) { node.textContent = text; }
        return node;
    }

    function describe(n) {
        var p = n.payload || {};
        if (n.tipo === 'handoff') {
            return { title: 'La IA pasó un chat a una persona', body: (p.prospect_nombre || 'Prospecto') + ' · ' + (motivos[p.motivo] || p.motivo || ''), urgent: p.prioridad === 'alta', prospect: p.prospect_id };
        }
        if (n.tipo === 'wa_message') {
            return { title: 'WhatsApp de ' + (p.prospect_nombre || 'un prospecto'), body: p.preview || '', urgent: false, prospect: p.prospect_id };
        }
        return { title: n.tipo, body: '', urgent: false, prospect: p.prospect_id };
    }

    function render(data) {
        var count = Number(data.count || 0);
        var badge = document.getElementById('arm-notif-badge');
        var list = document.getElementById('arm-notif-list');
        badge.textContent = count > 99 ? '99+' : String(count);
        badge.classList.toggle('d-none', count === 0);
        document.getElementById('arm-notif-readall').classList.toggle('d-none', count === 0);

        list.replaceChildren();
        if (!data.items || data.items.length === 0) {
            list.appendChild(el('div', 'p-3 text-center text-muted small', 'Sin notificaciones nuevas'));
            return;
        }
        // Los traspasos a humano (prioridad alta) van primero.
        data.items.slice().sort(function (a, b) { return (b.tipo === 'handoff') - (a.tipo === 'handoff'); }).forEach(function (n) {
            var d = describe(n);
            var item = el('a', 'dropdown-item notify-item py-2 border-bottom text-wrap');
            var id = Number(d.prospect);
            item.href = id > 0 ? chatUrl + id : '#';
            var title = el('div', 'fw-semibold small' + (d.urgent ? ' text-danger' : ''), (d.urgent ? '● ' : '') + d.title);
            item.appendChild(title);
            if (d.body) { item.appendChild(el('div', 'text-muted small text-truncate', d.body)); }
            if (n.created_at) {
                item.appendChild(el('div', 'text-muted', new Date(n.created_at.replace(' ', 'T') + 'Z').toLocaleString('es')));
                item.lastChild.style.fontSize = '11px';
            }
            list.appendChild(item);
        });
    }

    function poll() {
        fetch(unreadUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (res) { if (res && res.ok && res.data) { render(res.data); } })
            .catch(function () {});
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('arm-notif-readall').addEventListener('click', function (e) {
            e.preventDefault();
            var headers = { 'X-Requested-With': 'XMLHttpRequest' };
            headers[csrf.header] = csrf.hash;
            // El token CSRF se regenera tras el POST: recargar deja los formularios con uno válido.
            fetch(readAllUrl, { method: 'POST', headers: headers }).finally(function () { location.reload(); });
        });
        poll();
        setInterval(poll, 30000);
    });
})();
</script>
<?php endif; ?>
