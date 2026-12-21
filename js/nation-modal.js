// Create-nation dialog for director/packages.php
(function () {
  var dlg = document.getElementById('nation-dialog');
  var select = document.getElementById('nation_id');
  if (!dlg || typeof dlg.showModal !== 'function') { return; }

  function openDialog() { if (!dlg.open) { dlg.showModal(); } }
  function closeDialog() { if (dlg.open) { dlg.close(); } }

  if (select) {
    select.addEventListener('change', function () {
      if (select.value === '__new__') { select.value = ''; openDialog(); }
    });
  }
  document.querySelectorAll('[data-open-nation-dialog]').forEach(function (b) {
    b.addEventListener('click', function (e) { e.preventDefault(); openDialog(); });
  });
  document.querySelectorAll('[data-close-nation-dialog]').forEach(function (b) {
    b.addEventListener('click', function (e) { e.preventDefault(); closeDialog(); });
  });
  dlg.addEventListener('click', function (e) { if (e.target === dlg) { closeDialog(); } });
  if (dlg.getAttribute('data-open') === '1') { openDialog(); }
})();
