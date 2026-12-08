<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
csrf_check();
$c = require_bodega('inventario.editar');
$bid = (int)$c['id'];

/** Devuelve el id si pertenece a esta bodega, si no null (evita referenciar datos de otra bodega). */
function ubic(string $tabla, $id, int $bid): ?int {
    $id = (int)$id; if ($id <= 0) return null;
    return q("SELECT id FROM $tabla WHERE id = ? AND bodega_id = ?", [$id, $bid])->fetchColumn() ? $id : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acc = post('accion');
    try {
        if ($acc === 'crear' || $acc === 'editar') {
            $nombre = post('nombre'); $sku = post('sku'); $cat = post('categoria'); $stock = post('stock');
            $sec = ubic('secciones', $_POST['seccion_id'] ?? 0, $bid); $niv = ubic('niveles', $_POST['nivel_id'] ?? 0, $bid);
            if ($nombre === '' || mb_strlen($nombre) > 100) throw new UserError('El nombre es obligatorio (máximo 100 caracteres).');
            if (mb_strlen($sku) > 50) throw new UserError('El SKU es demasiado largo (máximo 50).');
            if (!in_array($cat, ['Herramienta', 'Consumible'], true)) throw new UserError('Categoría inválida.');
            if (!ctype_digit($stock) || (int)$stock > 1000000) throw new UserError('El stock debe ser un número entero de 0 en adelante.');
            if ($acc === 'crear') {
                $n = plan_usage($bid)['productos'];
                if ($n >= (int)$c['max_productos']) throw new UserError('Alcanzaste el límite de ' . number_format((int)$c['max_productos']) . ' productos del ' . $c['plan_nombre'] . '.');
                q('INSERT INTO productos (bodega_id, nombre, sku, categoria, stock_actual, seccion_id, nivel_id) VALUES (?,?,?,?,?,?,?)',
                  [$bid, $nombre, $sku ?: null, $cat, (int)$stock, $sec, $niv]);
                flash('success', "$cat \"$nombre\" agregado al inventario.");
            } else {
                $id = post_int('id');
                $ok = q('UPDATE productos SET nombre=?, sku=?, categoria=?, stock_actual=?, seccion_id=?, nivel_id=? WHERE id=? AND bodega_id=?',
                        [$nombre, $sku ?: null, $cat, (int)$stock, $sec, $niv, $id, $bid])->rowCount();
                flash('success', 'Producto actualizado.');
            }
        } elseif ($acc === 'eliminar') {
            q('DELETE FROM productos WHERE id = ? AND bodega_id = ?', [post_int('id'), $bid]);
            flash('success', 'Producto eliminado junto con su historial de movimientos.');
        }
    } catch (UserError $ex) { flash('danger', $ex->getMessage()); }
    catch (PDOException $ex) { if (is_dup($ex)) flash('danger', 'Ya existe otro producto con ese SKU en esta bodega.'); else throw $ex; }
    redirect('app/productos.php' . (get('q') !== '' ? '?q=' . urlencode(get('q')) : ''));
}

