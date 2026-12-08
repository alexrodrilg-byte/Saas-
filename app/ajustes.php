<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
csrf_check();
$c = require_bodega('bodega.ajustes');
$bid = (int)$c['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acc = post('accion');
    if ($acc === 'guardar') {
        $n = post('nombre'); $d = post('descripcion');
        if (mb_strlen($n) < 3 || mb_strlen($n) > 100 || mb_strlen($d) > 255) flash('danger', 'Revisa el nombre (3 a 100 caracteres) y la descripción (máx. 255).');
        else { q('UPDATE bodegas SET nombre = ?, descripcion = ? WHERE id = ?', [$n, $d ?: null, $bid]); flash('success', 'Ajustes guardados.'); }
        redirect('app/ajustes.php');
    }
    if ($acc === 'eliminar') {
        if (post('confirmar') !== $c['nombre']) { flash('danger', 'El nombre escrito no coincide. No se eliminó nada.'); redirect('app/ajustes.php'); }
        q('DELETE FROM bodegas WHERE id = ? AND propietario_id = ?', [$bid, user()['id']]);   // ON DELETE CASCADE limpia todo
        unset($_SESSION['bodega_id']);
        flash('success', 'La bodega y todos sus datos fueron eliminados.');
        redirect('app/bodegas.php');
    }
}
$uso = plan_usage($bid);
page_start('Ajustes', 'ajustes');
page_title('Ajustes de la bodega', 'Solo el Propietario puede ver esta sección.');
?>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card mb-4"><div class="card-header">Datos generales</div><div class="card-body">
      <form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="accion" value="guardar">
        <div class="mb-3"><label class="form-label">Nombre</label><input class="form-control" name="nombre" value="<?= e($c['nombre']) ?>" required minlength="3" maxlength="100"></div>
        <div class="mb-3"><label class="form-label">Descripción</label><input class="form-control" name="descripcion" value="<?= e($c['descripcion']) ?>" maxlength="255"></div>
        <button class="btn btn-primary">Guardar cambios</button></form></div></div>
    <div class="card border-danger"><div class="card-header text-danger">Zona de peligro</div><div class="card-body">
      <p>Eliminar la bodega borra de forma permanente sus productos, movimientos, ubicaciones, técnicos y accesos.</p>
      <form method="post" data-confirm="Esta acción es permanente. ¿Eliminar la bodega y todos sus datos?"><?= csrf_field() ?><input type="hidden" name="accion" value="eliminar">
        <label class="form-label" for="cf">Escribe <strong><?= e($c['nombre']) ?></strong> para confirmar</label>
        <input class="form-control mb-3" id="cf" name="confirmar" required autocomplete="off">
        <button class="btn btn-danger"><i class="bi bi-trash"></i> Eliminar bodega</button></form></div></div>
  </div>
  <div class="col-lg-5"><div class="card"><div class="card-header">Plan contratado</div><div class="card-body">
    <h3 class="display-bn"><?= e($c['plan_nombre']) ?> <small class="fs-6 text-secondary fw-normal">$0 MXN / mes</small></h3>
    <?= usage_bar('Personas con acceso', $uso['usuarios'], (int)$c['max_usuarios']) ?>
    <?= usage_bar('Productos', $uso['productos'], (int)$c['max_productos']) ?>
    <p class="small text-secondary mb-0">Creada el <?= fecha_mx($c['created_at'], false) ?>. Esta primera versión solo incluye el plan gratuito; los planes de pago llegarán después.</p></div></div></div>
</div>
<?php page_end();
