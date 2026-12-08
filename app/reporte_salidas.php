<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
$c = require_bodega('reportes');
$f = get('fecha');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) || !strtotime($f)) $f = date('Y-m-d');
$rows = q('SELECT m.fecha_hora, m.cantidad, p.nombre AS producto, p.sku, e.nombre AS empleado
           FROM movimientos m JOIN productos p ON p.id = m.producto_id LEFT JOIN empleados e ON e.id = m.empleado_id
           WHERE m.bodega_id = ? AND m.tipo_movimiento = "salida" AND DATE(m.fecha_hora) = ? ORDER BY m.fecha_hora', [$c['id'], $f])->fetchAll();
html_head('Control de salidas', 'print-page');
?>
<div class="no-print text-center mb-3">
  <form class="d-inline-flex gap-2 align-items-center" method="get"><input class="form-control" type="date" name="fecha" value="<?= e($f) ?>" aria-label="Fecha"><button class="btn btn-outline-dark">Ver</button></form>
  <button class="btn btn-dark" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir hoja de control</button>
  <button class="btn btn-outline-dark" onclick="window.close()">Cerrar</button></div>
<div class="text-center mb-3"><h2 class="mb-1">Control diario de préstamo de herramienta · <?= e($c['nombre']) ?></h2>
  <p class="mb-0"><strong>Fecha:</strong> <?= date('d/m/Y', strtotime($f)) ?></p></div>
<table class="table table-sm"><thead><tr><th>Hora</th><th class="text-start">Herramienta / Producto</th><th>SKU</th><th>Cant.</th><th>Técnico al que se presta</th><th>Firma del técnico</th><th>Observaciones</th><th>Firma de recepción (devuelto)</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td><?= date('H:i', strtotime($r['fecha_hora'])) ?></td><td class="text-start"><?= e($r['producto']) ?></td><td><?= e($r['sku'] ?: '__________') ?></td>
    <td><?= (int)$r['cantidad'] ?></td><td><?= e($r['empleado'] ?? '—') ?></td><td><div class="firma-box"></div></td><td style="min-width:120px"></td><td><div class="firma-box"></div></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="8" class="p-4">No se registraron salidas en esta fecha.</td></tr><?php endif; ?>
</tbody></table>
<?php html_foot();
