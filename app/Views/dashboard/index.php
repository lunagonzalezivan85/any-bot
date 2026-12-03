<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="mb-0">Dashboard</h4>
        <p class="text-muted mb-0 small">Resumen comercial y actividad del equipo</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= site_url('prospects/create') ?>" class="btn btn-outline-primary btn-sm">
            <i data-feather="user-plus" class="icon-xs me-1"></i> Nuevo prospecto
        </a>
        <a href="<?= site_url('search') ?>" class="btn btn-primary btn-sm">
            <i data-feather="search" class="icon-xs me-1"></i> Nueva búsqueda
        </a>
    </div>
</div>

<!-- Métricas principales -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted mb-1 small">Total prospectos</p>
                        <h3 class="mb-0"><?= esc((string) $metrics['totalProspects']) ?></h3>
                    </div>
                    <span class="badge bg-primary-subtle text-primary p-2 rounded">
                        <i data-feather="users"></i>
                    </span>
                </div>
                <a href="<?= site_url('prospects') ?>" class="small text-primary text-decoration-none d-inline-block mt-2">
                    Ver pipeline &rarr;
                </a>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted mb-1 small">Hallazgos pendientes</p>
                        <h3 class="mb-0"><?= esc((string) $metrics['pendingFindings']) ?></h3>
                    </div>
                    <span class="badge bg-warning-subtle text-warning p-2 rounded">
                        <i data-feather="inbox"></i>
                    </span>
                </div>
                <span class="small text-muted d-inline-block mt-2">
                    De <?= esc((string) $metrics['totalFindings']) ?> hallazgos totales
                </span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted mb-1 small">Mensajes WhatsApp</p>
                        <h3 class="mb-0"><?= esc((string) ($metrics['waSent'] + $metrics['waReceived'])) ?></h3>
                    </div>
                    <span class="badge bg-success-subtle text-success p-2 rounded">
                        <i data-feather="message-circle"></i>
                    </span>
                </div>
                <span class="small text-muted d-inline-block mt-2">
                    <?= esc((string) $metrics['waSent']) ?> enviados &middot; <?= esc((string) $metrics['waReceived']) ?> recibidos
                </span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted mb-1 small">Búsquedas del mes</p>
                        <h3 class="mb-0"><?= esc((string) $metrics['searchesMonth']) ?></h3>
                    </div>
                    <span class="badge bg-info-subtle text-info p-2 rounded">
                        <i data-feather="search"></i>
                    </span>
                </div>
                <a href="<?= site_url('findings') ?>" class="small text-primary text-decoration-none d-inline-block mt-2">
                    Ir a hallazgos &rarr;
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Embudo de conversión y Fuentes -->
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Embudo de conversión</h5>
                <span class="badge bg-secondary-subtle text-secondary">Pipeline</span>
            </div>
            <div class="card-body">
                <div id="arm-funnel-chart"></div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <?php foreach ($funnel as $stage => $count): ?>
                        <span class="badge bg-<?= esc(ui_stage_color($stage), 'attr') ?>-subtle text-<?= esc(ui_stage_color($stage), 'attr') ?>">
                            <?= esc($stage) ?>: <?= esc((string) $count) ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header">
                <h5 class="card-title mb-0">Fuentes que más convierten</h5>
            </div>
            <div class="card-body">
                <?php if ($topSources === []): ?>
                    <div class="text-center text-muted py-4">
                        <i data-feather="bar-chart-2" class="mb-2"></i>
                        <p class="mb-0">Aún no hay prospectos registrados por fuente.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Fuente</th>
                                    <th class="text-end">Prospectos</th>
                                    <th class="text-end">Ganados</th>
                                    <th class="text-end">Conversión</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topSources as $src): ?>
                                <tr>
                                    <td><?= esc($src['fuente']) ?></td>
                                    <td class="text-end"><?= esc((string) $src['total']) ?></td>
                                    <td class="text-end"><?= esc((string) $src['ganados']) ?></td>
                                    <td class="text-end">
                                        <span class="badge bg-success-subtle text-success">
                                            <?= esc(number_format((float) $src['tasa'], 1)) ?>%
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Actividad por agente y Actividad reciente -->
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header">
                <h5 class="card-title mb-0">Actividad por agente</h5>
            </div>
            <div class="card-body">
                <?php if ($agentSummary === []): ?>
                    <div class="text-center text-muted py-4">
                        <p class="mb-0">Sin actividad registrada aún.</p>
                    </div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($agentSummary as $ag): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span><?= esc($ag['agente']) ?></span>
                            <span class="badge bg-primary-subtle text-primary rounded-pill">
                                <?= esc((string) $ag['total']) ?>
                            </span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header">
                <h5 class="card-title mb-0">Actividad reciente</h5>
            </div>
            <div class="card-body">
                <?php if ($recentActivities === []): ?>
                    <div class="text-center text-muted py-4">
                        <i data-feather="activity" class="mb-2"></i>
                        <p class="mb-0">No hay actividades recientes en este tenant.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Agente</th>
                                    <th>Prospecto</th>
                                    <th>Tipo</th>
                                    <th>Detalle</th>
                                    <th>Fecha (UTC)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentActivities as $act): ?>
                                <tr>
                                    <td><?= esc($act['agent_nombre'] ?: 'Sistema') ?></td>
                                    <td>
                                        <?php if (! empty($act['prospect_id'])): ?>
                                            <a href="<?= site_url('prospects/show/' . (int) $act['prospect_id']) ?>">
                                                <?= esc($act['prospect_nombre'] ?: ('#' . (int) $act['prospect_id'])) ?>
                                            </a>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td><?= ui_badge((string) ($act['tipo'] ?? 'evento'), 'info') ?></td>
                                    <td class="text-muted small"><?= esc($act['detalle'] ?? '—') ?></td>
                                    <td class="small text-nowrap"><?= ui_date($act['created_at'] ?? null) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/libs/apexcharts/apexcharts.min.js') ?>"></script>
<script>
(function () {
    var funnelLabels = <?= json_encode(array_keys($funnel), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var funnelValues = <?= json_encode(array_values($funnel), JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    var chartEl = document.getElementById('arm-funnel-chart');
    if (chartEl && typeof ApexCharts !== 'undefined') {
        var isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        var options = {
            series: [{
                name: 'Prospectos',
                data: funnelValues
            }],
            chart: {
                type: 'bar',
                height: 290,
                toolbar: { show: false },
                background: 'transparent'
            },
            theme: {
                mode: isDark ? 'dark' : 'light'
            },
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    horizontal: true,
                    distributed: true,
                    barHeight: '72%',
                    isFunnel: true
                }
            },
            dataLabels: {
                enabled: true,
                formatter: function (val, opt) {
                    return opt.w.globals.labels[opt.dataPointIndex] + ': ' + val;
                },
                dropShadow: { enabled: false }
            },
            xaxis: {
                categories: funnelLabels
            },
            legend: { show: false }
        };
        new ApexCharts(chartEl, options).render();
    }

    function pollNotifications() {
        fetch('<?= site_url('notifications/unread') ?>', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (res) {
            if (!res || !res.ok || !res.data) { return; }
            var badge = document.getElementById('arm-notif-badge');
            if (!badge) { return; }
            var count = Number(res.data.count || 0);
            badge.textContent = String(count);
            if (count > 0) {
                badge.classList.remove('d-none');
            } else {
                badge.classList.add('d-none');
            }
        })
        .catch(function () {});
    }

    pollNotifications();
    setInterval(pollNotifications, 30000);
})();
</script>
<?= $this->endSection() ?>
