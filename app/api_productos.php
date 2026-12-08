<?php
/** API JSON de búsqueda de productos (solo de la bodega activa del usuario). */
require dirname(__DIR__) . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$u = user(); $c = $u ? ctx() : null;
if (!$c || !can('inventario.ver')) { http_response_code(403); exit(json_encode(['error' => 'forbidden'])); }

$qtxt = get('q'); $cat = get('cat');
$per  = max(1, min(100, (int)(get('per') ?: 25)));
$page = max(1, (int)get('page'));

$where = 'p.bodega_id = ?'; $par = [$c['id']];
if ($qtxt !== '') {
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $qtxt) . '%';
    $where .= ' AND (p.nombre LIKE ? OR p.sku LIKE ?)'; array_push($par, $like, $like);
}
if (in_array($cat, ['Herramienta', 'Consumible'], true)) { $where .= ' AND p.categoria = ?'; $par[] = $cat; }

$total = (int)q("SELECT COUNT(*) FROM productos p WHERE $where", $par)->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$page  = min($page, $pages);
$off   = ($page - 1) * $per;

$rows = q("SELECT p.id, p.nombre, p.sku, p.categoria, p.stock_actual AS stock, s.nombre AS seccion, n.nombre AS nivel
           FROM productos p LEFT JOIN secciones s ON s.id = p.seccion_id LEFT JOIN niveles n ON n.id = p.nivel_id
           WHERE $where ORDER BY p.nombre ASC LIMIT $per OFFSET $off", $par)->fetchAll();
foreach ($rows as &$r) $r['stock'] = (int)$r['stock'];
echo json_encode(['total' => $total, 'page' => $page, 'pages' => $pages, 'items' => $rows], JSON_UNESCAPED_UNICODE);
