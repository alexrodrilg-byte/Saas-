/* BodegaNube · JavaScript (sin librerías externas, solo Bootstrap) */
(function () {
  'use strict';

  const api = (p) => (window.BN ? window.BN.base : '') + '/' + p;
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const debounce = (fn, ms = 250) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

  /* ---------- 1) Confirmación con modal: <form data-confirm="¿Seguro?"> ---------- */
  const modalEl = document.getElementById('confirmModal');
  if (modalEl) {
    const modal = new bootstrap.Modal(modalEl);
    let pending = null;
    document.addEventListener('submit', (ev) => {
      const form = ev.target;
      const msg = form.dataset ? form.dataset.confirm : null;
      if (!msg || form.dataset.confirmed === '1') return;
      ev.preventDefault();
      pending = form;
      document.getElementById('confirmText').textContent = msg;
      modal.show();
    });
    document.getElementById('confirmOk').addEventListener('click', () => {
      if (pending) { pending.dataset.confirmed = '1'; modal.hide(); pending.requestSubmit(); }
    });
  }

  /* ---------- 2) Botones "editar": data-edit='{"id":1,...}' data-bs-target="#modal" ---------- */
  document.addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-edit]');
    if (!btn) return;
    const target = document.querySelector(btn.dataset.bsTarget);
    if (!target) return;
    const data = JSON.parse(btn.dataset.edit);
    Object.keys(data).forEach((k) => {
      const f = target.querySelector('[name="' + k + '"]');
      if (f) f.value = data[k] ?? '';
    });
    const label = target.querySelector('[data-edit-label]');
    if (label && data._label) label.textContent = data._label;
  });

  /* ---------- 3) Validación Bootstrap + coincidencia de contraseñas ---------- */
  document.querySelectorAll('form.needs-validation').forEach((form) => {
    form.addEventListener('submit', (ev) => {
      const p1 = form.querySelector('[name="password"]');
      const p2 = form.querySelector('[name="password2"]');
      if (p1 && p2) p2.setCustomValidity(p1.value !== p2.value ? 'No coincide' : '');
      if (!form.checkValidity()) { ev.preventDefault(); ev.stopPropagation(); }
      form.classList.add('was-validated');
    });
  });

  /* ---------- 4) Mostrar/ocultar contraseña ---------- */
  document.querySelectorAll('[data-toggle-pass]').forEach((b) => {
    b.addEventListener('click', () => {
      const i = document.querySelector(b.dataset.togglePass);
      i.type = i.type === 'password' ? 'text' : 'password';
      b.querySelector('i').className = 'bi ' + (i.type === 'password' ? 'bi-eye' : 'bi-eye-slash');
    });
  });

  /* ---------- 5) Buscador de inventario (AJAX) ---------- */
  const inv = document.getElementById('invApp');
  if (inv) {
    const q = document.getElementById('invQ');
    const cat = document.getElementById('invCat');
    const body = document.getElementById('invBody');
    const info = document.getElementById('invInfo');
    const pager = document.getElementById('invPager');
    let page = 1;

    const stockPill = (it) => {
      const cls = it.stock <= 0 ? 'zero' : (it.categoria === 'Consumible' && it.stock <= 3 ? 'low' : '');
      return '<span class="stock-pill ' + cls + '">' + it.stock + '</span>';
    };
    const tag = (it) => (it.seccion === null && it.nivel === null)
      ? '<span class="loc-tag loc-none">sin ubicar</span>'
      : '<span class="loc-tag"><span>R' + esc(it.seccion ?? '?') + '</span><span>N' + esc(it.nivel ?? '?') + '</span></span>';

    async function load() {
      const url = api('app/api_productos.php') + '?' + new URLSearchParams({ q: q.value, cat: cat.value, page });
      body.style.opacity = .5;
      try {
        const r = await fetch(url, { credentials: 'same-origin' });
        if (!r.ok) throw new Error('HTTP ' + r.status);
        const d = await r.json();
        if (!d.items.length) {
          body.innerHTML = '<tr><td colspan="5"><div class="empty"><i class="bi bi-inboxes"></i>No se encontraron resultados.</div></td></tr>';
        } else {
          body.innerHTML = d.items.map((it) =>
            '<tr><td>' + (it.sku ? '<strong>' + esc(it.sku) + '</strong>' : '<span class="text-secondary">Sin etiqueta</span>') + '</td>' +
            '<td>' + esc(it.nombre) + '</td>' +
            '<td>' + (it.categoria === 'Consumible' ? '<span class="badge badge-cons">Consumible</span>' : '<span class="badge badge-herr">Herramienta</span>') + '</td>' +
            '<td>' + tag(it) + '</td><td>' + stockPill(it) + '</td></tr>').join('');
        }
        info.textContent = d.total + (d.total === 1 ? ' elemento' : ' elementos') + ' · página ' + d.page + ' de ' + d.pages;
        let h = '';
        if (d.pages > 1) {
          h += '<li class="page-item ' + (d.page <= 1 ? 'disabled' : '') + '"><button class="page-link" data-p="' + (d.page - 1) + '">Anterior</button></li>';
          const from = Math.max(1, d.page - 2), to = Math.min(d.pages, d.page + 2);
          for (let i = from; i <= to; i++) h += '<li class="page-item ' + (i === d.page ? 'active' : '') + '"><button class="page-link" data-p="' + i + '">' + i + '</button></li>';
          h += '<li class="page-item ' + (d.page >= d.pages ? 'disabled' : '') + '"><button class="page-link" data-p="' + (d.page + 1) + '">Siguiente</button></li>';
        }
        pager.innerHTML = h;
      } catch (err) {
        body.innerHTML = '<tr><td colspan="5" class="text-danger text-center p-4">No se pudo cargar el inventario. Intenta de nuevo.</td></tr>';
      }
      body.style.opacity = 1;
    }
    const reload = debounce(() => { page = 1; load(); });
    q.addEventListener('input', reload);
    cat.addEventListener('change', reload);
    pager.addEventListener('click', (ev) => { const b = ev.target.closest('[data-p]'); if (b) { page = +b.dataset.p; load(); window.scrollTo({ top: 0, behavior: 'smooth' }); } });
    document.getElementById('invClear').addEventListener('click', () => { q.value = ''; cat.value = ''; page = 1; load(); q.focus(); });
    load();
  }

  /* ---------- 6) Autocompletado de productos: .autocomplete[data-endpoint] ---------- */
  document.querySelectorAll('.autocomplete').forEach((box) => {
    const input = box.querySelector('input[type=text]');
    const hidden = box.querySelector('input[type=hidden]');
    const list = box.querySelector('.ac-list');
    let items = [], idx = -1;

    const close = () => { list.style.display = 'none'; idx = -1; };
    const pick = (it) => {
      input.value = it.nombre + (it.sku ? ' (' + it.sku + ')' : '');
      hidden.value = it.id;
      input.setCustomValidity('');
      box.dispatchEvent(new CustomEvent('picked', { detail: it }));
      close();
    };
    const search = debounce(async () => {
      hidden.value = '';
      const v = input.value.trim();
      if (v.length < 1) { close(); return; }
      const r = await fetch(api('app/api_productos.php') + '?' + new URLSearchParams({ q: v, per: 8, page: 1 }), { credentials: 'same-origin' });
      const d = await r.json();
      items = d.items;
      list.innerHTML = items.length
        ? items.map((it, i) => '<button type="button" data-i="' + i + '"><span>' + esc(it.nombre) + (it.sku ? ' <small class="text-secondary">(' + esc(it.sku) + ')</small>' : '') +
          '</span><small class="text-secondary">' + esc(it.categoria) + ' · stock ' + it.stock + '</small></button>').join('')
        : '<div class="p-2 text-secondary small">Sin coincidencias</div>';
      list.style.display = 'block';
    }, 200);
    input.addEventListener('input', search);
    input.addEventListener('keydown', (ev) => {
      const btns = list.querySelectorAll('button');
      if (ev.key === 'ArrowDown') { ev.preventDefault(); idx = Math.min(btns.length - 1, idx + 1); }
      else if (ev.key === 'ArrowUp') { ev.preventDefault(); idx = Math.max(0, idx - 1); }
      else if (ev.key === 'Enter' && idx >= 0 && btns[idx]) { ev.preventDefault(); pick(items[idx]); return; }
      else if (ev.key === 'Escape') { close(); return; }
      else return;
      btns.forEach((b, i) => b.classList.toggle('act', i === idx));
    });
    list.addEventListener('click', (ev) => { const b = ev.target.closest('button'); if (b) pick(items[+b.dataset.i]); });
    document.addEventListener('click', (ev) => { if (!box.contains(ev.target)) close(); });
    const form = input.closest('form');
    if (form) form.addEventListener('submit', (ev) => {
      if (!hidden.value) { ev.preventDefault(); input.setCustomValidity('Selecciona un elemento de la lista'); input.reportValidity(); input.focus(); }
    });
  });

  /* ---------- 7) Movimientos: etiqueta dinámica según tipo ---------- */
  const tipo = document.getElementById('movTipo');
  if (tipo) {
    const emp = document.getElementById('movEmpLabel');
    const empSel = document.getElementById('movEmp');
    const upd = () => {
      const salida = tipo.value === 'salida';
      emp.textContent = salida ? 'Técnico que retira' : 'Técnico que devuelve (opcional)';
      empSel.required = salida;
    };
    tipo.addEventListener('change', upd); upd();
  }
})();
