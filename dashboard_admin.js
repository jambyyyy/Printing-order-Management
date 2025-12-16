window.openEdit = function (orderId, status) {
  var overlay = document.getElementById('editModal');
  var idInput = document.getElementById('edit_order_id');
  var select = document.getElementById('edit_status');
  if (!overlay || !idInput || !select) return;
  idInput.value = orderId || '';
  select.value = status || 'pending_admin';
  overlay.classList.add('show');
};

window.closeEdit = function () {
  var overlay = document.getElementById('editModal');
  if (!overlay) return;
  overlay.classList.remove('show');
};

document.addEventListener('keydown', function (e) {
  if (e.key === 'Escape') {
    closeEdit();
    closeView();
  }
});
document.addEventListener('click', function (e) {
  var edit = document.getElementById('editModal');
  var view = document.getElementById('viewModal');
  if (e.target === edit) closeEdit();
  if (e.target === view) closeView();
});

window.openView = function (orderId) {
  var overlay = document.getElementById('viewModal');
  var body = document.getElementById('viewModalBody');
  if (!overlay || !body) return;
  body.innerHTML = '<div style="padding:10px;opacity:.7">Loading…</div>';
  overlay.classList.add('show');
  fetch('admin_order_view.php?order_id=' + encodeURIComponent(orderId) + '&fragment=1', { credentials: 'same-origin' })
    .then(function (r) { return r.text(); })
    .then(function (html) { body.innerHTML = html; })
    .catch(function () { body.innerHTML = '<div style="color:#b00;padding:10px">Failed to load.</div>'; });
};

window.closeView = function () {
  var overlay = document.getElementById('viewModal');
  if (!overlay) return;
  overlay.classList.remove('show');
};

