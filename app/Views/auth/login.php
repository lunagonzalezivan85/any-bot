<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Iniciar sesión — ARM</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="<?= base_url('assets/images/favicon.ico') ?>">
    <link href="<?= base_url('assets/css/app.min.css') ?>" rel="stylesheet" type="text/css" id="app-style">
    <link href="<?= base_url('assets/css/icons.min.css') ?>" rel="stylesheet" type="text/css">
</head>
<body class="bg-primary-subtle">
<div class="account-pages">
    <div class="container-fluid p-0">
        <div class="row align-items-center justify-content-center min-vh-100 g-0">
            <div class="col-md-6 col-lg-4">
                <div class="card shadow-sm mb-0">
                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <h4 class="fw-semibold mb-1">ARM Prospección</h4>
                            <p class="text-muted mb-0">Ingresa a tu espacio de trabajo</p>
                        </div>

                        <?php if ($error = session()->getFlashdata('error')): ?>
                            <div class="alert alert-danger" role="alert"><?= esc($error) ?></div>
                        <?php endif; ?>

                        <?php if ($errors = session()->getFlashdata('errors')): ?>
                            <div class="alert alert-danger" role="alert">
                                <ul class="mb-0 ps-3">
                                    <?php foreach ($errors as $e): ?>
                                        <li><?= esc($e) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="<?= site_url('login') ?>">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label for="email" class="form-label">Correo electrónico</label>
                                <input class="form-control" type="email" id="email" name="email" value="<?= esc(old('email')) ?>" required autofocus>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Contraseña</label>
                                <input class="form-control" type="password" id="password" name="password" required>
                            </div>
                            <div class="d-grid mt-4">
                                <button class="btn btn-primary" type="submit">Iniciar sesión</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>

