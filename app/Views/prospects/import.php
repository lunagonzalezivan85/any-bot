<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-6">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h4 class="mb-0">Importar prospectos desde CSV</h4>
            <a href="<?= site_url('prospects') ?>" class="btn btn-outline-secondary btn-sm">Volver</a>
        </div>

        <div class="card">
            <div class="card-body">
                <p class="text-muted">
                    Sube un archivo <code>.csv</code> (máximo 5 MB). Columnas soportadas:
                    <code>nombre</code>, <code>telefono</code>, <code>email</code>, <code>web</code>,
                    <code>direccion</code>, <code>rubro</code>, <code>zona</code>, <code>fuente</code>,
                    <code>etapa</code>, <code>notas</code>.
                </p>
                <p class="text-muted small">
                    Los teléfonos se normalizan y se omiten duplicados dentro de tu cuenta. Se respeta el límite de prospectos de tu plan.
                </p>

                <form method="post" action="<?= site_url('prospects/import') ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="csv_file">Archivo CSV <span class="text-danger">*</span></label>
                        <input type="file" id="csv_file" name="csv_file" class="form-control" accept=".csv,text/csv" required>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <a href="<?= site_url('prospects') ?>" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">Importar CSV</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
