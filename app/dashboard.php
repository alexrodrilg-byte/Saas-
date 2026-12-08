<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
$c = require_bodega('inventario.ver');
$bid = (int)$c['id'];

$tot   = (int)q('SELECT COUNT(*) FROM productos WHERE bodega_id = ?', [$bid])->fetchColumn();
$herr  = (int)q('SELECT COUNT(*) FROM productos WHERE bodega_id = ? AND categoria = "Herramienta"', [$bid])->fetchColumn();
$cons  = $tot - $herr;
$hoy   = (int)q('SELECT COUNT(*) FROM movimientos WHERE bodega_id = ? AND tipo_movimiento = "salida" AND DATE(fecha_hora) = CURDATE()', [$bid])->fetchColumn();
$alertas = q('SELECT p.nombre, p.stock_actual, s.nombre AS seccion, n.nombre AS nivel FROM productos p
              LEFT JOIN secciones s ON s.id = p.seccion_id LEFT JOIN niveles n ON n.id = p.nivel_id
              WHERE p.bodega_id = ? AND p.categoria = "Consumible" AND p.stock_actual <= 3 ORDER BY p.stock_actual, p.nombre', [$bid])->fetchAll();
$uso = plan_usage($bid);

page_start('Panel', 'dashboard');
page_title($c['nombre'], ($c['descripcion'] ?: 'Resumen de tu bodega') . ' · ' . $c['plan_nombre'],
    can('movimientos') ? '<a class="btn btn-primary" href="' . url('app/movimientos.php') . '"><i class="bi bi-arrow-left-right"></i> Registrar movimiento</a>' : '');
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="kpi"><div class="kpi-num"><?= $tot ?></div><div class="kpi-label">Elementos en inventario</div></div></div>
  <div class="col-6 col-lg-3"><div class="kpi"><div class="kpi-num"><?= $herr ?> <small class="fs-5 text-secondary">/ <?= $cons ?></small></div><div class="kpi-label">Herramientas / Consumibles</div></div></div>
  <div class="col-6 col-lg-3"><div class="kpi kpi-signal"><div class="kpi-num"><?= $hoy ?></div><div class="kpi-label">Salidas registradas hoy</div></div></div>
  <div class="col-6 col-lg-3"><div class="kpi <?= $alertas ? 'kpi-alert' : '' ?>"><div class="kpi-num"><?= count($alertas) ?></div><div class="kpi-label">Consumibles por resurtir</div></div></div>
</div>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card mb-4"><div class="card-header"><i class="bi bi-exclamation-triangle"></i> Alerta de resurtido <small class="text-secondary fw-normal fs-6">(consumibles con 3 piezas o menos)</small></div>
      <?php if ($alertas): ?>
        <ul class="list-group list-group-flush">
        <?php foreach ($alertas as $a): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center gap-3">
            <span><?= e($a['nombre']) ?> <span class="ms-2"><?= loc_tag($a['seccion'], $a['nivel']) ?></span></span>
            <span class="stock-pill <?= $a['stock_actual'] <= 0 ? 'zero' : 'low' ?>"><?= (int)$a['stock_actual'] ?></span></li>
        <?php endforeach; ?></ul>
      <?php else: ?><div class="empty"><i class="bi bi-check-circle"></i>Todo en orden: ningún consumible por debajo del mínimo.</div><?php endif; ?>
    </div>
    <?php if (can('movimientos')):
      $ult = q('SELECT m.*, p.nombre AS producto, e.nombre AS empleado FROM movimientos m JOIN productos p ON p.id = m.producto_id
                LEFT JOIN empleados e ON e.id = m.empleado_id WHERE m.bodega_id = ? ORDER BY m.fecha_hora DESC, m.id DESC LIMIT 6', [$bid])->fetchAll(); ?>
    <div class="card"><div class="card-header"><i class="bi bi-clock-history"></i> Últimos movimientos</div>
      <?php if ($ult): ?><div class="table-responsive"><table class="table table-sm align-middle mb-0"><tbody>
        <?php foreach ($ult as $m): ?>
          <tr><td class="ps-3"><span class="badge text-bg-<?= $m['tipo_movimiento'] === 'salida' ? 'warning' : 'success' ?>"><?= e(ucfirst($m['tipo_movimiento'])) ?></span></td>
              <td><?= e($m['producto']) ?> <span class="text-secondary">× <?= (int)$m['cantidad'] ?></span></td>
              <td class="text-secondary"><?= e($m['empleado'] ?? '—') ?></td><td class="text-secondary small pe-3"><?= fecha_mx($m['fecha_hora']) ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
      <?php else: ?><div class="empty"><i class="bi bi-inbox"></i>Aún no hay movimientos.</div><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="col-lg-5">
    <div class="card mb-4"><div class="card-header"><i class="bi bi-speedometer"></i> Uso del plan · <?= e($c['plan_nombre']) ?></div><div class="card-body">
      <?= usage_bar('Personas con acceso', $uso['usuarios'], (int)$c['max_usuarios']) ?>
      <?= usage_bar('Productos', $uso['productos'], (int)$c['max_productos']) ?>
      <p class="small text-secondary mb-0">Esta primera versión de BodegaNube solo ofrece el plan gratuito.</p></div></div>
    <div class="card"><div class="card-header"><i class="bi bi-person-check"></i> Tu acceso</div><div class="card-body">
      <p class="mb-1">Rol en esta bodega: <span class="role-pill role-<?= e($c['rol_codigo']) ?>"><?= e($c['rol_nombre']) ?></span></p>
      <p class="small text-secondary mb-0"><?= e(q('SELECT descripcion FROM roles WHERE codigo = ?', [$c['rol_codigo']])->fetchColumn()) ?></p></div></div>
  </div>
</div>
<?php page_end();
