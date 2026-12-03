<?php $current = $active ?? 'dashboard'; ?>
<ul class="nav nav-pills mb-4">
    <li class="nav-item">
        <a class="nav-link <?= $current === 'dashboard' ? 'active' : '' ?>" href="<?= site_url('superadmin') ?>">
            <i data-feather="activity" class="me-1"></i> Resumen
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $current === 'tenants' ? 'active' : '' ?>" href="<?= site_url('superadmin/tenants') ?>">
            <i data-feather="briefcase" class="me-1"></i> Tenants
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $current === 'plans' ? 'active' : '' ?>" href="<?= site_url('superadmin/plans') ?>">
            <i data-feather="layers" class="me-1"></i> Planes
        </a>
    </li>
</ul>
