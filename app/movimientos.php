<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
csrf_check();
$u = require_login();
$c = require_bodega('movimientos');
$bid = (int)$c['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo = post('tipo'); $pid = post_int('producto_id'); $eid = post_int('empleado_id'); $cant = post('cantidad'); $obs = post('observaciones');
    $pdo = db();
    try {
        if (!in_array($tipo, ['entrada', 'salida'], true)) throw new UserError('Tipo de movimiento inválido.');
        if (!ctype_digit($cant) || (int)$cant < 1 || (int)$cant > 100000) throw new UserError('La cantidad debe ser un entero mayor a 0.');
        if (mb_strlen($obs) > 255) throw new UserError('Las observaciones son demasiado largas.');
        $cant = (int)$cant;
        if ($tipo === 'salida' && $eid <= 0) throw new UserError('Selecciona el técnico que retira el material.');
        if ($eid > 0 && !q('SELECT 1 FROM empleados WHERE id = ? AND bodega_id = ?', [$eid, $bid])->fetch()) throw new UserError('Técnico no válido.');

        $pdo->beginTransaction();
        $p = q('SELECT id, nombre, categoria, stock_actual FROM productos WHERE id = ? AND bodega_id = ? FOR UPDATE', [$pid, $bid])->fetch();
        if (!$p) { $pdo->rollBack(); throw new UserError('Selecciona un producto de la lista.'); }
        if ($p['categoria'] === 'Consumible') {                       // los consumibles sí cambian el stock
            if ($tipo === 'salida' && $p['stock_actual'] < $cant) { $pdo->rollBack(); throw new UserError('Stock insuficiente: solo quedan ' . $p['stock_actual'] . ' de "' . $p['nombre'] . '".'); }
            q('UPDATE productos SET stock_actual = stock_actual ' . ($tipo === 'salida' ? '-' : '+') . ' ? WHERE id = ?', [$cant, $pid]);
        }                                                              // las herramientas son préstamos: no cambian el stock
        q('INSERT INTO movimientos (bodega_id, producto_id, empleado_id, usuario_id, tipo_movimiento, cantidad, observaciones) VALUES (?,?,?,?,?,?,?)',
          [$bid, $pid, $eid ?: null, $u['id'], $tipo, $cant, $obs ?: null]);
        $pdo->commit();
        flash('success', ucfirst($tipo) . ' registrada: ' . $cant . ' × ' . $p['nombre'] . '.');
    } catch (UserError $ex) { flash('danger', $ex->getMessage()); }
    catch (Throwable $t) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $t; }
    redirect('app/movimientos.php');
}

