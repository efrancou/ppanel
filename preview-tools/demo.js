/* Local preview behavior only. No network requests, cookies or backend calls. */
(function () {
  'use strict';
  var catalog = window.ISPCONFIG_DEMO_CATALOG || [];
  var prefix = document.body.dataset.prefix || '';
  var page = document.body.dataset.page;
  var content = document.getElementById('pageContent');
  var toast = document.getElementById('demo-toast');
  var timer;
  var record = Number(new URLSearchParams(window.location.search).get('record') || 1) - 1;
  if (record >= 0 && record < 3) {
    content.querySelectorAll('[data-demo-record-values]').forEach(function (input) {
      try { var values = JSON.parse(input.dataset.demoRecordValues); if (values[record]) input.value = values[record]; } catch (_) { /* Keep the static demo value. */ }
    });
    content.querySelectorAll('select[name="email_domain"],select[name="client_group_id"],select[name="server_id"]').forEach(function (select) {
      if (select.options.length > record) select.selectedIndex = record;
    });
    content.querySelectorAll('.nav-tabs a').forEach(function (a) { a.href += '?record=' + (record + 1); });
  }
  function message(text) {
    toast.textContent = text;
    toast.hidden = false;
    clearTimeout(timer);
    timer = setTimeout(function () { toast.hidden = true; }, 6500);
  }
  function normalize(s) { return String(s).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); }
  function announceSave() {
    var n = content.querySelector('.demo-saved-notice');
    if (!n) {
      n = document.createElement('div');
      n.className = 'demo-saved-notice';
      n.setAttribute('role', 'status');
      content.prepend(n);
    }
    n.textContent = 'Cambios simulados en esta vista. Se restablecen al recargar o cambiar de pantalla.';
    message('Guardado simulado. Los valores editados permanecen en esta pantalla.');
  }
  var search = document.getElementById('demo-search');
  var results = document.getElementById('demo-search-results');
  if (search) search.addEventListener('input', function () {
    var query = normalize(search.value.trim());
    results.replaceChildren();
    if (!query) { results.hidden = true; return; }
    var matches = catalog.filter(function (s) {
      return normalize(s.title + ' ' + s.module + ' ' + s.key).includes(query);
    }).slice(0, 14);
    matches.forEach(function (s) {
      var a = document.createElement('a');
      a.href = prefix + s.path;
      a.textContent = s.title;
      var small = document.createElement('small');
      small.textContent = s.module + ' · ' + s.kind;
      a.append(small);
      results.append(a);
    });
    if (!matches.length) {
      var p = document.createElement('p');
      p.textContent = 'No se encontraron pantallas con ese término.';
      results.append(p);
    }
    results.hidden = false;
  });
  if (search) search.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { results.hidden = true; }
    if (e.key === 'ArrowDown' && results.querySelector('a')) { e.preventDefault(); results.querySelector('a').focus(); }
    if (e.key === 'Enter') {
      e.preventDefault();
      var a = results.querySelector('a');
      if (a) window.location.href = a.href;
    }
  });
  document.addEventListener('click', function (e) {
    if (results && !e.target.closest('#headerbar')) results.hidden = true;
  });
  var filter = document.getElementById('catalog-filter');
  if (filter) {
    var rows = Array.from(document.querySelectorAll('[data-catalog-row]'));
    function filterCatalog() {
      var q = normalize(filter.value), count = 0;
      rows.forEach(function (r) { r.hidden = !normalize(r.textContent).includes(q); if (!r.hidden) count++; });
      document.querySelectorAll('.demo-catalog-section').forEach(function (s) {
        s.hidden = !Array.from(s.querySelectorAll('[data-catalog-row]')).some(function (r) { return !r.hidden; });
      });
      document.getElementById('catalog-count').textContent = count + ' de ' + rows.length + ' vistas';
    }
    filter.addEventListener('input', filterCatalog);
    filterCatalog();
  }
  function filterTables(control) {
    var table = control ? control.closest('table') : null;
    var tables = table ? [table] : Array.from(content.querySelectorAll('table'));
    var visible = 0;
    tables.forEach(function (t) {
      var inputs = Array.from(t.querySelectorAll('[data-demo-filter]'));
      var heads = Array.from(t.querySelectorAll('thead tr:first-child th'));
      var dataRows = Array.from(t.querySelectorAll('tbody tr')).filter(function (r) { return !r.classList.contains('demo-empty-row'); });
      dataRows.forEach(function (row) {
        var show = inputs.every(function (input) {
          var value = input.value.trim();
          if (!value) return true;
          var key = input.dataset.demoFilter;
          var index = heads.findIndex(function (h) { return h.dataset.column === key; });
          var cell = index >= 0 ? row.cells[index] : null;
          if (input.tagName === 'SELECT') {
            var text = input.options[input.selectedIndex] ? input.options[input.selectedIndex].text : value;
            if (key === 'active') return value !== 'n';
            return normalize(cell ? cell.textContent : row.textContent).includes(normalize(text));
          }
          return normalize(cell ? cell.textContent : row.textContent).includes(normalize(value));
        });
        row.hidden = !show;
        if (show) visible++;
      });
      var old = t.querySelector('.demo-empty-row');
      if (old) old.remove();
      if (dataRows.length && dataRows.every(function (r) { return r.hidden; })) {
        var r = document.createElement('tr'); r.className = 'demo-empty-row';
        var c = document.createElement('td'); c.colSpan = 30; c.className = 'demo-empty';
        c.textContent = 'No hay registros ficticios que coincidan con el filtro.';
        r.append(c); t.querySelector('tbody').append(r);
      }
    });
    return visible;
  }
  content.querySelectorAll('[data-demo-filter]').forEach(function (el) {
    el.addEventListener(el.tagName === 'SELECT' ? 'change' : 'input', function () { filterTables(el); });
  });
  var dialog = document.getElementById('demo-dialog');
  var deleteTarget = null;
  document.querySelector('[data-dialog="cancel"]').addEventListener('click', function () { dialog.close(); });
  document.querySelector('[data-dialog="confirm"]').addEventListener('click', function () {
    if (deleteTarget) {
      deleteTarget.remove();
      message('Registro ficticio eliminado de esta vista. Recargá para recuperarlo.');
    } else {
      message('Eliminación simulada. No hay un servidor conectado.');
    }
    dialog.close();
  });
  document.addEventListener('click', function (e) {
    var link = e.target.closest('[data-demo-link]');
    if (link) { e.preventDefault(); window.location.href = link.dataset.demoLink; return; }
    var toggle = e.target.closest('.demo-sidebar-toggle');
    if (toggle) {
      var open = document.body.classList.toggle('demo-menu-open');
      toggle.setAttribute('aria-expanded', String(open));
      return;
    }
    var collapse = e.target.closest('[data-toggle="collapse"]');
    if (collapse) {
      e.preventDefault();
      var target = collapse.getAttribute('href') || collapse.dataset.target;
      var block = target && target.startsWith('#') ? document.getElementById(target.slice(1)) : null;
      if (block) { var expanded = block.classList.toggle('in'); collapse.setAttribute('aria-expanded', String(expanded)); }
      return;
    }
    var dismiss = e.target.closest('[data-dismiss="alert"]');
    if (dismiss) { e.preventDefault(); var alert = dismiss.closest('.alert'); if (alert) alert.remove(); return; }
    var el = e.target.closest('[data-demo-action]');
    if (!el) {
      var inert = e.target.closest('#pageContent a[href="#"]');
      if (inert && !inert.dataset.toggle) { e.preventDefault(); message('Acción de demostración. Explorá sus opciones desde los menús o el catálogo.'); }
      return;
    }
    e.preventDefault();
    switch (el.dataset.demoAction) {
      case 'save':
        if (page === 'login--index' || page === 'login--otp') { window.location.href = 'dashboard--dashboard.html'; return; }
        announceSave(); break;
      case 'filter': message(filterTables(el) + ' registros ficticios visibles.'); break;
      case 'delete':
        deleteTarget = el.closest('tbody tr');
        if (typeof dialog.showModal === 'function') dialog.showModal();
        else message('Eliminación simulada. Recargá la pantalla para restablecerla.');
        break;
      case 'password':
        var pass = 'Demo-' + Math.random().toString(36).slice(2, 10) + '!';
        content.querySelectorAll('input').forEach(function (input) {
          if (/^(password|repeat_password|password2|database_password|remote_password|passwort|cryptpwd)$/.test(input.name)) { input.value = pass; input.type = 'text'; }
        });
        var bar = document.getElementById('passBar');
        if (bar) { bar.style.cssText = 'height:8px;background:#3cb355;width:100%'; }
        message('Contraseña ficticia generada para esta vista.'); break;
      case 'copy-email':
        var local = document.getElementById('email_local_part');
        var domain = document.getElementById('email_domain');
        var email = (local ? local.value : 'contacto') + '@' + (domain ? domain.options[domain.selectedIndex].text : 'nube-ejemplo.test');
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(email).then(function () { message('Copiado: ' + email); }, function () { message(email); });
        } else { message(email); }
        break;
      case 'external': message('Destino externo simulado. Esta demo funciona sin conexión.'); break;
      default:
        if (page === 'login--index' && /iniciar|login|log in|entrar/i.test(el.textContent)) {
          window.location.href = 'dashboard--dashboard.html';
        } else { message('Operación simulada. Podés recorrer las pantallas y editar sus datos ficticios.'); }
    }
  });
  document.getElementById('pageForm').addEventListener('submit', function (e) {
    e.preventDefault();
    if (page === 'login--index') { window.location.href = 'dashboard--dashboard.html'; }
    else if (content.querySelector('[data-demo-filter]')) { filterTables(); }
    else { announceSave(); }
  });
  document.getElementById('demo-reset').addEventListener('click', function () { window.location.reload(); });
  // A few legacy templates receive their inputs through backend HTML variables.
  // Ensure every empty select and icon-only control remains usable offline.
  content.querySelectorAll('select').forEach(function (select) {
    if (!select.options.length) {
      [['1', 'Opción de demostración'], ['0', 'Deshabilitado']].forEach(function (v) { select.add(new Option(v[1], v[0])); });
    }
  });
  content.querySelectorAll('a.btn, button').forEach(function (el) {
    if (!el.textContent.trim() && !el.getAttribute('aria-label')) {
      el.setAttribute('aria-label', el.classList.contains('formbutton-danger') ? 'Eliminar registro ficticio' : 'Abrir herramienta');
      el.title = el.getAttribute('aria-label');
    }
  });
  // Deterministic illustrative charts are drawn locally, with no chart service.
  function drawCharts() {
    content.querySelectorAll('canvas').forEach(function (canvas, index) {
      var width = Math.max(240, canvas.parentElement.clientWidth);
      var height = 160, scale = window.devicePixelRatio || 1;
      canvas.width = width * scale; canvas.height = height * scale;
      canvas.style.height = height + 'px';
      var ctx = canvas.getContext('2d');
      if (!ctx) return;
      ctx.scale(scale, scale);
      ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, width, height);
      var labels = { loadchart: 'Carga del servidor', memchart: 'Memoria utilizada', rxchart: 'Tráfico recibido', txchart: 'Tráfico enviado' };
      var title = labels[canvas.id] || 'Métrica de demostración';
      ctx.font = '12px Arial'; ctx.fillStyle = '#536775'; ctx.fillText(title + ' · datos ficticios', 12, 20);
      ctx.strokeStyle = '#e1e8ee'; ctx.lineWidth = 1;
      for (var row = 0; row < 4; row++) { var y = 36 + row * 29; ctx.beginPath(); ctx.moveTo(32, y); ctx.lineTo(width - 12, y); ctx.stroke(); }
      ctx.strokeStyle = ['#2371ca', '#3c8d55', '#698296', '#c56d24'][index % 4]; ctx.lineWidth = 2;
      ctx.beginPath();
      for (var i = 0; i < 24; i++) {
        var x = 34 + i * (width - 50) / 23;
        var value = 84 - 18 * Math.sin(i * 0.6 + index) - 10 * Math.cos(i * 1.7);
        if (i === 0) ctx.moveTo(x, value); else ctx.lineTo(x, value);
      }
      ctx.stroke();
      ctx.fillStyle = '#536775'; ctx.font = '10px Arial';
      ctx.fillText('00:00', 30, 150); ctx.fillText('12:00', width / 2 - 15, 150); ctx.fillText('23:00', width - 44, 150);
      canvas.setAttribute('role', 'img'); canvas.setAttribute('aria-label', title + ', gráfico con datos ficticios');
    });
  }
  drawCharts();
  var resizeTimer;
  window.addEventListener('resize', function () { clearTimeout(resizeTimer); resizeTimer = setTimeout(drawCharts, 150); });
}());
