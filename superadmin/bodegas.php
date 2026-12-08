<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
csrf_check();
require_general();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $est = post('estado') === 'suspendida' ? 'suspendida' : 'activa';
    q('UPDATE bodegas SET estado = ? WHERE id = ?', [$est, post_int('id')]);
    flash('success', 'Bodega ' . ($est === 'activa' ? 'reactivada' : 'suspendida') . '.');
    redirect('superadmin/bodegas.php');
}
$rows = q('SELECT b.*, u.nombre_completo AS prop, u.usuario AS prop_user, p.nombre AS plan,
           (SELECT COUNT(*) FROM bodega_usuarios WHERE bodega_id = b.id) AS n_usr, (SELECT COUNT(*) FROM productos WHERE bodega_id = b.id) AS n_prod
           FROM bodegas b JOIN usuarios u ON u.id = b.propietario_id JOIN planes p ON p.id = b.plan_id ORDER BY b.created_at DESC')->fetchAll();
page_start('Bodegas', 'bodegas', 'general');
page_title('Bodegas de la plataforma', count($rows) . ' bodegas registradas.');
?>
<div class="table-wrap"><div class="table-responsive"><table class="table align-middle">
  <thead><tr><th>Bodega</th><th>Propietario</th><th>Plan</th><th>Personas</th><th>Productos</th><th>Creada</th><th>Estado</th><th class="text-end">Acción</th></tr></thead><tbody>
  <?php foreach ($rows as $b): $act = $b['estado'] === 'activa'; ?>
    <tr><td><strong><?= e($b['nombre']) ?></strong></td><td><?= e($b['prop']) ?><div class="small text-secondary">@<?= e($b['prop_user']) ?></div></td><td><?= e($b['plan']) ?></td>
      <td><?= (int)$b['n_usr'] ?></td><td><?= (int)$b['n_prod'] ?></td><td class="small"><?= fecha_mx($b['created_at'], false) ?></td>
      <td><span class="badge text-bg-<?= $act ? 'success' : 'secondary' ?>"><?= e(ucfirst($b['estado'])) ?></span></td>
      <td class="text-end"><form method="post" <?= $act ? 'data-confirm="¿Suspender esta bodega? Sus usuarios no podrán entrar hasta que la reactives."' : '' ?>>
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="estado" value="<?= $act ? 'suspendida' : 'activa' ?>">
        <button class="btn btn-sm <?= $act ? 'btn-outline-danger' : 'btn-outline-dark' ?>"><?= $act ? 'Suspender' : 'Reactivar' ?></button></form></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="8"><div class="empty"><i class="bi bi-buildings"></i>Aún no hay bodegas.</div></td></tr><?php endif; ?>
</tbody></table></div></div>
<?php page_end();
