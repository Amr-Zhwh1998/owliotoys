(function () {
  // tabs
  document.querySelectorAll('[role=tablist]').forEach(function (list) {
    var tabs = Array.prototype.slice.call(list.querySelectorAll('[role=tab]'));
    function select(tab) {
      tabs.forEach(function (t) {
        var on = t === tab;
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        t.tabIndex = on ? 0 : -1;
        var panel = document.getElementById(t.getAttribute('aria-controls'));
        if (panel) panel.hidden = !on;
      });
    }
    tabs.forEach(function (t, i) {
      t.tabIndex = t.getAttribute('aria-selected') === 'true' ? 0 : -1;
      t.addEventListener('click', function () { select(t); });
      t.addEventListener('keydown', function (e) {
        var rtl = document.dir === 'rtl';
        var next = (e.key === 'ArrowLeft') === rtl ? 1 : -1;
        if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
          e.preventDefault();
          var n = tabs[(i + next + tabs.length) % tabs.length];
          n.focus(); select(n);
        }
      });
    });
  });

  // select all
  var all = document.querySelector('[data-check-all]');
  if (all) all.addEventListener('change', function () {
    document.querySelectorAll('input[name="ids[]"]').forEach(function (c) { c.checked = all.checked; });
  });

  // confirmations
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!confirm(f.getAttribute('data-confirm'))) { e.preventDefault(); return; }
      var ask = f.querySelector('[data-ask-password]');
      if (ask) {
        var pw = prompt('לאישור, הקלידו את הסיסמה שלכם:');
        if (!pw) { e.preventDefault(); return; }
        ask.value = pw;
      }
    });
  });
  var bulkBtn = document.querySelector('[data-confirm-bulk]');
  if (bulkBtn) bulkBtn.addEventListener('click', function (e) {
    var n = document.querySelectorAll('input[name="ids[]"]:checked').length;
    var sel = document.getElementById('bulk');
    if (!n) { e.preventDefault(); alert('סמנו קודם מוצרים.'); return; }
    if (sel && sel.value === 'delete' && !confirm('למחוק ' + n + ' מוצרים לצמיתות?')) e.preventDefault();
  });

  // image preview
  var url = document.getElementById('image_url');
  var prev = document.querySelector('[data-preview]');
  if (url && prev) url.addEventListener('change', function () {
    if (/^https?:\/\//.test(url.value)) { prev.src = url.value; prev.hidden = false; }
  });
  var file = document.getElementById('image_file');
  if (file && prev) file.addEventListener('change', function () {
    if (file.files && file.files[0]) { prev.src = URL.createObjectURL(file.files[0]); prev.hidden = false; }
  });

  // copy
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var el = document.querySelector(b.getAttribute('data-copy'));
      if (el && navigator.clipboard) navigator.clipboard.writeText(el.textContent.trim()).then(function () { b.textContent = 'הועתק ✓'; });
    });
  });
})();
