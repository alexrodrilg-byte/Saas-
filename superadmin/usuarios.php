<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
csrf_check();
$me = require_general();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = post_int('id'); $acc = post('accion');
    $t = q('SELECT id, nombre_completo, es_admin_general FROM usuarios WHERE id = ?', [$id])->fetch();
    if (!$t || $t['es_admin_general'] || $t['id'] == $me['id']) { flash('danger', 'No se puede modificar esa cuenta.'); }
    elseif ($acc === 'suspender' || $acc === 'activar') {
        q('UPDATE usuarios SET estado = ? WHERE id = ?', [$acc === 'activar' ? 'activo' : 'suspendido', $id]);
        flash('success', 'Cuenta de ' . $t['nombre_completo'] . ($acc === 'activar' ? ' reactivada.' : ' suspendida.'));
    } elseif ($acc === 'reset') {
        $tmp = substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(12))), 0, 10);
        q('UPDATE usuarios SET password_hash = ? WHERE id = ?', [password_hash($tmp, PASSWORD_DEFAULT), $id]);
        flash('warning', 'Contraseña temporal de ' . $t['nombre_completo'] . ': ' . $tmp . ' (anótala ahora; no se volverá a mostrar).');
    }
    redirect('superadmin/usuarios.php');
}
$rows = q('SELECT u.*, (SELECT COUNT(*) FROM bodega_usuarios WHERE usuario_id = u.id) AS n_bod,
           (SELECT GROUP_CONCAT(CONCAT(b.nombre, " (", r.nombre, ")") SEPARATOR ", ") FROM bodega_usuarios bu JOIN bodegas b ON b.id = bu.bodega_id JOIN roles r ON r.id = bu.rol_id WHERE bu.usuario_id = u.id) AS detalle
           FROM usuarios u WHERE u.es_admin_general = 0 ORDER BY u.created_at DESC')->fetchAll();
page_start('Usuarios', 'usuarios', 'general');
page_title('Usuarios de la plataforma', count($rows) . ' cuentas.');
?>
<div class="table-wrap"><div class="table-responsive"><table class="table align-middle">
  <thead><tr><th>Usuario</th><th>Bodegas y rol</th><th>Último acceso</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead><tbody>
  <?php foreach ($rows as $x): $act = $x['estado'] === 'activo'; ?>
    <tr><td><strong><?= e($x['nombre_completo']) ?></strong><div class="small text-secondary">@<?= e($x['usuario']) ?> · <?= e($x['email']) ?></div></td>
      <td class="small"><?= e($x['detalle'] ?: 'Sin bodegas') ?></td><td class="small"><?= fecha_mx($x['ultimo_acceso']) ?></td>
      <td><span class="badge text-bg-<?= $act ? 'success' : 'secondary' ?>"><?= e(ucfirst($x['estado'])) ?></span></td>
      <td class="text-end text-nowrap">
        <form method="post" class="d-inline" data-confirm="¿Generar una nueva contraseña temporal para <?= e($x['nombre_completo']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><input type="hidden" name="accion" value="reset"><button class="btn btn-sm btn-outline-dark">Restablecer clave</button></form>
        <form method="post" class="d-inline" <?= $act ? 'data-confirm="¿Suspender la cuenta de ' . e($x['nombre_completo']) . '?"' : '' ?>><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><input type="hidden" name="accion" value="<?= $act ? 'suspender' : 'activar' ?>">
          <button class="btn btn-sm <?= $act ? 'btn-outline-danger' : 'btn-outline-dark' ?>"><?= $act ? 'Suspender' : 'Reactivar' ?></button></form></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="5"><div class="empty"><i class="bi bi-people"></i>Aún no hay usuarios.</div></td></tr><?php endif; ?>
</tbody></table></div></div>
<?php page_end();
