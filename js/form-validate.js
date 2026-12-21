// Inline "required"/format messages for any <form data-validate>: shown on leaving a field, cleared once it is valid.
(function () {
  function message(el) {
    var v = el.validity;
    if (v.valueMissing) { return el.tagName === 'SELECT' ? 'Please choose an option.' : el.type === 'file' ? 'Please choose a file.' : 'This field is required.'; }
    if (v.rangeUnderflow) { return 'Must be at least ' + el.min + '.'; }
    if (v.rangeOverflow) { return 'Must be at most ' + el.max + '.'; }
    if (v.badInput) { return 'Enter a valid number.'; }
    if (v.typeMismatch) { return 'Enter a valid value.'; }
    if (v.tooLong) { return 'Too long (max ' + el.maxLength + ' characters).'; }
    return el.validationMessage || 'Invalid value.';
  }
  function show(el) {
    var box = el.parentNode.querySelector('.field-error[data-for="' + el.id + '"]');
    if (el.validity.valid) {
      if (box) { box.remove(); }
      el.classList.remove('is-invalid'); el.removeAttribute('aria-invalid');
      return true;
    }
    if (!box) {
      box = document.createElement('p');
      box.className = 'field-error'; box.setAttribute('data-for', el.id); box.setAttribute('role', 'alert');
      el.insertAdjacentElement('afterend', box);
    }
    box.textContent = message(el);
    el.classList.add('is-invalid'); el.setAttribute('aria-invalid', 'true');
    return false;
  }
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.noValidate = true;
    var fields = form.querySelectorAll('input:not([type=hidden]), select, textarea');
    fields.forEach(function (el) {
      el.addEventListener('blur', function () { show(el); });
      el.addEventListener('input', function () { if (el.classList.contains('is-invalid')) { show(el); } });
      el.addEventListener('change', function () { show(el); });
    });
    form.addEventListener('submit', function (e) {
      var first = null;
      fields.forEach(function (el) { if (!show(el) && !first) { first = el; } });
      if (first) { e.preventDefault(); first.focus(); }
    });
  });
})();
