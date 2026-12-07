<?php
$activeNav = $activeNav ?? 'agents';
$navItems  = [
    'agents'    => ['url' => 'agents', 'icon' => 'cpu', 'label' => 'Agentes IA'],
    'keys'      => ['url' => 'agents/keys', 'icon' => 'key', 'label' => 'API Keys'],
    'sandbox'   => ['url' => 'agents/sandbox', 'icon' => 'message-circle', 'label' => 'Sandbox'],
    'catalog'   => ['url' => 'catalog', 'icon' => 'package', 'label' => 'Catálogo'],
    'knowledge' => ['url' => 'knowledge', 'icon' => 'book-open', 'label' => 'Conocimiento'],
];
?>
<ul class="nav nav-pills mb-4 gap-2">
    <?php foreach ($navItems as $key => $item): ?>
        <li class="nav-item">
            <a class="nav-link <?= $activeNav === $key ? 'active' : 'bg-body-tertiary text-body' ?>"
               href="<?= site_url($item['url']) ?>">
                <i data-feather="<?= esc($item['icon']) ?>" class="icon-xs me-1"></i>
                <?= esc($item['label']) ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
