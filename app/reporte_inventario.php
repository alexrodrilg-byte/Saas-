<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
$c = require_bodega('reportes');
$rows = q('SELECT p.nombre, p.sku, p.categoria, p.stock_actual, s.nombre AS seccion, n.nombre AS nivel
           FROM productos p LEFT JOIN secciones s ON s.id = p.seccion_id LEFT JOIN niveles n ON n.id = p.nivel_id
           WHERE p.bodega_id = ? ORDER BY s.nombre IS NULL, CAST(s.nombre AS UNSIGNED), s.nombre, n.nombre IS NULL, CAST(n.nombre AS UNSIGNED), n.nombre, p.nombre', [$c['id']])->fetchAll();
html_head('Auditoría de inventario', 'print-page');
?>
<div class="no-print text-center mb-3">
  <button class="btn btn-dark" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir inventario completo</button>
  <button class="btn btn-outline-dark" onclick="window.close()">Cerrar</button></div>
<div class="text-center mb-3"><h2 class="mb-1">Auditoría de inventario · <?= e($c['nombre']) ?></h2>
  <p class="mb-0"><strong>Fecha de impresión:</strong> <?= date('d/m/Y H:i') ?> · <strong>Elementos:</strong> <?= count($rows) ?> · Generó: <?= e(user()['nombre_completo']) ?></p></div>
<table class="table table-sm"><thead><tr><th>Rack</th><th>Nivel</th><th>SKU / Etiqueta</th><th class="text-start">Herramienta / Producto</th><th>Categoría</th><th>Stock en sistema</th><th>Conteo físico</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td><strong><?= e($r['seccion'] ?? '—') ?></strong></td><td><strong><?= e($r['nivel'] ?? '—') ?></strong></td><td><?= e($r['sku'] ?: '__________') ?></td>
    <td class="text-start"><?= e($r['nombre']) ?></td><td><?= e($r['categoria']) ?></td><td><strong><?= (int)$r['stock_actual'] ?></strong></td><td style="min-width:90px"></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="p-4">No hay productos registrados.</td></tr><?php endif; ?>
</tbody></table>
<?php html_foot();
