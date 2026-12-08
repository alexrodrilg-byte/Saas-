<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_general();
$n = fn(string $sql) => (int)q($sql)->fetchColumn();
$kp = [
    ['Usuarios registrados', $n('SELECT COUNT(*) FROM usuarios WHERE es_admin_general = 0'), ''],
    ['Bodegas activas', $n('SELECT COUNT(*) FROM bodegas WHERE estado = "activa"'), 'kpi-signal'],
    ['Productos en la plataforma', $n('SELECT COUNT(*) FROM productos'), ''],
    ['Movimientos (últimos 30 días)', $n('SELECT COUNT(*) FROM movimientos WHERE fecha_hora >= NOW() - INTERVAL 30 DAY'), ''],
];
$bod = q('SELECT b.id, b.nombre, b.created_at, b.estado, u.nombre_completo AS prop, p.nombre AS plan FROM bodegas b JOIN usuarios u ON u.id = b.propietario_id JOIN planes p ON p.id = b.plan_id ORDER BY b.created_at DESC LIMIT 6')->fetchAll();
$usr = q('SELECT nombre_completo, usuario, created_at, ultimo_acceso FROM usuarios WHERE es_admin_general = 0 ORDER BY created_at DESC LIMIT 6')->fetchAll();
page_start('Panel general', 'panel', 'general');
page_title('Panel de la plataforma', 'Vista global de BodegaNube para el administrador general.');
?>
<div class="row g-3 mb-4"><?php foreach ($kp as [$l, $v, $cl]): ?>
  <div class="col-6 col-lg-3"><div class="kpi <?= $cl ?>"><div class="kpi-num"><?= number_format($v) ?></div><div class="kpi-label"><?= e($l) ?></div></div></div><?php endforeach; ?></div>
<div class="row g-4">
  <div class="col-lg-7"><div class="card"><div class="card-header d-flex justify-content-between">Bodegas recientes <a class="fs-6 fw-normal" href="<?= url('superadmin/bodegas.php') ?>">Ver todas</a></div>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0"><tbody>
    <?php foreach ($bod as $b): ?><tr><td class="ps-3"><strong><?= e($b['nombre']) ?></strong><div class="small text-secondary">Propietario: <?= e($b['prop']) ?></div></td>
      <td><?= e($b['plan']) ?></td><td><span class="badge text-bg-<?= $b['estado'] === 'activa' ? 'success' : 'secondary' ?>"><?= e(ucfirst($b['estado'])) ?></span></td>
      <td class="small text-secondary pe-3"><?= fecha_mx($b['created_at'], false) ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
  <div class="col-lg-5"><div class="card"><div class="card-header d-flex justify-content-between">Usuarios recientes <a class="fs-6 fw-normal" href="<?= url('superadmin/usuarios.php') ?>">Ver todos</a></div>
    <ul class="list-group list-group-flush"><?php foreach ($usr as $x): ?><li class="list-group-item d-flex justify-content-between"><span><?= e($x['nombre_completo']) ?> <span class="text-secondary">@<?= e($x['usuario']) ?></span></span>
      <small class="text-secondary"><?= fecha_mx($x['created_at'], false) ?></small></li><?php endforeach; ?></ul></div></div>
</div>
<?php page_end();
