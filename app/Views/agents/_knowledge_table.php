<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead>
            <tr>
                <th>Título</th>
                <th>Tipo</th>
                <th>Origen</th>
                <th>Creado</th>
                <th class="text-end">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $doc): ?>
                <tr>
                    <td>
                        <div class="fw-medium"><?= esc($doc['titulo']) ?></div>
                        <div class="text-muted small"><?= esc(mb_strimwidth((string) $doc['extracto'], 0, 120, '…')) ?></div>
                    </td>
                    <td><?= ui_badge($tipoLabels[$doc['tipo']] ?? $doc['tipo'], 'info') ?></td>
                    <td class="text-muted small text-break">
                        <?php if (! empty($doc['fuente_url'])): ?>
                            <?= esc($doc['fuente_url']) ?>
                        <?php elseif (! empty($doc['archivo_path'])): ?>
                            Archivo
                        <?php else: ?>
                            Manual
                        <?php endif; ?>
                    </td>
                    <td class="text-muted small text-nowrap"><?= esc(ui_date($doc['created_at'])) ?></td>
                    <td class="text-end text-nowrap">
                        <?php if ($isDraft): ?>
                            <form method="post" action="<?= site_url('knowledge/' . (int) $doc['id'] . '/approve') ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-success me-1">Aprobar</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= site_url('knowledge/' . (int) $doc['id'] . '/delete') ?>" class="d-inline"
                              onsubmit="return confirm('¿Eliminar este contenido?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger"><?= $isDraft ? 'Descartar' : 'Eliminar' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
