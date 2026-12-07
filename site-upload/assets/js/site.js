(function () {
  var chips = Array.prototype.slice.call(document.querySelectorAll('.chip[data-filter]'));
  var cards = Array.prototype.slice.call(document.querySelectorAll('#product-grid .card'));
  if (!chips.length) return;

  function apply(cat) {
    if (!chips.some(function (c) { return c.getAttribute('data-filter') === cat; })) cat = 'all';
    chips.forEach(function (c) { c.setAttribute('aria-pressed', c.getAttribute('data-filter') === cat ? 'true' : 'false'); });
    cards.forEach(function (card) { card.hidden = !(cat === 'all' || card.getAttribute('data-cat') === cat); });
  }

  chips.forEach(function (c) {
    c.addEventListener('click', function () {
      var cat = c.getAttribute('data-filter');
      apply(cat);
      if (history.replaceState) history.replaceState(null, '', cat === 'all' ? location.pathname + location.search + '#picks' : location.pathname + location.search + '#picks=' + cat);
    });
  });

  // links in the menu and footer that point to a category
  document.querySelectorAll('[data-cat-link]').forEach(function (a) {
    a.addEventListener('click', function () { apply(a.getAttribute('data-cat-link')); });
  });

  var m = location.hash.match(/^#picks=([a-z0-9-]+)$/);
  if (m) {
    apply(m[1]);
    var el = document.getElementById('picks');
    if (el) el.scrollIntoView();
  }
})();
