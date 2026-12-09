<?php
$error = $error ?? null;
$logoPath = __DIR__ . '/../../assets/img/logo-transparent.png';
?>
<div class="login-card">
    <div class="text-center mb-4">
        <?php if (is_file($logoPath)): ?>
            <img class="login-logo" src="assets/img/logo-transparent.png" alt="Legacy Sports">
        <?php else: ?>
            <div class="brand-mark"><i class="bi bi-dribbble"></i></div>
        <?php endif; ?>
        <p class="text-secondary">Acceso al panel administrativo</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="mb-3">
            <label class="form-label">Correo</label>
            <input class="form-control form-control-lg" type="email" name="email" required autofocus>
        </div>
        <div class="mb-4">
            <label class="form-label">Contraseña</label>
            <input class="form-control form-control-lg" type="password" name="password" required>
        </div>
        <button class="btn btn-brand text-white btn-lg w-100">Entrar al panel</button>
    </form>
    <br>

    <a class="btn text-white btn-lg w-100" style="background-color: #03304e;" href="index.php">Volver a la tienda</a>
</div>
