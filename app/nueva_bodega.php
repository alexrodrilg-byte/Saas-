<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
csrf_check();
$u = require_login();
if ($u['es_admin_general']) redirect('superadmin/index.php');

$plan = q('SELECT * FROM planes WHERE codigo = "gratuito"')->fetch();
$propias = (int)q('SELECT COUNT(*) FROM bodegas WHERE propietario_id = ?', [$u['id']])->fetchColumn();
if ($propias >= (int)$plan['max_bodegas']) {
    flash('warning', 'El Plan Gratuito incluye solo ' . $plan['max_bodegas'] . ' bodega por cuenta.');
    redirect('app/bodegas.php');
}

$err = ''; $nombre = ''; $desc = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = post('nombre'); $desc = post('descripcion');
    if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 100) $err = 'El nombre de la bodega debe tener entre 3 y 100 caracteres.';
    elseif (mb_strlen($desc) > 255) $err = 'La descripción es demasiado larga (máximo 255 caracteres).';
    else {
        $pdo = db(); $pdo->beginTransaction();
        try {
            q('INSERT INTO bodegas (nombre, descripcion, plan_id, propietario_id) VALUES (?,?,?,?)', [$nombre, $desc ?: null, $plan['id'], $u['id']]);
            $bid = (int)$pdo->lastInsertId();
            q('INSERT INTO bodega_usuarios (bodega_id, usuario_id, rol_id, agregado_por) VALUES (?,?,1,NULL)', [$bid, $u['id']]);
            q('INSERT INTO secciones (bodega_id, nombre) VALUES (?, "General")', [$bid]);
            q('INSERT INTO niveles (bodega_id, nombre) VALUES (?, "1")', [$bid]);
            $pdo->commit();
            $_SESSION['bodega_id'] = $bid;
            flash('success', '¡Listo! Tu bodega "' . $nombre . '" fue creada con el Plan Gratuito. Eres su Propietario.');
            redirect('app/dashboard.php');
        } catch (Throwable $t) { $pdo->rollBack(); throw $t; }
    }
}
page_start('Crear bodega', '', 'app');
page_title('Crea tu bodega', 'Será tu espacio de trabajo. Tú serás el Propietario.');
?>
<div class="row g-4">
  <div class="col-lg-7"><div class="card"><div class="card-body p-4">
    <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
    <form method="post" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="nombre">Nombre de la bodega</label>
        <input class="form-control form-control-lg" id="nombre" name="nombre" required minlength="3" maxlength="100" value="<?= e($nombre) ?>" placeholder="Ej: Almacén de mantenimiento planta 2" autofocus></div>
      <div class="mb-4"><label class="form-label" for="descripcion">Descripción (opcional)</label>
        <input class="form-control" id="descripcion" name="descripcion" maxlength="255" value="<?= e($desc) ?>" placeholder="Qué guardas en esta bodega"></div>
      <button class="btn btn-primary btn-lg">Crear bodega gratis</button>
      <a class="btn btn-link" href="<?= url('app/bodegas.php') ?>">Cancelar</a>
    </form>
  </div></div></div>
  <div class="col-lg-5"><div class="plan-card">
    <h3 class="display-bn">Plan Gratuito</h3>
    <ul class="mb-0">
      <li><i class="bi bi-check-lg"></i><?= (int)$plan['max_bodegas'] ?> bodega por cuenta</li>
      <li><i class="bi bi-check-lg"></i>Hasta <?= (int)$plan['max_usuarios'] ?> personas con acceso</li>
      <li><i class="bi bi-check-lg"></i>Hasta <?= number_format((int)$plan['max_productos']) ?> productos</li>
      <li><i class="bi bi-check-lg"></i>Jerarquía de roles y reportes</li>
    </ul></div></div>
</div>
<?php page_end();
