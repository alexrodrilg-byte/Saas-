<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
csrf_check();
$c = require_bodega('ubicaciones');
$bid = (int)$c['id'];
$MAP = ['seccion' => ['tabla' => 'secciones', 'col' => 'seccion_id', 'et' => 'Sección / Rack'], 'nivel' => ['tabla' => 'niveles', 'col' => 'nivel_id', 'et' => 'Nivel']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo = post('tipo'); $acc = post('accion');
    try {
        if (!isset($MAP[$tipo])) throw new UserError('Tipo de ubicación inválido.');
        $t = $MAP[$tipo]['tabla']; $nombre = post('nombre');
        if ($acc !== 'eliminar' && ($nombre === '' || mb_strlen($nombre) > 50)) throw new UserError('El nombre es obligatorio (máximo 50 caracteres).');
        if ($acc === 'crear') { q("INSERT INTO $t (bodega_id, nombre) VALUES (?,?)", [$bid, $nombre]); flash('success', 'Ubicación agregada.'); }
        elseif ($acc === 'renombrar') { q("UPDATE $t SET nombre = ? WHERE id = ? AND bodega_id = ?", [$nombre, post_int('id'), $bid]); flash('success', 'Ubicación renombrada.'); }
        elseif ($acc === 'eliminar') { q("DELETE FROM $t WHERE id = ? AND bodega_id = ?", [post_int('id'), $bid]); flash('success', 'Ubicación eliminada. Los productos que tenía quedaron "sin ubicar".'); }
    } catch (UserError $ex) { flash('danger', $ex->getMessage()); }
    catch (PDOException $ex) { if (is_dup($ex)) flash('danger', 'Ya existe una ubicación con ese nombre.'); else throw $ex; }
    redirect('app/ubicaciones.php');
}

page_start('Ubicaciones', 'ubicaciones');
page_title('Racks y niveles', 'Define el catálogo de ubicaciones donde se guardan tus productos.');
echo '<div class="row g-4">';
foreach ($MAP as $tipo => $m) {
    $rows = q("SELECT x.id, x.nombre, (SELECT COUNT(*) FROM productos p WHERE p.{$m['col']} = x.id) AS n
               FROM {$m['tabla']} x WHERE x.bodega_id = ? ORDER BY CAST(x.nombre AS UNSIGNED), x.nombre", [$bid])->fetchAll(); ?>
  <div class="col-lg-6"><div class="card h-100"><div class="card-header"><?= e($m['et']) ?> <span class="text-secondary fs-6 fw-normal">· <?= count($rows) ?></span></div>
    <div class="card-body border-bottom"><form method="post" class="d-flex gap-2"><?= csrf_field() ?>
      <input type="hidden" name="accion" value="crear"><input type="hidden" name="tipo" value="<?= $tipo ?>">
      <input class="form-control" name="nombre" maxlength="50" required placeholder="Nuevo nombre (Ej: 5)" aria-label="Nombre"><button class="btn btn-primary text-nowrap">Agregar</button></form></div>
    <ul class="list-group list-group-flush">
    <?php foreach ($rows as $r): ?>
      <li class="list-group-item d-flex align-items-center gap-2">
        <form method="post" class="d-flex gap-2 flex-grow-1 align-items-center"><?= csrf_field() ?>
          <input type="hidden" name="accion" value="renombrar"><input type="hidden" name="tipo" value="<?= $tipo ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <input class="form-control form-control-sm" style="max-width:150px" name="nombre" value="<?= e($r['nombre']) ?>" maxlength="50" required aria-label="Renombrar <?= e($r['nombre']) ?>">
          <button class="btn btn-sm btn-outline-dark" title="Guardar nombre"><i class="bi bi-check2"></i></button>
          <span class="small text-secondary ms-auto"><?= (int)$r['n'] ?> productos</span></form>
        <form method="post" data-confirm="¿Eliminar &quot;<?= e($r['nombre']) ?>&quot;? Sus <?= (int)$r['n'] ?> productos quedarán sin ubicar."><?= csrf_field() ?>
          <input type="hidden" name="accion" value="eliminar"><input type="hidden" name="tipo" value="<?= $tipo ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="btn btn-sm btn-outline-danger" aria-label="Eliminar <?= e($r['nombre']) ?>"><i class="bi bi-trash"></i></button></form></li>
    <?php endforeach; if (!$rows): ?><li class="list-group-item"><div class="empty py-3">Sin registros</div></li><?php endif; ?>
    </ul></div></div>
<?php }
echo '</div>';
page_end();
