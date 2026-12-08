<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
$u = require_login();
$id = (int)get('id');
$b = q('SELECT b.id, b.estado FROM bodega_usuarios bu JOIN bodegas b ON b.id = bu.bodega_id WHERE bu.usuario_id = ? AND b.id = ?', [$u['id'], $id])->fetch();
if (!$b) { flash('danger', 'No tienes acceso a esa bodega.'); redirect('app/bodegas.php'); }
if ($b['estado'] !== 'activa') { flash('warning', 'Esa bodega está suspendida.'); redirect('app/bodegas.php'); }
$_SESSION['bodega_id'] = (int)$b['id'];
redirect('app/dashboard.php');
