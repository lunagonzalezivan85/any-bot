<?php
$tipoLabels = ['faq' => 'FAQ', 'doc' => 'Texto', 'pdf' => 'PDF', 'url' => 'Web'];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <h4 class="mb-1">Conocimiento</h4>
    <p class="text-muted mb-0">Lo que tus agentes IA saben de tu negocio: preguntas frecuentes, políticas y documentos. Nunca se comparte con otros tenants.</p>
</div>

<?= $this->include('agents/_nav') ?>

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <form method="post" action="<?= site_url('knowledge') ?>" class="card shadow-sm h-100">
            <?= csrf_field() ?>
            <div class="card-body">
                <h5 class="card-title mb-3"><i data-feather="edit-3" class="icon-xs me-1"></i> FAQ o texto</h5>
                <select class="form-select mb-2" name="tipo" aria-label="Tipo">
                    <option value="faq">Pregunta frecuente</option>
                    <option value="doc">Texto libre (políticas, garantía, envíos…)</option>
                </select>
                <input type="text" class="form-control mb-2" name="titulo" required minlength="3" maxlength="255" placeholder="Pregunta o título" value="<?= esc(old('titulo')) ?>">
                <textarea class="form-control mb-3" name="contenido" rows="4" required minlength="3" maxlength="60000" placeholder="Respuesta o contenido"><?= esc(old('contenido')) ?></textarea>
                <button type="submit" class="btn btn-primary w-100">Guardar</button>
            </div>
        </form>
    </div>
    <div class="col-lg-4">
        <form method="post" action="<?= site_url('knowledge/upload') ?>" enctype="multipart/form-data" class="card shadow-sm h-100">
            <?= csrf_field() ?>
            <div class="card-body">
                <h5 class="card-title mb-3"><i data-feather="file-text" class="icon-xs me-1"></i> Subir archivo</h5>
                <input type="text" class="form-control mb-2" name="titulo" required minlength="3" maxlength="255" placeholder="Título del documento">
                <input type="file" class="form-control mb-2" name="archivo" accept=".pdf,.txt,application/pdf,text/plain" required>
                <p class="small text-muted">PDF o TXT, máx. 5 MB.</p>
                <button type="submit" class="btn btn-primary w-100">Subir</button>
            </div>
        </form>
    </div>
    <div class="col-lg-4">
        <form method="post" action="<?= site_url('knowledge/extract') ?>" class="card shadow-sm h-100">
            <?= csrf_field() ?>
            <div class="card-body">
                <h5 class="card-title mb-3"><i data-feather="globe" class="icon-xs me-1"></i> Extraer de tu web</h5>
                <input type="url" class="form-control mb-2" name="url" required maxlength="500" placeholder="https://tuempresa.com/servicios">
                <p class="small text-muted">Detectamos servicios, precios y FAQs. Todo entra como borrador para que lo revises.</p>
                <button type="submit" class="btn btn-outline-primary w-100">Extraer</button>
            </div>
        </form>
    </div>
</div>

<?php if ($drafts !== []): ?>
    <div class="card shadow-sm border-warning mb-3">
        <div class="card-body">
            <h5 class="card-title mb-1">Borradores por revisar <?= ui_badge((string) count($drafts), 'warning') ?></h5>
            <p class="text-muted small">El agente no usa estos contenidos hasta que los apruebes. Los productos extraídos están en Catálogo como "Borrador / inactivo".</p>
            <?= $this->setData(['rows' => $drafts, 'isDraft' => true, 'tipoLabels' => $tipoLabels])->include('agents/_knowledge_table') ?>
        </div>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <?php if ($docs === []): ?>
            <div class="text-center py-5">
                <i data-feather="book-open" class="text-muted mb-2" style="width:40px;height:40px;"></i>
                <h5 class="mb-1">Sin conocimiento cargado</h5>
                <p class="text-muted mb-0">Agrega FAQs, sube documentos o extrae el contenido de tu sitio web.</p>
            </div>
        <?php else: ?>
            <?= $this->setData(['rows' => $docs, 'isDraft' => false, 'tipoLabels' => $tipoLabels])->include('agents/_knowledge_table') ?>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