$emps = q('SELECT id, nombre FROM empleados WHERE bodega_id = ? AND activo = 1 ORDER BY nombre', [$bid])->fetchAll();
$ft = get('tipo'); $ff = get('fecha');
$where = 'm.bodega_id = ?'; $par = [$bid];
if (in_array($ft, ['entrada', 'salida'], true)) { $where .= ' AND m.tipo_movimiento = ?'; $par[] = $ft; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $ff)) { $where .= ' AND DATE(m.fecha_hora) = ?'; $par[] = $ff; }
$hist = q("SELECT m.*, p.nombre AS producto, p.sku, p.categoria, e.nombre AS empleado, us.nombre_completo AS capturo
           FROM movimientos m JOIN productos p ON p.id = m.producto_id
           LEFT JOIN empleados e ON e.id = m.empleado_id LEFT JOIN usuarios us ON us.id = m.usuario_id
           WHERE $where ORDER BY m.fecha_hora DESC, m.id DESC LIMIT 100", $par)->fetchAll();

page_start('Movimientos', 'movimientos');
page_title('Movimientos', 'Registra préstamos, consumos, devoluciones y reabastecimientos.');
?>
<div class="row g-4">
  <div class="col-lg-5"><div class="card"><div class="card-header">Registrar movimiento</div><div class="card-body">
    <form method="post" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="movTipo">Tipo</label>
        <select class="form-select" name="tipo" id="movTipo"><option value="salida">Salida · préstamo o consumo</option><option value="entrada">Entrada · devolución o reabastecimiento</option></select></div>
      <div class="mb-3"><label class="form-label" for="prodTxt">Elemento <span class="text-secondary fw-normal">(escribe para buscar)</span></label>
        <div class="autocomplete"><input class="form-control" type="text" id="prodTxt" placeholder="Ej: pinzas…" autocomplete="off" required>
          <input type="hidden" name="producto_id"><div class="ac-list"></div></div></div>
      <div class="row g-3 mb-3">
        <div class="col-8"><label class="form-label" id="movEmpLabel" for="movEmp">Técnico que retira</label>
          <select class="form-select" name="empleado_id" id="movEmp" required><option value="">— Selecciona —</option>
            <?php foreach ($emps as $e) echo '<option value="' . (int)$e['id'] . '">' . e($e['nombre']) . '</option>'; ?></select></div>
        <div class="col-4"><label class="form-label" for="cant">Cantidad</label><input class="form-control" type="number" name="cantidad" id="cant" min="1" value="1" required></div>
      </div>
      <div class="mb-4"><label class="form-label" for="obs">Observaciones <span class="text-secondary fw-normal">(opcional)</span></label><input class="form-control" name="observaciones" id="obs" maxlength="255"></div>
      <button class="btn btn-primary btn-lg w-100">Guardar movimiento</button>
      <p class="form-text mt-2 mb-0">Los consumibles descuentan o suman stock. Las herramientas se prestan y regresan sin cambiar el total.</p>
    </form></div></div></div>
  <div class="col-lg-7">
    <form class="row g-2 mb-3" method="get">
      <div class="col-sm-4"><select class="form-select" name="tipo"><option value="">Todos los tipos</option><option value="salida" <?= $ft === 'salida' ? 'selected' : '' ?>>Salidas</option><option value="entrada" <?= $ft === 'entrada' ? 'selected' : '' ?>>Entradas</option></select></div>
      <div class="col-sm-4"><input class="form-control" type="date" name="fecha" value="<?= e($ff) ?>"></div>
      <div class="col-auto"><button class="btn btn-dark">Filtrar</button> <a class="btn btn-outline-dark" href="<?= url('app/movimientos.php') ?>">Limpiar</a></div>
    </form>
    <div class="table-wrap"><div class="table-responsive"><table class="table table-hover table-sm align-middle">
      <thead><tr><th>Fecha</th><th>Tipo</th><th>Elemento</th><th>Cant.</th><th>Técnico</th><th>Capturó</th></tr></thead><tbody>
      <?php foreach ($hist as $m): ?>
        <tr><td class="small text-nowrap"><?= fecha_mx($m['fecha_hora']) ?></td>
          <td><span class="badge text-bg-<?= $m['tipo_movimiento'] === 'salida' ? 'warning' : 'success' ?>"><?= e(ucfirst($m['tipo_movimiento'])) ?></span></td>
          <td><?= e($m['producto']) ?><?php if ($m['observaciones']): ?><div class="small text-secondary"><?= e($m['observaciones']) ?></div><?php endif; ?></td>
          <td><strong><?= (int)$m['cantidad'] ?></strong></td><td><?= e($m['empleado'] ?? '—') ?></td><td class="small text-secondary"><?= e($m['capturo'] ?? '—') ?></td></tr>
      <?php endforeach; if (!$hist): ?><tr><td colspan="6"><div class="empty"><i class="bi bi-inbox"></i>Sin movimientos para este filtro.</div></td></tr><?php endif; ?>
    </tbody></table></div></div>
    <p class="small text-secondary mt-2">Se muestran los 100 movimientos más recientes.</p>
  </div>
</div>
<?php page_end();
