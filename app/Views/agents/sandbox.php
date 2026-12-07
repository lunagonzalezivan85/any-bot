<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <h4 class="mb-1">Sandbox de agentes IA</h4>
    <p class="text-muted mb-0">Conversa con un agente usando tu catálogo y conocimiento reales. Nada se envía por WhatsApp.</p>
</div>

<?= $this->include('agents/_nav') ?>

<?php if ($agents === []): ?>
    <div class="card shadow-sm">
        <div class="card-body text-center py-5">
            <h5 class="mb-1">No hay agentes para probar</h5>
            <p class="text-muted mb-3">Crea un agente IA primero.</p>
            <a href="<?= site_url('agents') ?>" class="btn btn-primary">Ir a Agentes IA</a>
        </div>
    </div>
<?php else: ?>
    <div class="row g-3">
        <div class="col-lg-5">
            <form id="sandbox-form" method="post" action="<?= site_url('agents/sandbox') ?>" class="card shadow-sm">
                <?= csrf_field() ?>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="sb-agent">Agente</label>
                        <select class="form-select" id="sb-agent" name="ai_agent_id" required>
                            <?php foreach ($agents as $ag): ?>
                                <option value="<?= (int) $ag['id'] ?>" <?= (int) $ag['id'] === $agentId ? 'selected' : '' ?>>
                                    <?= esc($ag['nombre']) ?><?= (int) $ag['activo'] === 1 ? '' : ' (pausado)' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="sb-prompt">Mensaje del cliente</label>
                        <textarea class="form-control" id="sb-prompt" name="prompt_test" rows="4" required minlength="2" maxlength="2000" placeholder="Ej. ¿Cuánto cuesta el servicio X y tiene garantía?"><?= esc($prompt) ?></textarea>
                    </div>
                    <button type="submit" id="sandbox-submit" class="btn btn-primary w-100">
                        <i data-feather="send" class="icon-xs me-1"></i>
                        Enviar al agente
                    </button>
                </div>
            </form>
        </div>
        <div class="col-lg-7">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column gap-3" id="sandbox-thread" style="min-height: 280px; max-height: 520px; overflow-y: auto;">
                    <?php if ($result === null): ?>
                        <p class="text-muted mb-0" id="sandbox-empty">La respuesta del agente aparecerá aquí.</p>
                    <?php elseif (! $result['ok']): ?>
                        <div class="alert alert-warning mb-0"><?= esc($result['error']) ?></div>
                    <?php else: ?>
                        <div>
                            <div class="small text-muted mb-1">Cliente</div>
                            <div class="p-3 rounded bg-body-tertiary"><?= nl2br(esc($prompt)) ?></div>
                        </div>
                        <div>
                            <div class="small text-muted mb-1">Agente</div>
                            <div class="p-3 rounded bg-primary-subtle"><?= nl2br(esc((string) ($result['data']['reply_text'] ?? ''))) ?></div>
                        </div>
                        <?php if (! empty($result['data']['sources_used'])): ?>
                            <div class="small text-muted">
                                Fuentes:
                                <?php foreach ((array) $result['data']['sources_used'] as $src): ?>
                                    <?= ui_badge((string) $src, 'secondary') ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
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
    const form = document.getElementById('sandbox-form');
    const thread = document.getElementById('sandbox-thread');
    const promptEl = document.getElementById('sb-prompt');
    const btn = document.getElementById('sandbox-submit');
    if (!form || !thread || !promptEl || !btn) return;

    function appendBubble(label, text, boxClass) {
        const empty = document.getElementById('sandbox-empty');
        if (empty) empty.remove();
        const wrap = document.createElement('div');
        const hdr = document.createElement('div');
        hdr.className = 'small text-muted mb-1';
        hdr.textContent = label;
        const body = document.createElement('div');
        body.className = 'p-3 rounded ' + boxClass;
        body.style.whiteSpace = 'pre-wrap';
        body.textContent = text;
        wrap.append(hdr, body);
        thread.appendChild(wrap);
        thread.scrollTop = thread.scrollHeight;
        return wrap;
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        const prompt = promptEl.value.trim();
        if (prompt.length < 2) return;

        const formData = new FormData(form);
        appendBubble('Cliente', prompt, 'bg-body-tertiary');
        const loading = appendBubble('Agente', 'Pensando...', 'bg-primary-subtle opacity-75');
        promptEl.value = '';
        btn.disabled = true;

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData,
            });
            const json = await res.json().catch(() => ({ ok: false, error: 'Respuesta inválida del servidor' }));
            if (json.csrf && json.csrf.name && json.csrf.hash) {
                const csrfInput = form.querySelector('input[name="' + json.csrf.name + '"]');
                if (csrfInput) csrfInput.value = json.csrf.hash;
            }
            loading.remove();
            if (json.ok && json.data) {
                appendBubble('Agente', json.data.reply_text || '', 'bg-primary-subtle');
            } else {
                appendBubble('Error', json.error || 'No se pudo obtener respuesta del agente.', 'bg-warning-subtle');
            }
        } catch (err) {
            loading.remove();
            appendBubble('Error', 'Error de conexión con el servidor.', 'bg-danger-subtle');
        } finally {
            btn.disabled = false;
            promptEl.focus();
        }
    });
})();
</script>
<?= $this->endSection() ?>
