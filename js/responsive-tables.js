// Phones: show each .portal-table row as a stacked card. Labels come from the column headers.
(function () {
  document.querySelectorAll('.portal-table').forEach(function (t) {
    var heads = Array.prototype.map.call(t.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
    if (!heads.length) { return; }
    t.classList.add('stack-on-phone');
    t.querySelectorAll('tbody tr').forEach(function (tr) {
      Array.prototype.forEach.call(tr.children, function (td, i) {
        if (heads[i] && !td.hasAttribute('data-label')) { td.setAttribute('data-label', heads[i]); }
      });
    });
  });
})();
