<?php
declare(strict_types=1);

/* =====================================================================
 *  Autenticación y autorización
 *  - Usuario de plataforma (sesión)  → user()
 *  - Contexto de bodega + rol        → ctx() / can()
 * ===================================================================== */

/** Permisos: valor = nivel de rol MÁXIMO que lo posee (1=propietario, 2=administrador, 3=consulta). */
const PERMS = [
    'inventario.ver'    => 3,
    'inventario.editar' => 2,
    'movimientos'       => 2,
    'ubicaciones'       => 2,
    'empleados'         => 2,
    'reportes'          => 2,
    'usuarios.ver'      => 2,
    'bodega.ajustes'    => 1,
];

function user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $r = q('SELECT id, usuario, email, nombre_completo, es_admin_general, estado FROM usuarios WHERE id = ?', [$_SESSION['uid']])->fetch();
        if ($r && $r['estado'] === 'activo') $u = $r; else unset($_SESSION['uid'], $_SESSION['bodega_id']);
    }
    return $u;
}

function require_login(): array {
    $u = user();
    if (!$u) { flash('warning', 'Inicia sesión para continuar.'); redirect('login.php'); }
    return $u;
}

function require_general(): array {
    $u = require_login();
    if (!$u['es_admin_general']) { http_response_code(403); exit('Acceso restringido al administrador general de la plataforma.'); }
    return $u;
}

function login_user(array $row): void {
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$row['id'];
    unset($_SESSION['bodega_id']);
    q('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?', [$row['id']]);
}

/** A dónde mandar a un usuario recién autenticado. */
function home_for(array $u): string {
    if ($u['es_admin_general']) return 'superadmin/index.php';
    $b = q('SELECT bu.bodega_id FROM bodega_usuarios bu JOIN bodegas b ON b.id = bu.bodega_id
            WHERE bu.usuario_id = ? AND b.estado = "activa"', [$u['id']])->fetchAll();
    if (count($b) === 1) { $_SESSION['bodega_id'] = (int)$b[0]['bodega_id']; return 'app/dashboard.php'; }
    if (count($b) === 0 && !q('SELECT 1 FROM bodega_usuarios WHERE usuario_id = ?', [$u['id']])->fetch()) return 'app/nueva_bodega.php';
    return 'app/bodegas.php';
}

/* ---------- Contexto de bodega ---------- */

/** Datos de la bodega seleccionada + rol del usuario actual (o null). */
function ctx(): ?array {
    static $c = false;
    if ($c !== false) return $c;
    $c = null;
    $u = user();
    if ($u && !empty($_SESSION['bodega_id'])) {
        $r = q('SELECT b.id, b.nombre, b.descripcion, b.estado, b.propietario_id, b.created_at,
                       p.codigo AS plan_codigo, p.nombre AS plan_nombre, p.max_usuarios, p.max_productos, p.max_bodegas,
                       r.codigo AS rol_codigo, r.nombre AS rol_nombre, r.nivel AS rol_nivel
                FROM bodega_usuarios bu
                JOIN bodegas b ON b.id = bu.bodega_id
                JOIN planes  p ON p.id = b.plan_id
                JOIN roles   r ON r.id = bu.rol_id
                WHERE bu.usuario_id = ? AND bu.bodega_id = ?', [$u['id'], $_SESSION['bodega_id']])->fetch();
        if ($r && $r['estado'] === 'activa') $c = $r; else unset($_SESSION['bodega_id']);
    }
    return $c;
}

function can(string $perm): bool {
    $c = ctx();
    return $c !== null && $c['rol_nivel'] <= (PERMS[$perm] ?? 0);
}

/** Exige sesión + bodega seleccionada + permiso. Devuelve el contexto. */
function require_bodega(string $perm = 'inventario.ver'): array {
    $u = require_login();
    if ($u['es_admin_general']) redirect('superadmin/index.php');
    $c = ctx();
    if (!$c) { flash('info', 'Selecciona una bodega para continuar.'); redirect('app/bodegas.php'); }
    if (!can($perm)) { http_response_code(403); exit(render_forbidden()); }
    return $c;
}

function render_forbidden(): string {
    return '<!doctype html><meta charset="utf-8"><link rel="stylesheet" href="' . url('assets/vendor/bootstrap/bootstrap.min.css') . '">'
         . '<div class="container py-5" style="max-width:560px"><div class="alert alert-warning"><h4>Sin permiso</h4>'
         . 'Tu rol en esta bodega no permite acceder a esta sección.</div>'
         . '<a class="btn btn-dark" href="' . url('app/dashboard.php') . '">Volver al panel</a></div>';
}

/** Roles que el usuario actual puede asignar (solo los de nivel inferior al suyo). */
function assignable_roles(array $c): array {
    return q('SELECT id, codigo, nombre, nivel FROM roles WHERE nivel > ? ORDER BY nivel', [$c['rol_nivel']])->fetchAll();
}

/** Uso del plan en una bodega. */
function plan_usage(int $bodegaId): array {
    return [
        'usuarios'  => (int)q('SELECT COUNT(*) FROM bodega_usuarios WHERE bodega_id = ?', [$bodegaId])->fetchColumn(),
        'productos' => (int)q('SELECT COUNT(*) FROM productos WHERE bodega_id = ?', [$bodegaId])->fetchColumn(),
    ];
}
