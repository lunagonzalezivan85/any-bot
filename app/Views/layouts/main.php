<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8" />
    <title><?= esc($title ?? 'ARM — Plataforma de Prospección') ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <script>
        (function () {
            var t = localStorage.getItem('arm-theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', t);
        })();
    </script>
    <link rel="shortcut icon" href="<?= base_url('assets/images/favicon.ico') ?>">
    <link href="<?= base_url('assets/css/app.min.css') ?>" rel="stylesheet" type="text/css" id="app-style" />
    <link href="<?= base_url('assets/css/icons.min.css') ?>" rel="stylesheet" type="text/css" />
    <?= $this->renderSection('styles') ?>
</head>
<body data-menu-color="light" data-sidebar="default">
    <div id="app-layout">
        <?= $this->include('layouts/partials/topbar') ?>
        <?= $this->include('layouts/partials/sidebar') ?>

        <div class="content-page">
            <div class="content">
                <div class="container-fluid py-3">
                    <?php if ($msg = session()->getFlashdata('success')): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?= esc($msg) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    <?php if ($err = session()->getFlashdata('error')): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?= esc($err) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?= $this->renderSection('content') ?>
                </div>
            </div>

            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col fs-13 text-muted text-center">
                            &copy; <?= date('Y') ?> ARM Prospección
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </div>
    <?= $this->include('layouts/partials/help_modal') ?>

    <script src="<?= base_url('assets/libs/jquery/jquery.min.js') ?>"></script>
    <script src="<?= base_url('assets/libs/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= base_url('assets/libs/simplebar/simplebar.min.js') ?>"></script>
    <script src="<?= base_url('assets/libs/node-waves/waves.min.js') ?>"></script>
    <script src="<?= base_url('assets/libs/feather-icons/feather.min.js') ?>"></script>
    <script src="<?= base_url('assets/js/app.js') ?>"></script>
    <script>
        (function () {
            function applyTheme(t) {
                document.documentElement.setAttribute('data-bs-theme', t);
                document.body.setAttribute('data-bs-theme', t);
                document.body.setAttribute('data-menu-color', t === 'dark' ? 'dark' : 'light');
                localStorage.setItem('arm-theme', t);
            }
            applyTheme(localStorage.getItem('arm-theme') || 'light');
            var btn = document.getElementById('arm-theme-toggle');
            if (btn) {
                btn.addEventListener('click', function () {
                    var next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
                    applyTheme(next);
                });
            }
        })();
    </script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>

