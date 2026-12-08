<?php
declare(strict_types=1);

function brand_html(string $href = ''): string {
    return '<a class="navbar-brand brand d-flex align-items-center gap-2" href="' . e($href ?: url('')) . '">'
         . '<img src="' . url('assets/img/logo.svg') . '" width="30" height="30" alt="">'
         . '<span>Bodega<b>Nube</b></span></a>';
}

function html_head(string $title, string $bodyClass = ''): void {
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . e($title) . ' · ' . e(cfg('app_name')) . '</title>'
       . '<link rel="icon" type="image/svg+xml" href="' . url('assets/img/favicon.svg') . '">'
       . '<link rel="stylesheet" href="' . url('assets/vendor/bootstrap/bootstrap.min.css') . '">'
       . '<link rel="stylesheet" href="' . url('assets/vendor/icons/bootstrap-icons.min.css') . '">'
       . '<link rel="stylesheet" href="' . url('assets/css/app.css') . '">'
       . '</head><body class="' . e($bodyClass) . '">';
}

function html_foot(): void {
    echo '<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered">'
       . '<div class="modal-content"><div class="modal-header"><h5 class="modal-title">Confirmar acción</h5>'
       . '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>'
       . '<div class="modal-body" id="confirmText"></div><div class="modal-footer">'
       . '<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>'
       . '<button type="button" class="btn btn-danger" id="confirmOk">Sí, continuar</button></div></div></div></div>'
       . '<script src="' . url('assets/vendor/bootstrap/bootstrap.bundle.min.js') . '"></script>'
       . '<script>window.BN={base:' . json_encode(BASE) . '};</script>'
       . '<script src="' . url('assets/js/app.js') . '"></script></body></html>';
}

/** Página con navegación. $mode: 'app' (bodega) | 'general' (administrador de plataforma). */
function page_start(string $title, string $active = '', string $mode = 'app'): void {
    $u = user();
    html_head($title);
    echo '<nav class="navbar navbar-expand-xl navbar-dark topbar"><div class="container-xxl">';
    echo brand_html($mode === 'general' ? url('superadmin/index.php') : url('app/bodegas.php'));
    echo '<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Menú"><span class="navbar-toggler-icon"></span></button>';
    echo '<div class="collapse navbar-collapse" id="nav"><ul class="navbar-nav me-auto mb-2 mb-xl-0">';

    $items = [];
    if ($mode === 'general') {
        $items = [
            'panel'    => ['Panel general', 'superadmin/index.php', 'bi-speedometer2', true],
            'bodegas'  => ['Bodegas', 'superadmin/bodegas.php', 'bi-buildings', true],
            'usuarios' => ['Usuarios', 'superadmin/usuarios.php', 'bi-people', true],
        ];
    } elseif (ctx()) {
        $items = [
            'dashboard'   => ['Panel', 'app/dashboard.php', 'bi-speedometer2', can('inventario.ver')],
            'inventario'  => ['Inventario', 'app/inventario.php', 'bi-search', can('inventario.ver')],
            'productos'   => ['Productos', 'app/productos.php', 'bi-box-seam', can('inventario.editar')],
            'movimientos' => ['Movimientos', 'app/movimientos.php', 'bi-arrow-left-right', can('movimientos')],
            'ubicaciones' => ['Ubicaciones', 'app/ubicaciones.php', 'bi-grid-3x3-gap', can('ubicaciones')],
            'empleados'   => ['Técnicos', 'app/empleados.php', 'bi-person-badge', can('empleados')],
            'usuarios'    => ['Accesos', 'app/usuarios.php', 'bi-shield-lock', can('usuarios.ver')],
            'ajustes'     => ['Ajustes', 'app/ajustes.php', 'bi-gear', can('bodega.ajustes')],
        ];
    }
    foreach ($items as $key => [$label, $href, $icon, $show]) {
        if (!$show) continue;
        echo '<li class="nav-item"><a class="nav-link' . ($active === $key ? ' active' : '') . '" href="' . url($href) . '"><i class="bi ' . $icon . '  d-xl-none"></i> ' . e($label) . '</a></li>';
    }
    if ($mode === 'app' && ctx() && can('reportes')) {
        echo '<li class="nav-item dropdown"><a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><i class="bi bi-printer  d-xl-none"></i> Reportes</a>'
           . '<ul class="dropdown-menu"><li><a class="dropdown-item" target="_blank" href="' . url('app/reporte_inventario.php') . '">Inventario completo (auditoría)</a></li>'
           . '<li><a class="dropdown-item" target="_blank" href="' . url('app/reporte_salidas.php') . '">Control de salidas del día</a></li></ul></li>';
    }
    echo '</ul><div class="d-flex align-items-center gap-3">';
    if ($mode === 'app' && ctx()) {
        $c = ctx();
        echo '<a href="' . url('app/bodegas.php') . '" class="text-decoration-none d-flex align-items-center gap-2 bodega-chip" title="Cambiar de bodega">'
           . '<i class="bi bi-buildings"></i><span>' . e($c['nombre']) . '</span><span class="role-pill role-' . e($c['rol_codigo']) . '">' . e($c['rol_nombre']) . '</span></a>';
    }
    if ($mode === 'general') echo '<span class="role-pill role-general">Administrador general</span>';
    if ($u) {
        echo '<div class="dropdown"><a class="nav-link dropdown-toggle text-light p-0" href="#" data-bs-toggle="dropdown"><i class="bi bi-person-circle"></i><span class="d-xl-none d-xxl-inline"> ' . e($u['nombre_completo']) . '</span></a>'
           . '<ul class="dropdown-menu dropdown-menu-end"><li><span class="dropdown-item-text small text-secondary">@' . e($u['usuario']) . '</span></li>';
        if (!$u['es_admin_general']) echo '<li><a class="dropdown-item" href="' . url('app/bodegas.php') . '">Mis bodegas</a></li>';
        echo '<li><hr class="dropdown-divider"></li><li><a class="dropdown-item" href="' . url('logout.php') . '"><i class="bi bi-box-arrow-right"></i> Cerrar sesión</a></li></ul></div>';
    }
    echo '</div></div></div></nav>';
    echo '<main class="container-xxl py-4">' . flashes_html();
}

