<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
$u = require_login();
if ($u['es_admin_general']) redirect('superadmin/index.php');

$mis = q('SELECT b.id, b.nombre, b.descripcion, b.estado, b.propietario_id, r.nombre AS rol, r.codigo AS rol_codigo, p.nombre AS plan,
                 (SELECT COUNT(*) FROM productos WHERE bodega_id = b.id) AS n_prod,
                 (SELECT COUNT(*) FROM bodega_usuarios WHERE bodega_id = b.id) AS n_usr
          FROM bodega_usuarios bu JOIN bodegas b ON b.id = bu.bodega_id
          JOIN roles r ON r.id = bu.rol_id JOIN planes p ON p.id = b.plan_id
          WHERE bu.usuario_id = ? ORDER BY b.nombre', [$u['id']])->fetchAll();

$plan = q('SELECT * FROM planes WHERE codigo = "gratuito"')->fetch();
$propias = (int)q('SELECT COUNT(*) FROM bodegas WHERE propietario_id = ?', [$u['id']])->fetchColumn();
$puedeCrear = $propias < (int)$plan['max_bodegas'];

page_start('Mis bodegas', '', 'app');
page_title('Mis bodegas', 'Elige la bodega con la que quieres trabajar.',
    $puedeCrear
      ? '<a class="btn btn-primary" href="' . url('app/nueva_bodega.php') . '"><i class="bi bi-plus-lg"></i> Crear bodega</a>'
      : '<button class="btn btn-primary" disabled title="El plan gratuito incluye una bodega"><i class="bi bi-plus-lg"></i> Crear bodega</button>');
if (!$puedeCrear): ?>
  <div class="alert alert-info d-flex gap-2"><i class="bi bi-info-circle-fill mt-1"></i><div>El <strong>Plan Gratuito</strong> incluye <?= (int)$plan['max_bodegas'] ?> bodega propia por cuenta. Aún puedes ser invitado a las bodegas de otras personas.</div></div>
<?php endif;
if (!$mis): ?>
  <div class="card"><div class="empty"><i class="bi bi-buildings"></i>Todavía no perteneces a ninguna bodega.<div class="mt-3"><a class="btn btn-primary" href="<?= url('app/nueva_bodega.php') ?>">Crear mi primera bodega</a></div></div></div>
<?php else: ?>
  <div class="row g-4">
  <?php foreach ($mis as $b): ?>
    <div class="col-md-6 col-xl-4"><div class="card h-100"><div class="card-body d-flex flex-column">
      <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
        <h2 class="fs-3 mb-0"><?= e($b['nombre']) ?></h2>
        <span class="role-pill role-<?= e($b['rol_codigo']) ?>"><?= e($b['rol']) ?></span>
      </div>
      <p class="text-secondary flex-grow-1"><?= e($b['descripcion'] ?: 'Sin descripción') ?></p>
      <div class="d-flex gap-4 small mb-3"><span><strong><?= (int)$b['n_prod'] ?></strong> productos</span><span><strong><?= (int)$b['n_usr'] ?></strong> personas</span><span class="text-secondary"><?= e($b['plan']) ?></span></div>
      <?php if ($b['estado'] === 'activa'): ?>
        <a class="btn btn-dark" href="<?= url('app/entrar.php?id=' . (int)$b['id']) ?>">Entrar a la bodega</a>
      <?php else: ?>
        <button class="btn btn-outline-secondary" disabled>Bodega suspendida</button>
      <?php endif; ?>
    </div></div></div>
  <?php endforeach; ?>
  </div>
<?php endif;
page_end();
