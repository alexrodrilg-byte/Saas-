<?php
require __DIR__ . '/includes/bootstrap.php';
$u = user();
$home = $u ? home_for($u) : 'registro.php';
html_head('Inventario de bodega en la nube');
?>
<header class="lp-nav">
  <nav class="navbar navbar-expand-md navbar-dark"><div class="container-xxl">
    <?= brand_html() ?>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#lpnav" aria-label="Menú"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="lpnav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link text-light" href="#como">Cómo funciona</a></li>
        <li class="nav-item"><a class="nav-link text-light" href="#roles">Roles y accesos</a></li>
        <li class="nav-item"><a class="nav-link text-light" href="#plan">Plan gratuito</a></li>
      </ul>
      <div class="d-flex gap-2">
        <?php if ($u): ?>
          <a class="btn btn-primary" href="<?= url($home) ?>">Ir a mi cuenta</a>
        <?php else: ?>
          <a class="btn btn-outline-light" href="<?= url('login.php') ?>">Iniciar sesión</a>
          <a class="btn btn-primary" href="<?= url('registro.php') ?>">Crear bodega gratis</a>
        <?php endif; ?>
      </div>
    </div>
  </div></nav>
</header>

<section class="hero">
  <div class="container-xxl"><div class="row align-items-center g-5">
    <div class="col-lg-6">
      <h1 class="display-bn mb-4">Sabe qué hay en tu bodega, dónde está y quién se lo llevó.</h1>
      <p class="lead mb-4">BodegaNube registra herramienta y consumibles por rack y nivel, controla los préstamos a tus técnicos y avisa cuando algo se está acabando. Funciona desde el navegador, sin instalar nada.</p>
      <div class="d-flex flex-wrap gap-2 mb-3">
        <a class="btn btn-primary btn-lg" href="<?= url($home) ?>"><?= $u ? 'Ir a mi cuenta' : 'Crear mi bodega gratis' ?></a>
        <?php if (!$u): ?><a class="btn btn-outline-light btn-lg" href="<?= url('login.php') ?>">Ya tengo cuenta</a><?php endif; ?>
      </div>
      <p class="hero-stats mb-0">Plan gratuito: 1 bodega · hasta 5 personas con acceso · 1,000 productos</p>
    </div>
    <div class="col-lg-6 col-xl-5 offset-xl-1">
      <div class="rack" aria-label="Ejemplo de estantería con productos y ubicaciones">
        <div class="rack-grid">
          <div class="bay"><span class="loc-tag"><span>R2</span><span>N1</span></span><div><div class="bay-name">Pinzas para anillos de seguridad</div><div class="bay-qty">2<small>pzas</small></div></div></div>
          <div class="bay"><span class="loc-tag"><span>R2</span><span>N1</span></span><div><div class="bay-name">Probador de baterías</div><div class="bay-qty">2<small>pzas</small></div></div></div>
          <div class="bay is-low"><span class="loc-tag"><span>R2</span><span>N1</span></span><div><div class="bay-name">Cintas</div><div class="bay-qty">3<small>pzas</small></div><span class="flag">Resurtir</span></div></div>
          <div class="bay"><span class="loc-tag"><span>R2</span><span>N2</span></span><div><div class="bay-name">Limpiador de carburadores</div><div class="bay-qty">4<small>pzas</small></div></div></div>
          <div class="bay"><span class="loc-tag"><span>R2</span><span>N2</span></span><div><div class="bay-name">Gas butano</div><div class="bay-qty">2<small>pzas</small></div></div></div>
          <div class="bay"><span class="loc-tag"><span>R2</span><span>N2</span></span><div><div class="bay-name">WD40</div><div class="bay-qty">1<small>pza</small></div></div></div>
        </div>
      </div>
      <p class="text-center mt-4 mb-0 small" style="color:#9fb0bf">Vista de ejemplo con datos reales de una bodega de mantenimiento eléctrico</p>
    </div>
  </div></div>
