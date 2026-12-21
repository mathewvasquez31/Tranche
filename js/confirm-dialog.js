// Site-styled replacement for window.confirm(): any <form data-confirm="Message" data-confirm-label="Delete">
(function () {
  var d = document.getElementById('confirm-dialog');
  if (!d || typeof d.showModal !== 'function') { return; }
  var msg = d.querySelector('[data-msg]'), ok = d.querySelector('[data-ok]'), pending = null;

  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.dataset || !f.dataset.confirm || f.dataset.confirmed) { return; }
    e.preventDefault();
    pending = { form: f, by: e.submitter };
    msg.textContent = f.dataset.confirm;
    ok.textContent = f.dataset.confirmLabel || 'Confirm';
    ok.className = f.dataset.confirmLabel ? 'btn btn-danger' : 'btn btn-dark';
    d.showModal();
  }, true);

  ok.addEventListener('click', function () {
    if (!pending) { return; }
    var p = pending; pending = null; d.close();
    p.form.dataset.confirmed = '1';
    p.form.requestSubmit(p.by);
  });
  d.querySelector('[data-cancel]').addEventListener('click', function () { pending = null; d.close(); });
  d.addEventListener('cancel', function () { pending = null; });
})();
