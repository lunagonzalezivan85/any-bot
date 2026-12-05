<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="mb-0">Bandeja de Hallazgos</h4>
        <p class="text-muted mb-0">Revisa los negocios encontrados y conviértelos en prospectos.</p>
    </div>
    <a href="<?= site_url('search') ?>" class="btn btn-primary btn-sm">
        <i data-feather="plus" class="me-1"></i> Nueva búsqueda
    </a>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="<?= site_url('findings') ?>" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="f_fuente" class="form-label">Fuente</label>
                <select name="fuente" id="f_fuente" class="form-select">
                    <option value="">Todas</option>
                    <?php foreach ($fuentes as $f): ?>
                        <option value="<?= esc((string) $f) ?>" <?= $filters['fuente'] === $f ? 'selected' : '' ?>>
                            <?= esc((string) $f) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="f_search" class="form-label">Búsqueda</label>
                <select name="search_id" id="f_search" class="form-select">
                    <option value="">Todas</option>
                    <?php foreach ($searches as $s): ?>
                        <option value="<?= esc((string) $s['id']) ?>" <?= (int) $filters['search_id'] === (int) $s['id'] ? 'selected' : '' ?>>
                            #<?= esc((string) $s['id']) ?> — <?= esc($s['rubro']) ?> (<?= esc($s['zona']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="f_conv" class="form-label">Estado</label>
                <select name="convertido" id="f_conv" class="form-select">
                    <option value="">Todos</option>
                    <option value="0" <?= $filters['convertido'] === '0' ? 'selected' : '' ?>>Pendiente</option>
                    <option value="1" <?= $filters['convertido'] === '1' ? 'selected' : '' ?>>Convertido</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary w-100">Filtrar</button>
                <a href="<?= site_url('findings') ?>" class="btn btn-outline-secondary">Limpiar</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <?php if (empty($findings)): ?>
            <div class="text-center py-5 text-muted">
                <i data-feather="inbox" class="mb-2"></i>
                <p class="mb-2">No hay hallazgos para los filtros seleccionados.</p>
                <a href="<?= site_url('search') ?>" class="btn btn-primary btn-sm">Lanzar una búsqueda</a>
            </div>
        <?php else: ?>
            <form method="post" action="<?= site_url('findings/convert') ?>" id="batch-convert-form">
                <?= csrf_field() ?>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="check-all-findings">
                        <label class="form-check-label" for="check-all-findings">Seleccionar todos</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i data-feather="user-plus" class="me-1"></i> Convertir seleccionados a prospecto
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 36px;"></th>
                                <th>Negocio</th>
                                <th>Teléfono / Web</th>
                                <th>Rating</th>
                                <th>Fuente</th>
                                <th>Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($findings as $row): ?>
                                <?php $isConverted = (int) ($row['convertido'] ?? 0) === 1; ?>
                                <tr>
                                    <td>
                                        <input class="form-check-input finding-check"
                                               type="checkbox"
                                               name="finding_ids[]"
                                               value="<?= esc((string) $row['id']) ?>">
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= esc($row['nombre']) ?></div>
                                        <?php if (! empty($row['direccion'])): ?>
                                            <div class="text-muted small"><?= esc($row['direccion']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div><?= esc($row['telefono'] ?: '—') ?></div>
                                        <?php if (! empty($row['web'])): ?>
                                            <a href="<?= ui_url($row['web']) ?>" target="_blank" rel="noopener" class="small">Sitio web</a>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($row['rating'] !== null): ?>
                                            <span class="fw-semibold"><?= esc((string) $row['rating']) ?></span>
                                            <span class="text-muted small">(<?= esc((string) ($row['num_resenas'] ?? 0)) ?>)</span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= ui_badge((string) $row['fuente'], 'info') ?></td>
                                    <td>
                                        <?= $isConverted ? ui_badge('Convertido', 'success') : ui_badge('Pendiente', 'warning') ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?= site_url('findings/' . (int) $row['id']) ?>"
                                               class="btn btn-outline-secondary btn-finding-detail"
                                               data-id="<?= esc((string) $row['id']) ?>">
                                                Detalle
                                            </a>
                                            <?php if (! $isConverted): ?>
                                                <button type="submit"
                                                        form="single-convert-form"
                                                        formaction="<?= site_url('findings/' . (int) $row['id'] . '/convert') ?>"
                                                        class="btn btn-outline-primary">
                                                    Convertir a prospecto
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </form>

            <form method="post" id="single-convert-form" class="d-none">
                <?= csrf_field() ?>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="findingDetailOffcanvas" aria-labelledby="findingDetailLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="findingDetailLabel">Detalle del hallazgo</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body" id="findingDetailBody">
        <p class="text-muted">Cargando...</p>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function () {
        var checkAll = document.getElementById('check-all-findings');
        if (checkAll) {
            checkAll.addEventListener('change', function () {
                document.querySelectorAll('.finding-check').forEach(function (cb) {
                    cb.checked = checkAll.checked;
                });
            });
        }

        var offcanvasEl = document.getElementById('findingDetailOffcanvas');
        var bodyEl = document.getElementById('findingDetailBody');
        if (!offcanvasEl || !bodyEl || typeof bootstrap === 'undefined') return;

        var bsOffcanvas = new bootstrap.Offcanvas(offcanvasEl);
        document.querySelectorAll('.btn-finding-detail').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                var url = btn.getAttribute('href');
                bodyEl.innerHTML = '<p class="text-muted">Cargando...</p>';
                bsOffcanvas.show();

                fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (!res.ok || !res.data) {
                            bodyEl.innerHTML = '<div class="alert alert-danger">No se pudo cargar el detalle.</div>';
                            return;
                        }
                        var d = res.data;
                        var sociales = Array.isArray(d.sociales_list) ? d.sociales_list : [];
                        var resenas = Array.isArray(d.resenas_list) ? d.resenas_list : [];
                        var esc = function (s) {
                            var div = document.createElement('div');
                            div.textContent = s == null ? '' : String(s);
                            return div.innerHTML;
                        };
                        // SEC-3: los enlaces vienen del scraping; solo http(s), nunca javascript:.
                        var safeUrl = function (s) { return /^https?:\/\//i.test(String(s || '')) ? esc(s) : '#'; };
                        var html = '<h5 class="mb-1">' + esc(d.nombre) + '</h5>'
                            + '<p class="text-muted small mb-3">' + esc(d.direccion || 'Sin dirección') + '</p>'
                            + '<ul class="list-group list-group-flush mb-3">'
                            + '<li class="list-group-item px-0"><strong>Teléfono:</strong> ' + esc(d.telefono || '—') + '</li>'
                            + '<li class="list-group-item px-0"><strong>Rating:</strong> ' + esc(d.rating ?? '—') + ' (' + esc(d.num_resenas ?? 0) + ' reseñas)</li>'
                            + '<li class="list-group-item px-0"><strong>Fuente:</strong> ' + esc(d.fuente) + '</li>'
                            + '</ul>';
                        if (sociales.length) {
                            html += '<h6>Redes sociales</h6><ul class="mb-3">';
                            sociales.forEach(function (link) {
                                html += '<li><a href="' + safeUrl(link) + '" target="_blank" rel="noopener">' + esc(link) + '</a></li>';
                            });
                            html += '</ul>';
                        }
                        if (resenas.length) {
                            html += '<h6>Reseñas destacadas</h6><div class="d-grid gap-2 mb-3">';
                            resenas.forEach(function (rv) {
                                var txt = typeof rv === 'string' ? rv : (rv.texto || rv.text || JSON.stringify(rv));
                                html += '<div class="p-2 rounded bg-body-tertiary small">' + esc(txt) + '</div>';
                            });
                            html += '</div>';
                        }
                        html += '<a href="' + esc(url) + '" class="btn btn-outline-primary btn-sm w-100">Abrir página completa</a>';
                        bodyEl.innerHTML = html;
                    })
                    .catch(function () {
                        bodyEl.innerHTML = '<div class="alert alert-danger">Error de conexión.</div>';
                    });
            });
        });
    })();
</script>
<?= $this->endSection() ?>
