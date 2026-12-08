<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
csrf_check();
$u = require_login();
$c = require_bodega('usuarios.ver');
$bid = (int)$c['id']; $mi = (int)$c['rol_nivel'];

/** Rol asignable (solo niveles inferiores al propio) o null. */
function rol_valido(int $rid, int $mi): ?array {
    $r = q('SELECT id, nombre, nivel FROM roles WHERE id = ? AND nivel > ?', [$rid, $mi])->fetch();
    return $r ?: null;
}
function hay_cupo(array $c): bool { return plan_usage((int)$c['id'])['usuarios'] < (int)$c['max_usuarios']; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acc = post('accion');
    try {
        if ($acc === 'agregar_existente' || $acc === 'crear_nuevo') {
            $rol = rol_valido(post_int('rol_id'), $mi);
            if (!$rol) throw new UserError('No puedes asignar ese rol: solo puedes dar acceso a niveles por debajo del tuyo.');
            if (!hay_cupo($c)) throw new UserError('El ' . $c['plan_nombre'] . ' permite hasta ' . $c['max_usuarios'] . ' personas con acceso por bodega.');
            if ($acc === 'agregar_existente') {
                $id = post('identificador');
                $t = q('SELECT id, estado, es_admin_general, nombre_completo FROM usuarios WHERE usuario = ? OR email = ? LIMIT 1', [$id, $id])->fetch();
                if (!$t || $t['estado'] !== 'activo' || $t['es_admin_general']) throw new UserError('No se encontró una cuenta activa con ese usuario o correo.');
                q('INSERT INTO bodega_usuarios (bodega_id, usuario_id, rol_id, agregado_por) VALUES (?,?,?,?)', [$bid, $t['id'], $rol['id'], $u['id']]);
                flash('success', $t['nombre_completo'] . ' ahora tiene acceso como ' . $rol['nombre'] . '.');
            } else {
                $n = post('nombre'); $us = strtolower(post('usuario')); $em = strtolower(post('email')); $pw = (string)($_POST['password'] ?? '');
                if (mb_strlen($n) < 3) throw new UserError('Escribe el nombre completo.');
                if (!preg_match('/^[a-z0-9._-]{3,30}$/', $us)) throw new UserError('Usuario inválido (3 a 30 caracteres: minúsculas, números, . _ -).');
                if (!filter_var($em, FILTER_VALIDATE_EMAIL)) throw new UserError('Correo inválido.');
                if (strlen($pw) < 8) throw new UserError('La contraseña temporal debe tener al menos 8 caracteres.');
                $pdo = db(); $pdo->beginTransaction();
                try {
                    q('INSERT INTO usuarios (usuario, email, nombre_completo, password_hash) VALUES (?,?,?,?)', [$us, $em, $n, password_hash($pw, PASSWORD_DEFAULT)]);
                    $nid = (int)$pdo->lastInsertId();
                    q('INSERT INTO bodega_usuarios (bodega_id, usuario_id, rol_id, agregado_por) VALUES (?,?,?,?)', [$bid, $nid, $rol['id'], $u['id']]);
                    $pdo->commit();
                } catch (Throwable $t) { $pdo->rollBack(); throw $t; }
                flash('success', "Cuenta creada para $n con rol {$rol['nombre']}. Comparte con la persona su usuario \"$us\" y la contraseña temporal.");
            }
        } elseif ($acc === 'cambiar_rol' || $acc === 'quitar') {
            $t = q('SELECT bu.id, bu.usuario_id, r.nivel, us.nombre_completo FROM bodega_usuarios bu JOIN roles r ON r.id = bu.rol_id JOIN usuarios us ON us.id = bu.usuario_id
                    WHERE bu.id = ? AND bu.bodega_id = ?', [post_int('mid'), $bid])->fetch();
            if (!$t) throw new UserError('Acceso no encontrado.');
            if ((int)$t['nivel'] <= $mi) throw new UserError('No puedes modificar a alguien de tu mismo nivel o superior.');
            if ($acc === 'quitar') {
                q('DELETE FROM bodega_usuarios WHERE id = ?', [$t['id']]);
                flash('success', 'Se quitó el acceso de ' . $t['nombre_completo'] . '.');
            } else {
                $rol = rol_valido(post_int('rol_id'), $mi);
                if (!$rol) throw new UserError('No puedes asignar ese rol.');
                q('UPDATE bodega_usuarios SET rol_id = ? WHERE id = ?', [$rol['id'], $t['id']]);
                flash('success', 'Rol de ' . $t['nombre_completo'] . ' cambiado a ' . $rol['nombre'] . '.');
            }
        }
    } catch (UserError $ex) { flash('danger', $ex->getMessage()); }
    catch (PDOException $ex) { if (is_dup($ex)) flash('danger', 'Ese usuario o correo ya existe, o la persona ya tiene acceso a esta bodega.'); else throw $ex; }
    redirect('app/usuarios.php');
}

$miembros = q('SELECT bu.id AS mid, us.nombre_completo, us.usuario, us.email, r.id AS rol_id, r.nombre AS rol, r.codigo, r.nivel, bu.created_at, ag.nombre_completo AS agregado_por
               FROM bodega_usuarios bu JOIN usuarios us ON us.id = bu.usuario_id JOIN roles r ON r.id = bu.rol_id LEFT JOIN usuarios ag ON ag.id = bu.agregado_por
               WHERE bu.bodega_id = ? ORDER BY r.nivel, us.nombre_completo', [$bid])->fetchAll();
$asignables = assignable_roles($c);
$uso = plan_usage($bid);

page_start('Accesos', 'usuarios');
page_title('Accesos y jerarquía', 'Quién puede entrar a esta bodega y qué puede hacer. Solo puedes gestionar a quienes están por debajo de tu nivel.');
?>
<div class="row g-4">
  <div class="col-xl-8">
    <div class="table-wrap"><div class="table-responsive"><table class="table align-middle">
      <thead><tr><th>Persona</th><th>Rol</th><th>Desde</th><th class="text-end">Gestión</th></tr></thead><tbody>
      <?php foreach ($miembros as $m): $gestionable = $m['nivel'] > $mi; ?>
        <tr><td><strong><?= e($m['nombre_completo']) ?></strong><?= $m['usuario'] === $u['usuario'] ? ' <span class="badge text-bg-light border">tú</span>' : '' ?>
            <div class="small text-secondary">@<?= e($m['usuario']) ?> · <?= e($m['email']) ?></div></td>
          <td><span class="role-pill role-<?= e($m['codigo']) ?>"><?= e($m['rol']) ?></span></td>
          <td class="small text-secondary"><?= fecha_mx($m['created_at'], false) ?><?= $m['agregado_por'] ? '<br>por ' . e($m['agregado_por']) : '' ?></td>
          <td class="text-end">
          <?php if ($gestionable): ?>
            <form method="post" class="d-inline-flex gap-1 align-items-center"><?= csrf_field() ?><input type="hidden" name="accion" value="cambiar_rol"><input type="hidden" name="mid" value="<?= (int)$m['mid'] ?>">
              <select class="form-select form-select-sm" name="rol_id" aria-label="Rol de <?= e($m['nombre_completo']) ?>" style="width:auto">
                <?php foreach ($asignables as $r) echo '<option value="' . (int)$r['id'] . '"' . ((int)$r['id'] === (int)$m['rol_id'] ? ' selected' : '') . '>' . e($r['nombre']) . '</option>'; ?></select>
              <button class="btn btn-sm btn-outline-dark">Cambiar</button></form>
            <form method="post" class="d-inline" data-confirm="¿Quitar el acceso de <?= e($m['nombre_completo']) ?> a esta bodega?"><?= csrf_field() ?><input type="hidden" name="accion" value="quitar"><input type="hidden" name="mid" value="<?= (int)$m['mid'] ?>">
              <button class="btn btn-sm btn-outline-danger" aria-label="Quitar acceso"><i class="bi bi-person-x"></i></button></form>
          <?php else: ?><span class="small text-secondary"><i class="bi bi-lock"></i> Nivel igual o superior</span><?php endif; ?></td></tr>
      <?php endforeach; ?></tbody></table></div></div>
  </div>
  <div class="col-xl-4">
    <div class="card mb-4"><div class="card-header">Dar acceso</div><div class="card-body">
      <?= usage_bar('Personas con acceso', $uso['usuarios'], (int)$c['max_usuarios']) ?>
      <?php if (!$asignables): ?><p class="mb-0 text-secondary">Tu rol no permite dar acceso a otras personas.</p>
      <?php elseif (!hay_cupo($c)): ?><div class="alert alert-warning mb-0">Alcanzaste el límite de personas del <?= e($c['plan_nombre']) ?>.</div>
      <?php else: ?>
      <ul class="nav nav-pills mb-3" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tNuevo" type="button">Crear cuenta</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tExist" type="button">Cuenta existente</button></li>
      </ul>
      <div class="tab-content">
        <div class="tab-pane fade show active" id="tNuevo">
          <form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="accion" value="crear_nuevo">
            <div class="mb-2"><label class="form-label">Nombre completo</label><input class="form-control" name="nombre" required maxlength="100"></div>
            <div class="row g-2 mb-2"><div class="col-6"><label class="form-label">Usuario</label><input class="form-control" name="usuario" required pattern="[a-z0-9._\-]{3,30}"></div>
              <div class="col-6"><label class="form-label">Correo</label><input class="form-control" type="email" name="email" required></div></div>
            <div class="mb-2"><label class="form-label">Contraseña temporal</label><input class="form-control" type="text" name="password" required minlength="8" autocomplete="off"></div>
            <div class="mb-3"><label class="form-label">Rol</label><select class="form-select" name="rol_id"><?php foreach ($asignables as $r) echo '<option value="' . (int)$r['id'] . '">' . e($r['nombre']) . '</option>'; ?></select></div>
            <button class="btn btn-primary w-100">Crear y dar acceso</button></form></div>
        <div class="tab-pane fade" id="tExist">
          <form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="accion" value="agregar_existente">
            <div class="mb-2"><label class="form-label">Usuario o correo de la cuenta</label><input class="form-control" name="identificador" required></div>
            <div class="mb-3"><label class="form-label">Rol</label><select class="form-select" name="rol_id"><?php foreach ($asignables as $r) echo '<option value="' . (int)$r['id'] . '">' . e($r['nombre']) . '</option>'; ?></select></div>
            <button class="btn btn-primary w-100">Dar acceso</button></form></div>
      </div>
      <?php endif; ?>
    </div></div>
    <div class="card"><div class="card-header">Niveles de la jerarquía</div><div class="card-body d-grid gap-2">
      <?php foreach (q('SELECT * FROM roles ORDER BY nivel')->fetchAll() as $r): ?>
        <div class="role-card"><span class="role-pill role-<?= e($r['codigo']) ?>"><?= e($r['nombre']) ?></span><div class="small mt-1"><?= e($r['descripcion']) ?></div></div>
      <?php endforeach; ?></div></div>
  </div>
</div>
<?php page_end();