function page_end(): void { echo '</main>'; html_foot(); }

/** Encabezado de página con la "etiqueta" amarilla característica. */
function page_title(string $title, string $subtitle = '', string $actions = ''): void {
    echo '<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"><div>'
       . '<h1 class="page-title">' . e($title) . '</h1>'
       . ($subtitle ? '<p class="text-secondary mb-0">' . e($subtitle) . '</p>' : '')
       . '</div><div class="d-flex gap-2 flex-wrap">' . $actions . '</div></div>';
}

/** Etiqueta de ubicación estilo tag de rack: R2 · N3 */
function loc_tag(?string $seccion, ?string $nivel): string {
    if ($seccion === null && $nivel === null) return '<span class="loc-tag loc-none">sin ubicar</span>';
    return '<span class="loc-tag"><span>R' . e($seccion ?? '?') . '</span><span>N' . e($nivel ?? '?') . '</span></span>';
}

function cat_badge(string $cat): string {
    return $cat === 'Consumible'
        ? '<span class="badge badge-cons">Consumible</span>'
        : '<span class="badge badge-herr">Herramienta</span>';
}

/** Barra de uso de plan. */
function usage_bar(string $label, int $used, int $max): string {
    $pct = $max > 0 ? min(100, (int)round($used * 100 / $max)) : 0;
    $cls = $pct >= 90 ? 'bg-danger' : ($pct >= 70 ? 'bg-warning' : 'bg-dark');
    return '<div class="mb-3"><div class="d-flex justify-content-between small mb-1"><span>' . e($label) . '</span><strong>' . $used . ' / ' . $max . '</strong></div>'
         . '<div class="progress" role="progressbar" aria-valuenow="' . $pct . '" aria-valuemin="0" aria-valuemax="100" style="height:8px">'
         . '<div class="progress-bar ' . $cls . '" style="width:' . $pct . '%"></div></div></div>';
}
