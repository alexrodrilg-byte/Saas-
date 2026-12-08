<?php
require __DIR__ . '/includes/bootstrap.php';
csrf_check();
if ($u = user()) redirect(home_for($u));

$err = []; $v = ['nombre' => '', 'usuario' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v = ['nombre' => post('nombre'), 'usuario' => strtolower(post('usuario')), 'email' => strtolower(post('email'))];
    $pass = (string)($_POST['password'] ?? ''); $pass2 = (string)($_POST['password2'] ?? '');
    if (mb_strlen($v['nombre']) < 3 || mb_strlen($v['nombre']) > 100) $err[] = 'Escribe tu nombre completo (3 a 100 caracteres).';
    if (!preg_match('/^[a-z0-9._-]{3,30}$/', $v['usuario'])) $err[] = 'El usuario debe tener de 3 a 30 caracteres: letras minúsculas, números, punto, guion o guion bajo.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 120) $err[] = 'Escribe un correo electrónico válido.';
    if (strlen($pass) < 8) $err[] = 'La contraseña debe tener al menos 8 caracteres.';
    if ($pass !== $pass2) $err[] = 'Las contraseñas no coinciden.';
    if (!$err) {
        try {
            q('INSERT INTO usuarios (usuario, email, nombre_completo, password_hash) VALUES (?,?,?,?)',
              [$v['usuario'], $v['email'], $v['nombre'], password_hash($pass, PASSWORD_DEFAULT)]);
            $row = q('SELECT * FROM usuarios WHERE id = ?', [db()->lastInsertId()])->fetch();
            login_user($row);
            flash('success', '¡Cuenta creada! Ahora crea tu primera bodega gratuita.');
            redirect('app/nueva_bodega.php');
        } catch (PDOException $ex) {
            if (is_dup($ex)) $err[] = 'Ese usuario o correo ya está registrado.'; else throw $ex;
        }
    }
}
html_head('Crear cuenta', 'auth');
?>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="text-center mb-4"><?= brand_html() ?></div>
    <h2 class="fs-3 mb-1">Crea tu cuenta</h2>
    <p class="text-secondary">Después podrás crear tu primera bodega gratis.</p>
    <?php if ($err): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($err as $m) echo '<li>' . e($m) . '</li>'; ?></ul></div><?php endif; ?>
    <form method="post" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="nombre">Nombre completo</label>
        <input class="form-control" id="nombre" name="nombre" required minlength="3" maxlength="100" value="<?= e($v['nombre']) ?>" autocomplete="name"></div>
      <div class="row g-3 mb-3">
        <div class="col-sm-6"><label class="form-label" for="usuario">Usuario</label>
          <input class="form-control" id="usuario" name="usuario" required pattern="[a-z0-9._\-]{3,30}" maxlength="30" value="<?= e($v['usuario']) ?>" autocomplete="username">
          <div class="form-text">Minúsculas y números</div></div>
        <div class="col-sm-6"><label class="form-label" for="email">Correo</label>
          <input class="form-control" type="email" id="email" name="email" required maxlength="120" value="<?= e($v['email']) ?>" autocomplete="email"></div>
      </div>
      <div class="row g-3 mb-4">
        <div class="col-sm-6"><label class="form-label" for="password">Contraseña</label>
          <input class="form-control" type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
          <div class="form-text">Mínimo 8 caracteres</div></div>
        <div class="col-sm-6"><label class="form-label" for="password2">Repetir contraseña</label>
          <input class="form-control" type="password" id="password2" name="password2" required autocomplete="new-password">
          <div class="invalid-feedback">Las contraseñas no coinciden</div></div>
      </div>
      <button class="btn btn-primary btn-lg w-100">Crear cuenta</button>
    </form>
    <p class="text-center mt-3 mb-0">¿Ya tienes cuenta? <a href="<?= url('login.php') ?>">Inicia sesión</a></p>
    <p class="text-center mt-2 mb-0"><a href="<?= url('') ?>" class="small">← Volver al inicio</a></p>
  </div>
</div>
<?php html_foot();
