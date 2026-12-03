<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="mb-1">Configuración del Tenant</h4>
        <p class="text-muted mb-0">
            <?= esc($tenant['nombre'] ?? 'Mi Empresa') ?>
            &middot; Plan: <span class="badge bg-primary-subtle text-primary"><?= esc($usage['plan_nombre']) ?></span>
        </p>
    </div>
</div>

<?= $this->include('config/_tabs') ?>

<div class="row g-3">
    <div class="col-md-6 col-xl-3">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted">Agentes</span>
                        <i data-feather="users" class="text-primary"></i>
                    </div>
                    <h3 class="mb-1"><?= esc((string) $counts['agents']) ?></h3>
                    <p class="text-muted small mb-3">
                        Usuarios activos: <?= esc((string) $usage['active_count']) ?> / <?= esc((string) $usage['max_agentes']) ?>
                    </p>
                </div>
                <a href="<?= site_url('config/agents') ?>" class="btn btn-outline-primary btn-sm">Administrar agentes</a>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-xl-3">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted">Etiquetas</span>
                        <i data-feather="tag" class="text-info"></i>
                    </div>
                    <h3 class="mb-1"><?= esc((string) $counts['tags']) ?></h3>
                    <p class="text-muted small mb-3">Etiquetas libres para clasificar prospectos.</p>
                </div>
                <a href="<?= site_url('config/tags') ?>" class="btn btn-outline-primary btn-sm">Administrar etiquetas</a>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-xl-3">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted">Plantillas WhatsApp</span>
                        <i data-feather="message-square" class="text-success"></i>
                    </div>
                    <h3 class="mb-1"><?= esc((string) $counts['templates']) ?></h3>
                    <p class="text-muted small mb-3">Mensajes rápidos guardados para el equipo.</p>
                </div>
                <a href="<?= site_url('config/templates') ?>" class="btn btn-outline-primary btn-sm">Administrar plantillas</a>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-xl-3">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted">Directorios locales</span>
                        <i data-feather="globe" class="text-warning"></i>
                    </div>
                    <h3 class="mb-1"><?= esc((string) $counts['directories']) ?></h3>
                    <p class="text-muted small mb-3">Fuentes configurables para el buscador.</p>
                </div>
                <a href="<?= site_url('config/directories') ?>" class="btn btn-outline-primary btn-sm">Administrar directorios</a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
