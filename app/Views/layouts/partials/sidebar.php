<?php $rol = session()->get('rol'); ?>
<div class="app-sidebar-menu">
    <div class="h-100" data-simplebar>
        <div id="sidebar-menu">
            <div class="logo-box">
                <a href="<?= site_url('dashboard') ?>" class="logo logo-light">
                    <span class="logo-lg fw-bold fs-4 text-dark">ARM</span>
                    <span class="logo-sm fw-bold fs-5 text-dark">A</span>
                </a>
                <a href="<?= site_url('dashboard') ?>" class="logo logo-dark">
                    <span class="logo-lg fw-bold fs-4 text-white">ARM</span>
                    <span class="logo-sm fw-bold fs-5 text-white">A</span>
                </a>
            </div>

            <ul id="side-menu">
                <li class="menu-title">Principal</li>
                <li>
                    <a href="<?= site_url('dashboard') ?>" class="tp-link">
                        <i data-feather="home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <?php if ($rol !== 'superadmin'): ?>
                <li>
                    <a href="<?= site_url('search') ?>" class="tp-link">
                        <i data-feather="search"></i>
                        <span>Buscador</span>
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('findings') ?>" class="tp-link">
                        <i data-feather="inbox"></i>
                        <span>Hallazgos</span>
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('prospects') ?>" class="tp-link">
                        <i data-feather="users"></i>
                        <span>Prospectos</span>
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('chat') ?>" class="tp-link">
                        <i data-feather="message-circle"></i>
                        <span>WhatsApp</span>
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('quotes') ?>" class="tp-link">
                        <i data-feather="file-text"></i>
                        <span>Cotizaciones</span>
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('tickets') ?>" class="tp-link">
                        <i data-feather="life-buoy"></i>
                        <span>Tickets</span>
                    </a>
                </li>
                <?php endif; ?>

                <?php if ($rol === 'tenant_admin'): ?>
                <li class="menu-title mt-2">Administración</li>
                <li>
                    <a href="<?= site_url('agents') ?>" class="tp-link">
                        <i data-feather="cpu"></i>
                        <span>Agentes IA</span>
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('config') ?>" class="tp-link">
                        <i data-feather="settings"></i>
                        <span>Configuración</span>
                    </a>
                </li>
                <?php endif; ?>

                <?php if ($rol === 'superadmin'): ?>
                <li class="menu-title mt-2">Plataforma</li>
                <li>
                    <a href="<?= site_url('superadmin') ?>" class="tp-link">
                        <i data-feather="shield"></i>
                        <span>Superadmin</span>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
        <div class="clearfix"></div>
    </div>
</div>

