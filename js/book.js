/* =========================================================
   CELESTIA TRAVELS AND TOURS — js/book.js
   Customer booking form (portal flow)

     Page: book.html (#book-form), opened with ?departure=<id>

     1. Trip summary     -> package, date, price and slots left
     2. Itemized lines   -> package + add-ons with a live total
     3. Add-ons          -> per traveler or per booking
     4. Group size       -> +/- buttons, capped by slots left
     5. Submit           -> sends the booking, shows the invoice reference
     6. Loading          -> sign-in guard, add-ons and the departure
   ========================================================= */

(function () {
  'use strict';

  const MAX_GROUP = 20;
  const form = document.getElementById('book-form');
  const stateBox = document.getElementById('book-state');
  const errorBox = document.getElementById('book-error');
  const sizeInput = document.getElementById('group-size');

  const state = { pkg: null, departure: null, addons: [], chosen: new Set(), size: 2 };

  function maxSize() { return Math.min(MAX_GROUP, state.departure.left); }

  /* ---------- 1. TRIP SUMMARY ---------- */
  function renderTrip() {
    const pkg = state.pkg;
    document.getElementById('trip-code').textContent = pkg.code;
    document.getElementById('trip-name').textContent = pkg.nation;
    document.getElementById('trip-date').textContent = 'Departs ' + UI.formatDate(state.departure.start_date);
    document.getElementById('trip-price').textContent = UI.peso(pkg.price) + ' / head';
    document.getElementById('trip-badge').textContent = pkg.days + 'D / ' + pkg.nights + 'N';

    const left = state.departure.left;
    const badge = document.getElementById('trip-slots');
    badge.className = 'slots-badge' + (left <= 3 ? ' is-low' : '');
    badge.textContent = left <= 3 ? 'Only ' + left + ' slot' + (left === 1 ? '' : 's') + ' left' : left + ' slots remaining';
    document.getElementById('size-hint').textContent = 'You can book up to ' + maxSize() + ' travelers on this departure.';
  }
/* ---------- 2. ITEMIZED LINES ---------- */
  function lines() {
    const size = state.size;
    const result = [{ label: state.pkg.nation + ' package (' + state.pkg.code + ')', qty: size, unit: state.pkg.price }];
    state.addons.forEach(function (addon) {
      if (!state.chosen.has(addon.id)) { return; }
      result.push({ label: addon.name, qty: addon.per === 'booking' ? 1 : size, unit: addon.price });
    });
    return result;
  }

  function renderLines() {
    sizeInput.value = state.size;
    const body = document.getElementById('line-items');
    body.textContent = '';
    let total = 0;
    lines().forEach(function (line) {
      const amount = line.qty * line.unit;
      total += amount;
      body.appendChild(UI.el('tr', {},
        UI.el('td', {}, line.label), UI.el('td', {}, line.qty),
        UI.el('td', {}, UI.peso(line.unit)), UI.el('td', {}, UI.peso(amount))));
    });
    document.getElementById('grand-total').textContent = UI.peso(total);
  }
  /* ---------- 3. ADD-ONS ---------- */
  function renderAddons() {
    const list = document.getElementById('addon-list');
    list.textContent = '';
    state.addons.forEach(function (addon) {
      const box = UI.el('input', { type: 'checkbox', id: 'addon-' + addon.id, value: addon.id });
      box.addEventListener('change', function () {
        if (box.checked) { state.chosen.add(addon.id); } else { state.chosen.delete(addon.id); }
        renderLines();
      });
      list.appendChild(UI.el('label', { class: 'pt-addon', for: 'addon-' + addon.id }, box,
        UI.el('span', { class: 'pt-addon-name' }, addon.name),
        UI.el('span', { class: 'pt-addon-price' }, UI.peso(addon.price) + (addon.per === 'booking' ? ' per booking' : ' per traveler'))));
    });
  }

  /* ---------- 4. GROUP SIZE ---------- */
  document.querySelectorAll('.size-btn').forEach(function (button) {
    button.addEventListener('click', function () {
      state.size = Math.min(maxSize(), Math.max(1, state.size + Number(button.dataset.step)));
      renderLines();
    });
  });

  /* ---------- 5. SUBMIT ---------- */
  function showError(message) {
    errorBox.textContent = message;
    errorBox.hidden = !message;
    if (message) { errorBox.scrollIntoView({ block: 'center' }); }
  }

  function row(label, value) {
    return UI.el('div', { class: 'review-row' }, UI.el('span', {}, label), UI.el('strong', {}, value));
  }

  function openConfirmation(booking) {
    document.getElementById('confirm-ref').textContent = booking.invoice_ref;
    const rows = document.getElementById('confirm-rows');
    rows.textContent = '';
    rows.appendChild(row('Package', booking.nation + ' (' + booking.days + 'D/' + booking.nights + 'N)'));
    rows.appendChild(row('Departure', UI.formatDate(booking.start_date)));
    rows.appendChild(row('Travelers', UI.travelers(booking.group_size)));
    rows.appendChild(row('Total amount', UI.peso(booking.total)));
    rows.appendChild(row('Pay before', UI.formatDateTime(booking.payment_deadline)));
    document.getElementById('confirm-dialog').showModal();
  }

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    showError('');
    const requests = form.elements.requests;
    if (!UI.check(requests, UI.Validate.requests)) { requests.focus(); return; }
    if (state.size < 1 || state.size > maxSize()) { showError('Please choose a group size that fits the slots left.'); return; }

    const button = document.getElementById('book-submit');
    button.disabled = true;                              // stops a double click from booking twice
    button.textContent = 'Submitting...';
    try {
      const result = await Api.createBooking({
        departure_id: state.departure.id,
        group_size: state.size,
        addons: Array.from(state.chosen).map(function (id) { return { id: id, qty: 1 }; }),
        requests: requests.value.trim()
      });
      form.querySelectorAll('input, textarea, button').forEach(function (field) { field.disabled = true; });
      openConfirmation(result.booking);
    } catch (error) {
      if (error.status === 401) { location.href = 'login.html?next=' + encodeURIComponent('book.html' + location.search); return; }
      showError(error.message);
      if (error.status === 409) { await loadDeparture(); }    // slots changed: refresh the numbers
      button.disabled = false;
      button.textContent = 'Submit booking';
    }
  });

  UI.liveCheck(form.elements.requests, UI.Validate.requests);

  /* ---------- 6. LOADING ---------- */
  async function loadDeparture() {
    const id = Number(new URLSearchParams(location.search).get('departure'));
    const data = await Api.packages({});
    for (let i = 0; i < data.packages.length; i += 1) {
      const found = data.packages[i].departures.find(function (item) { return item.id === id; });
      if (found) { state.pkg = data.packages[i]; state.departure = found; break; }
    }
    if (!state.departure) { throw UI_ERROR('That departure could not be found.'); }
    if (state.departure.left === 0) { throw UI_ERROR('Sorry, this departure is full. Please choose another date.'); }
    state.size = Math.min(state.size, maxSize());
    renderTrip();
    renderLines();
  }

  function UI_ERROR(message) { return new Error(message); }

  async function start(user) {
    UI.wireHeader(user);
    UI.showState(stateBox, 'loading', 'Loading your trip...');
    try {
      const addons = await Api.addons();
      state.addons = addons.addons;
      await loadDeparture();
      renderAddons();
      stateBox.textContent = '';
      form.hidden = false;
    } catch (error) {
      UI.showState(stateBox, 'error', error.message, error.status ? start.bind(null, user) : null);
      if (!error.status) { stateBox.appendChild(UI.el('a', { class: 'btn btn-dark', href: 'catalog.html' }, 'Back to packages')); }
    }
  }

  UI.requireLogin().then(start);
})();