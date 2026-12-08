<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
$c = require_bodega('inventario.ver');
page_start('Inventario', 'inventario');
page_title('Buscar herramientas y consumibles', 'Escribe para filtrar por nombre o SKU. Los resultados se actualizan al instante.');
?>
<div id="invApp">
  <div class="card mb-3"><div class="card-body">
    <div class="row g-3 align-items-end">
      <div class="col-md-7"><label class="form-label" for="invQ">¿Qué necesitas?</label>
        <input class="form-control form-control-lg" id="invQ" type="search" placeholder="Ej: pinzas, multímetro, cinta…" autocomplete="off" autofocus></div>
      <div class="col-6 col-md-3"><label class="form-label" for="invCat">Categoría</label>
        <select class="form-select form-select-lg" id="invCat"><option value="">Todas</option><option>Herramienta</option><option>Consumible</option></select></div>
      <div class="col-6 col-md-2"><button class="btn btn-outline-dark btn-lg w-100" id="invClear" type="button">Limpiar</button></div>
    </div>
  </div></div>
  <div class="d-flex justify-content-between small text-secondary mb-2"><span id="invInfo">Cargando…</span>
    <span><i class="bi bi-circle-fill text-danger"></i> Consumible con 3 piezas o menos</span></div>
  <div class="table-wrap"><div class="table-responsive">
    <table class="table table-hover align-middle">
      <thead><tr><th>SKU / Etiqueta</th><th>Producto</th><th>Categoría</th><th>Ubicación</th><th>Stock</th></tr></thead>
      <tbody id="invBody"><tr><td colspan="5" class="text-center p-4">Cargando inventario…</td></tr></tbody>
    </table></div></div>
  <nav class="mt-3" aria-label="Paginación"><ul class="pagination justify-content-center flex-wrap" id="invPager"></ul></nav>
</div>
<noscript><div class="alert alert-warning mt-3">Activa JavaScript para usar el buscador.</div></noscript>
<?php page_end();
