<?php
require __DIR__ . '/includes/bootstrap.php';
csrf_check();
if ($u = user()) redirect(home_for($u));

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Freno básico contra fuerza bruta: 5 intentos fallidos cada 10 minutos por sesión
    $f = $_SESSION['fails'] ?? ['n' => 0, 't' => time()];
    if (time() - $f['t'] > 600) $f = ['n' => 0, 't' => time()];
    if ($f['n'] >= 5) {
        $error = 'Demasiados intentos fallidos. Espera unos minutos e inténtalo de nuevo.';
    } else {
        $id = post('usuario'); $pass = (string)($_POST['password'] ?? '');
        $row = q('SELECT * FROM usuarios WHERE usuario = ? OR email = ? LIMIT 1', [$id, $id])->fetch();
        if ($row && password_verify($pass, $row['password_hash'])) {
            if ($row['estado'] !== 'activo') {
                $error = 'Tu cuenta está suspendida. Contacta al administrador de la plataforma.';
            } else {
                unset($_SESSION['fails']);
                login_user($row);
                redirect(home_for($row));
            }
        } else {
            $f['n']++; $_SESSION['fails'] = $f;
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}
html_head('Iniciar sesión', 'auth');
?>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="text-center mb-4"><?= brand_html() ?></div>
    <h2 class="fs-3 mb-3">Iniciar sesión</h2>
    <?= flashes_html() ?>
    <?php if ($error): ?><div class="alert alert-danger d-flex gap-2"><i class="bi bi-exclamation-octagon-fill"></i><div><?= e($error) ?></div></div><?php endif; ?>
    <form method="post" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label" for="usuario">Usuario o correo</label>
        <input class="form-control form-control-lg" id="usuario" name="usuario" required autofocus autocomplete="username" value="<?= e(post('usuario')) ?>">
      </div>
      <div class="mb-4">
        <label class="form-label" for="password">Contraseña</label>
        <div class="input-group">
          <input class="form-control form-control-lg" type="password" id="password" name="password" required autocomplete="current-password">
          <button class="btn btn-outline-secondary" type="button" data-toggle-pass="#password" aria-label="Mostrar contraseña"><i class="bi bi-eye"></i></button>
        </div>
      </div>
      <button class="btn btn-primary btn-lg w-100">Entrar</button>
    </form>
    <p class="text-center mt-3 mb-0">¿No tienes cuenta? <a href="<?= url('registro.php') ?>">Crea tu bodega gratis</a></p>
    <details class="demo-box mt-4 p-3">
      <summary class="fw-semibold">Cuentas de demostración (proyecto escolar)</summary>
      <table class="table table-sm mt-2 mb-0 align-middle">
        <tr><td>Administrador general</td><td><code>admingeneral</code><br><code>Admin2026!</code></td></tr>
        <tr><td>Propietario</td><td><code>propietario</code><br><code>Propietario2026!</code></td></tr>
        <tr><td>Administrador</td><td><code>administrador</code><br><code>Administrador2026!</code></td></tr>
        <tr><td>Consulta</td><td><code>consulta</code><br><code>Consulta2026!</code></td></tr>
      </table>
    </details>
    <p class="text-center mt-3 mb-0"><a href="<?= url('') ?>" class="small">← Volver al inicio</a></p>
  </div>
</div>
<?php html_foot();