</section>

<section class="lp-section" id="como">
  <div class="container-xxl">
    <h2 class="display-bn mb-4">De cero a tu primera salida registrada en tres pasos</h2>
    <div class="row g-4">
      <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <h5 class="display-bn fs-3">1. Crea tu bodega</h5>
        <p class="mb-0">Regístrate y nombra tu bodega. La primera es gratuita y ya trae una sección y un nivel listos para empezar a ubicar productos.</p></div></div></div>
      <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <h5 class="display-bn fs-3">2. Da acceso a tu equipo</h5>
        <p class="mb-0">Agrega personas con un rol según lo que deban hacer: administrar el inventario o solo consultarlo. Cada quien entra con su propio usuario.</p></div></div></div>
      <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <h5 class="display-bn fs-3">3. Registra entradas y salidas</h5>
        <p class="mb-0">Cada préstamo o consumo queda con técnico, hora y quién lo capturó. Imprime la hoja de control diaria o la auditoría de inventario cuando la necesites.</p></div></div></div>
    </div>
  </div>
</section>

<section class="lp-section pt-0" id="roles">
  <div class="container-xxl"><div class="row g-5 align-items-center">
    <div class="col-lg-5">
      <h2 class="display-bn mb-3">Accesos con jerarquía</h2>
      <p>Cada nivel solo puede dar, cambiar o quitar el acceso a los niveles que están debajo de él. Así un administrador nunca puede quitarle el control al propietario.</p>
    </div>
    <div class="col-lg-7"><div class="hier">
      <div class="hier-row"><div><span class="role-pill role-propietario">Propietario</span></div><div>Control total de la bodega: da acceso de Administrador y Consulta, cambia los ajustes y puede eliminar la bodega.</div></div>
      <div class="hier-row"><div><span class="role-pill role-administrador">Administrador</span></div><div>Gestiona productos, movimientos, ubicaciones, técnicos y reportes. Puede dar acceso de Consulta.</div></div>
      <div class="hier-row"><div><span class="role-pill role-consulta">Consulta</span></div><div>Busca productos y ve dónde están y cuánto hay. No modifica nada.</div></div>
    </div></div>
  </div></div>
</section>

<section class="lp-section pt-0" id="plan">
  <div class="container-xxl"><div class="row g-5 align-items-center">
    <div class="col-lg-5 order-lg-2">
      <h2 class="display-bn mb-3">Empieza sin pagar</h2>
      <p>Tu primera bodega es gratuita, sin tarjeta. Esta primera versión de BodegaNube solo incluye el plan gratuito.</p>
    </div>
    <div class="col-lg-5 order-lg-1"><div class="plan-card">
      <h3 class="display-bn mb-1">Plan Gratuito</h3>
      <div class="price mb-3">$0 <small class="fs-6 fw-normal text-secondary">MXN / mes</small></div>
      <ul class="mb-4">
        <li><i class="bi bi-check-lg"></i>1 bodega por cuenta</li>
        <li><i class="bi bi-check-lg"></i>Hasta 5 personas con acceso por bodega</li>
        <li><i class="bi bi-check-lg"></i>Hasta 1,000 productos</li>
        <li><i class="bi bi-check-lg"></i>Roles Propietario, Administrador y Consulta</li>
        <li><i class="bi bi-check-lg"></i>Reportes imprimibles de inventario y salidas</li>
      </ul>
      <a class="btn btn-primary w-100 btn-lg" href="<?= url($home) ?>"><?= $u ? 'Ir a mi cuenta' : 'Crear mi bodega gratis' ?></a>
    </div></div>
  </div></div>
</section>

<footer class="lp-foot"><div class="container-xxl d-flex flex-wrap justify-content-between gap-2">
  <span>BodegaNube · Proyecto escolar de gestión de inventario en la nube</span>
  <span>HTML5 · CSS · JavaScript · Bootstrap · PHP · MariaDB</span>
</div></footer>
<?php html_foot();
