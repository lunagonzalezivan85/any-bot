<div class="topbar-custom">
    <div class="container-fluid">
        <div class="d-flex justify-content-between">
            <ul class="list-unstyled topnav-menu mb-0 d-flex align-items-center">
                <li>
                    <button class="button-toggle-menu nav-link">
                        <i data-feather="menu" class="noti-icon"></i>
                    </button>
                </li>
                <li class="d-none d-lg-block">
                    <h5 class="mb-0"><?= esc($pageTitle ?? 'Panel ARM') ?></h5>
                </li>
            </ul>

            <ul class="list-unstyled topnav-menu mb-0 d-flex align-items-center gap-1">
                <li>
                    <button type="button" class="btn nav-link" id="arm-theme-toggle" title="Cambiar tema claro/oscuro">
                        <i data-feather="moon" class="noti-icon" id="arm-theme-icon"></i>
                    </button>
                </li>

                <li class="dropdown notification-list topbar-dropdown">
                    <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#" role="button" aria-expanded="false">
                        <i data-feather="bell" class="noti-icon"></i>
                        <span class="badge bg-danger rounded-circle noti-icon-badge d-none" id="arm-notif-badge">0</span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end dropdown-lg">
                        <div class="dropdown-item noti-title">
                            <h5 class="m-0">Notificaciones</h5>
                        </div>
                        <div class="p-3 text-center text-muted small">Sin notificaciones nuevas</div>
                    </div>
                </li>

                <li class="dropdown notification-list topbar-dropdown">
                    <a class="nav-link dropdown-toggle nav-user me-0" data-bs-toggle="dropdown" href="#" role="button" aria-expanded="false">
                        <span class="pro-user-name ms-1">
                            <?= esc(session()->get('nombre') ?? 'Usuario') ?> <i class="mdi mdi-chevron-down"></i>
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end profile-dropdown">
                        <div class="dropdown-header noti-title">
                            <h6 class="text-overflow m-0"><?= esc(session()->get('rol') ?? '') ?></h6>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a href="<?= site_url('logout') ?>" class="dropdown-item notify-item text-danger">
                            <i class="mdi mdi-logout fs-16 align-middle me-1"></i>
                            <span>Cerrar sesión</span>
                        </a>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</div>

