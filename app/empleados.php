<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
csrf_check();
$c = require_bodega('empleados');
$bid = (int)$c['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acc = post('accion');
    if ($acc === 'agregar') {
        $n = post('nombre');
        if ($n === '' || mb_strlen($n) > 100) flash('danger', 'Escribe el nombre completo (máximo 100 caracteres).');
        else { q('INSERT INTO empleados (bodega_id, nombre) VALUES (?,?)', [$bid, $n]); flash('success', 'Técnico registrado.'); }
    } elseif ($acc === 'baja' || $acc === 'alta') {
        q('UPDATE empleados SET activo = ? WHERE id = ? AND bodega_id = ?', [$acc === 'alta' ? 1 : 0, post_int('id'), $bid]);
        flash('success', $acc === 'alta' ? 'Técnico reactivado.' : 'Técnico dado de baja. Su historial se conserva.');
    }
    redirect('app/empleados.php');
}
$rows = q('SELECT e.*, (SELECT COUNT(*) FROM movimientos m WHERE m.empleado_id = e.id) AS n_mov FROM empleados e WHERE e.bodega_id = ? ORDER BY e.activo DESC, e.nombre', [$bid])->fetchAll();

page_start('Técnicos', 'empleados');
page_title('Técnicos', 'Personas que retiran herramienta y consumibles. No necesitan cuenta en el sistema.');
?>
<div class="row g-4">
  <div class="col-lg-4"><div class="card"><div class="card-header">Dar de alta</div><div class="card-body">
    <form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="accion" value="agregar">
      <label class="form-label" for="nom">Nombre completo</label>
      <input class="form-control mb-3" id="nom" name="nombre" required maxlength="100">
      <button class="btn btn-primary w-100">Agregar técnico</button></form></div></div></div>
  <div class="col-lg-8"><div class="table-wrap"><div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Nombre</th><th>Movimientos</th><th>Estado</th><th class="text-end">Acción</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
      <tr class="<?= $r['activo'] ? '' : 'text-secondary' ?>"><td><?= e($r['nombre']) ?></td><td><?= (int)$r['n_mov'] ?></td>
        <td><?= $r['activo'] ? '<span class="badge text-bg-success">Activo</span>' : '<span class="badge text-bg-secondary">De baja</span>' ?></td>
        <td class="text-end"><form method="post" <?= $r['activo'] ? 'data-confirm="¿Dar de baja a ' . e($r['nombre']) . '? Ya no aparecerá al registrar movimientos, pero su historial se conserva."' : '' ?>>
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="accion" value="<?= $r['activo'] ? 'baja' : 'alta' ?>">
          <button class="btn btn-sm <?= $r['activo'] ? 'btn-outline-danger' : 'btn-outline-dark' ?>"><?= $r['activo'] ? 'Dar de baja' : 'Reactivar' ?></button></form></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="4"><div class="empty"><i class="bi bi-people"></i>Aún no hay técnicos.</div></td></tr><?php endif; ?>
  </tbody></table></div></div></div>
</div>
<?php page_end();
