<?php
$activeTab = $activeTab ?? 'resumen';
$tabs = [
    'resumen'     => ['url' => 'config', 'icon' => 'sliders', 'label' => 'Resumen'],
    'agents'      => ['url' => 'config/agents', 'icon' => 'users', 'label' => 'Agentes'],
    'tags'        => ['url' => 'config/tags', 'icon' => 'tag', 'label' => 'Etiquetas'],
    'templates'   => ['url' => 'config/templates', 'icon' => 'message-square', 'label' => 'Plantillas WhatsApp'],
    'directories' => ['url' => 'config/directories', 'icon' => 'globe', 'label' => 'Directorios locales'],
];
?>
<ul class="nav nav-pills mb-4 gap-2">
    <?php foreach ($tabs as $key => $tab): ?>
        <li class="nav-item">
            <a class="nav-link <?= $activeTab === $key ? 'active' : 'bg-body-tertiary text-body' ?>"
               href="<?= site_url($tab['url']) ?>">
                <i data-feather="<?= esc($tab['icon']) ?>" class="icon-xs me-1"></i>
                <?= esc($tab['label']) ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