(function () {
  var state = { page: 1, perPage: 20, total: 0, filteredIdxs: [], rows: [], table: null, tbody: null, pager: null };

  function readRows() {
    state.table = document.getElementById('ordersTable');
    if (!state.table) return;
    state.tbody = state.table.querySelector('tbody');
    if (!state.tbody) return;
    state.rows = Array.prototype.slice.call(state.tbody.querySelectorAll('tr'));
  }

  function sortByTsDescIfAvailable() {
    var anyTs = state.rows.some(function (tr) { return tr.hasAttribute('data-order-ts'); });
    if (!anyTs) return;
    state.rows.sort(function (a, b) {
      var ta = parseFloat(a.getAttribute('data-order-ts') || '0');
      var tb = parseFloat(b.getAttribute('data-order-ts') || '0');
      return tb - ta;
    });
    var frag = document.createDocumentFragment();
    state.rows.forEach(function (tr) { frag.appendChild(tr); });
    state.tbody.innerHTML = '';
    state.tbody.appendChild(frag);
  }

  function ensurePager() {
    var existing = document.getElementById('ordersPager');
    if (existing) { state.pager = existing; return; }

    var heading = document.getElementById('ordersTitle');
    if (!heading) {
      var hs = Array.prototype.slice.call(document.querySelectorAll('h1,h2,h3'));
      heading = hs.find(function (n) { return /order management/i.test((n.textContent || '').trim()); }) || null;
    }

    var container = document.createElement('div');
    container.id = 'ordersPager';
    container.className = 'orders-pager orders-pager-inline';

    if (heading && heading.parentNode) {
      var wrap = heading.parentNode;
      wrap.classList.add('orders-header-inline');
      wrap.appendChild(container);
    } else if (state.table && state.table.parentNode) {
      state.table.parentNode.insertBefore(container, state.table);
    } else {
      document.body.appendChild(container);
    }

    state.pager = container;
  }

  function indexVisibleRows() {
    var idxs = [];
    state.rows.forEach(function (tr, i) { if (tr.style.display !== 'none') idxs.push(i); });
    state.filteredIdxs = idxs;
    state.total = idxs.length;
  }

  function renderPage() {
    if (!state.rows.length) return;
    var start = (state.page - 1) * state.perPage;
    var end = start + state.perPage;
    var visibleSet = new Set(state.filteredIdxs.slice(start, end));
    state.rows.forEach(function (tr, i) {
      if (tr.style.display === 'none' && !visibleSet.has(i)) return;
      tr.style.visibility = visibleSet.has(i) ? '' : 'hidden';
      tr.style.position = visibleSet.has(i) ? '' : 'absolute';
      tr.style.pointerEvents = visibleSet.has(i) ? '' : 'none';
      tr.style.height = visibleSet.has(i) ? '' : '0';
    });
    renderPager();
  }

  function renderPager() {
    ensurePager();
    var pages = Math.max(1, Math.ceil(state.total / state.perPage));
    if (state.page > pages) state.page = pages;
    var html = [];
    html.push('<div class="pager-row">');
    html.push('<button type="button" data-act="prev" class="pg-btn" ' + (state.page === 1 ? 'disabled' : '') + '>&lsaquo;</button>');
    html.push('<span class="pg-info">Page ' + state.page + ' of ' + pages + ' • ' + state.total + ' orders</span>');
    html.push('<button type="button" data-act="next" class="pg-btn" ' + (state.page === pages ? 'disabled' : '') + '>&rsaquo;</button>');
    html.push('</div>');
    state.pager.innerHTML = html.join('');
    state.pager.onclick = function (e) {
      var btn = e.target.closest('[data-act]');
      if (!btn) return;
      var pages = Math.max(1, Math.ceil(state.total / state.perPage));
      var act = btn.getAttribute('data-act');
      if (act === 'prev') state.page = Math.max(1, state.page - 1);
      if (act === 'next') state.page = Math.min(pages, state.page + 1);
      renderPage();
    };
  }

  window.filterOrders = function (q) {
    q = (q || '').toLowerCase();
    state.rows.forEach(function (tr) {
      var text = tr.innerText.toLowerCase();
      tr.style.display = text.indexOf(q) !== -1 ? '' : 'none';
      tr.style.visibility = '';
      tr.style.position = '';
      tr.style.pointerEvents = '';
      tr.style.height = '';
    });
    indexVisibleRows();
    state.page = 1;
    renderPage();
  };

  function init() {
    readRows();
    if (!state.table) return;
    sortByTsDescIfAvailable();
    indexVisibleRows();
    ensurePager();
    renderPage();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();

(function(){
  var radios = document.querySelectorAll('input[name="exp_mode"]');
  var dateInput = document.getElementById('exp_date');
  var monthInput = document.getElementById('exp_month');
  function toggleInputs(){
    var checked = document.querySelector('input[name="exp_mode"]:checked');
    if (!checked || !dateInput || !monthInput) return;
    var mode = checked.value;
    if (mode === 'today') { dateInput.style.display='inline-flex'; monthInput.style.display='none'; }
    else { dateInput.style.display='none'; monthInput.style.display='inline-flex'; }
  }
  if (radios && radios.length) {
    Array.prototype.forEach.call(radios, function(r){ r.addEventListener('change', toggleInputs); });
  }
  toggleInputs();

  var btn = document.getElementById('btnExport');
  if (btn) {
    btn.addEventListener('click', function(){
      var checked = document.querySelector('input[name="exp_mode"]:checked');
      if (!checked) return;
      var mode = checked.value;
      var url = 'export_report.php';
      if (mode === 'today') {
        var d = (dateInput && dateInput.value) ? dateInput.value : new Date().toISOString().slice(0,10);
        url += '?scope=range&from=' + encodeURIComponent(d) + '&to=' + encodeURIComponent(d);
      } else {
        var ym = (monthInput && monthInput.value) ? monthInput.value : new Date().toISOString().slice(0,7);
        var y = ym.split('-')[0], m = ym.split('-')[1];
        var from = y + '-' + m + '-01';
        var lastDay = new Date(y, parseInt(m,10), 0).getDate();
        var to = y + '-' + m + '-' + String(lastDay).padStart(2,'0');
        url += '?scope=range&from=' + encodeURIComponent(from) + '&to=' + encodeURIComponent(to);
      }
      window.open(url, '_blank');
    });
  }
})();
(function(){
  var here = location.pathname.split('/').pop();
  document.querySelectorAll('.sb-link').forEach(function(a){
    if (here && a.getAttribute('data-match') === here) a.classList.add('active');
  });
})();
(function () {
  var here = (location.pathname.split('/').pop() || '').toLowerCase();
  document.querySelectorAll('.sb-link').forEach(function (a) {
    var list = (a.getAttribute('data-match') || '').toLowerCase().split(',');
    if (list.indexOf(here) !== -1) a.classList.add('active');
  });
})();