$qtxt = get('q'); $page = max(1, (int)get('page')); $per = 50;
$where = 'p.bodega_id = ?'; $par = [$bid];
if ($qtxt !== '') { $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $qtxt) . '%'; $where .= ' AND (p.nombre LIKE ? OR p.sku LIKE ?)'; array_push($par, $like, $like); }
$total = (int)q("SELECT COUNT(*) FROM productos p WHERE $where", $par)->fetchColumn();
$pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages); $off = ($page - 1) * $per;
$rows = q("SELECT p.*, s.nombre AS seccion, n.nombre AS nivel FROM productos p LEFT JOIN secciones s ON s.id = p.seccion_id LEFT JOIN niveles n ON n.id = p.nivel_id
           WHERE $where ORDER BY p.nombre LIMIT $per OFFSET $off", $par)->fetchAll();
$secs = q('SELECT id, nombre FROM secciones WHERE bodega_id = ? ORDER BY CAST(nombre AS UNSIGNED), nombre', [$bid])->fetchAll();
$nivs = q('SELECT id, nombre FROM niveles WHERE bodega_id = ? ORDER BY CAST(nombre AS UNSIGNED), nombre', [$bid])->fetchAll();
$uso = plan_usage($bid);

function campos_producto(array $secs, array $nivs): void { ?>
  <div class="row g-3">
    <div class="col-md-8"><label class="form-label">Nombre</label><input class="form-control" name="nombre" required maxlength="100"></div>
    <div class="col-md-4"><label class="form-label">Categoría</label>
      <select class="form-select" name="categoria"><option value="Herramienta">Herramienta (activo)</option><option value="Consumible">Consumible (se gasta)</option></select></div>
    <div class="col-md-6"><label class="form-label">SKU / Etiqueta <span class="text-secondary fw-normal">(opcional)</span></label><input class="form-control" name="sku" maxlength="50"></div>
    <div class="col-md-6"><label class="form-label">Stock</label><input class="form-control" type="number" name="stock" min="0" max="1000000" value="1" required></div>
    <div class="col-md-6"><label class="form-label">Sección / Rack</label>
      <select class="form-select" name="seccion_id"><option value="">Sin ubicar</option><?php foreach ($secs as $s) echo '<option value="' . (int)$s['id'] . '">' . e($s['nombre']) . '</option>'; ?></select></div>
    <div class="col-md-6"><label class="form-label">Nivel</label>
      <select class="form-select" name="nivel_id"><option value="">Sin ubicar</option><?php foreach ($nivs as $n) echo '<option value="' . (int)$n['id'] . '">' . e($n['nombre']) . '</option>'; ?></select></div>
  </div>
<?php }

page_start('Productos', 'productos');
page_title('Productos', 'Alta, edición y baja de herramientas y consumibles.',
    '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#mNuevo"><i class="bi bi-plus-lg"></i> Nuevo producto</button>');
?>
<form class="row g-2 mb-3" method="get">
  <div class="col-sm-8 col-md-6"><input class="form-control" type="search" name="q" value="<?= e($qtxt) ?>" placeholder="Buscar por nombre o SKU…"></div>
  <div class="col-auto"><button class="btn btn-dark">Buscar</button> <?php if ($qtxt !== ''): ?><a class="btn btn-outline-dark" href="<?= url('app/productos.php') ?>">Limpiar</a><?php endif; ?></div>
  <div class="col text-end small text-secondary align-self-center"><?= $uso['productos'] ?> de <?= number_format((int)$c['max_productos']) ?> productos del plan</div>
</form>
<div class="table-wrap"><div class="table-responsive"><table class="table table-hover align-middle">
  <thead><tr><th>SKU</th><th>Producto</th><th>Categoría</th><th>Ubicación</th><th>Stock</th><th class="text-end">Acciones</th></tr></thead><tbody>
  <?php foreach ($rows as $r):
      $low = $r['categoria'] === 'Consumible' && $r['stock_actual'] <= 3;
      $edit = json_encode(['id' => $r['id'], 'nombre' => $r['nombre'], 'sku' => $r['sku'], 'categoria' => $r['categoria'], 'stock' => $r['stock_actual'],
                           'seccion_id' => $r['seccion_id'], 'nivel_id' => $r['nivel_id']], JSON_UNESCAPED_UNICODE); ?>
    <tr><td><?= $r['sku'] ? '<strong>' . e($r['sku']) . '</strong>' : '<span class="text-secondary">—</span>' ?></td>
      <td><?= e($r['nombre']) ?></td><td><?= cat_badge($r['categoria']) ?></td><td><?= loc_tag($r['seccion'], $r['nivel']) ?></td>
      <td><span class="stock-pill <?= $low ? 'low' : '' ?>"><?= (int)$r['stock_actual'] ?></span></td>
      <td class="text-end text-nowrap">
        <button class="btn btn-sm btn-outline-dark" data-bs-toggle="modal" data-bs-target="#mEditar" data-edit="<?= e($edit) ?>" aria-label="Editar <?= e($r['nombre']) ?>"><i class="bi bi-pencil"></i></button>
        <form class="d-inline" method="post" data-confirm="¿Eliminar &quot;<?= e($r['nombre']) ?>&quot; y todo su historial de movimientos? Esta acción no se puede deshacer.">
          <?= csrf_field() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="btn btn-sm btn-outline-danger" aria-label="Eliminar <?= e($r['nombre']) ?>"><i class="bi bi-trash"></i></button></form></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="6"><div class="empty"><i class="bi bi-inboxes"></i>No hay productos que coincidan.</div></td></tr><?php endif; ?>
</tbody></table></div></div>
<?php if ($pages > 1): ?><nav class="mt-3"><ul class="pagination justify-content-center flex-wrap">
  <?php for ($i = 1; $i <= $pages; $i++): ?><li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="?page=<?= $i ?><?= $qtxt !== '' ? '&q=' . urlencode($qtxt) : '' ?>"><?= $i ?></a></li><?php endfor; ?>
</ul></nav><?php endif; ?>

<div class="modal fade" id="mNuevo" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-centered"><form class="modal-content" method="post">
  <?= csrf_field() ?><input type="hidden" name="accion" value="crear">
  <div class="modal-header"><h5 class="modal-title">Nuevo producto</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
  <div class="modal-body"><?php campos_producto($secs, $nivs); ?></div>
  <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Agregar al inventario</button></div>
</form></div></div>
<div class="modal fade" id="mEditar" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-centered"><form class="modal-content" method="post">
  <?= csrf_field() ?><input type="hidden" name="accion" value="editar"><input type="hidden" name="id">
  <div class="modal-header"><h5 class="modal-title">Editar producto</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
  <div class="modal-body"><?php campos_producto($secs, $nivs); ?></div>
  <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Guardar cambios</button></div>
</form></div></div>
<?php page_end();
