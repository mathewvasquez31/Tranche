/* =========================================================
   CELESTIA TRAVELS AND TOURS — js/my-bookings.js
   Customer bookings and passenger records (portal flow)

     Page: my-bookings.html (#bookings-list, #pax-dialog)

     1. Booking cards      -> status badge and pay-before countdown
     2. Loading bookings   -> loading, empty and error states
     3. Passenger pop-up   -> passenger list with add and edit form
     4. Save passenger     -> validates, then adds or updates
     5. Start              -> sign-in guard, then the first load
   ========================================================= */

(function () {
  'use strict';

  const list = document.getElementById('bookings-list');
  const dialog = document.getElementById('pax-dialog');
  const paxForm = document.getElementById('pax-form');
  const paxList = document.getElementById('pax-list');
  const paxError = document.getElementById('pax-error');
  const timers = [];                      // countdown elements that are updated every second
  let bookings = [];
  let openBooking = null;                 // booking whose passengers are on screen
  let passengers = [];

  /* ---------- 1. BOOKING CARDS ---------- */
  function statusClass(status) { return 'pt-status is-' + status.toLowerCase(); }

  function countdownBox(booking) {
    const box = UI.el('p', { class: 'pt-countdown' });
    const deadline = new Date(booking.payment_deadline).getTime();
    function tick() {
      const left = deadline - Date.now();
      box.textContent = '';
      if (left <= 0) {
        box.appendChild(UI.el('strong', {}, 'Payment window closed. This booking has expired.'));
        box.classList.add('is-expired');
        const badge = box.closest('.pt-booking') && box.closest('.pt-booking').querySelector('.pt-status');
        if (badge) { badge.className = statusClass('Expired'); badge.textContent = 'Expired'; }
        return false;
      }
      box.classList.toggle('is-urgent', left < 6 * 3600 * 1000);
      box.appendChild(document.createTextNode('Pay within '));
      box.appendChild(UI.el('strong', {}, UI.formatCountdown(left)));
      box.appendChild(document.createTextNode(' (by ' + UI.formatDateTime(booking.payment_deadline) + ')'));
      return true;
    }
    tick();
    timers.push(tick);
    return box;
  }

  function bookingCard(booking) {
    const paxDone = booking.passenger_count >= booking.group_size;
    const card = UI.el('article', { class: 'pt-booking', 'data-id': booking.id },
      UI.el('header', { class: 'pt-booking-head' },
        UI.el('div', {}, UI.el('p', { class: 'selected-label' }, booking.invoice_ref),
          UI.el('h2', { class: 'pt-card-title' }, booking.nation + ' (' + booking.days + 'D/' + booking.nights + 'N)')),
        UI.el('span', { class: statusClass(booking.status) }, booking.status)),
      UI.el('dl', { class: 'pt-facts' },
        UI.el('div', {}, UI.el('dt', {}, 'Departure'), UI.el('dd', {}, UI.formatDate(booking.start_date))),
        UI.el('div', {}, UI.el('dt', {}, 'Travelers'), UI.el('dd', {}, UI.travelers(booking.group_size))),
        UI.el('div', {}, UI.el('dt', {}, 'Total'), UI.el('dd', {}, UI.peso(booking.total)))),
      UI.el('ul', { class: 'pt-lines-mini' }, booking.lines.map(function (line) {
        return UI.el('li', {}, line.label + ' x ' + line.qty + ' = ' + UI.peso(line.amount));
      })));
    if (booking.status === 'Pending') { card.appendChild(countdownBox(booking)); }
    if (booking.status === 'Confirmed') { card.appendChild(UI.el('p', { class: 'pt-countdown is-ok' }, 'Payment received. Your slots are held.')); }

    const button = UI.el('button', { type: 'button', class: 'btn ' + (paxDone ? 'btn-light' : 'btn-dark') },
      'Passengers (' + booking.passenger_count + ' of ' + booking.group_size + ')');
    button.addEventListener('click', function () { openPassengers(booking); });
    card.appendChild(UI.el('div', { class: 'pt-booking-foot' }, button,
      paxDone ? null : UI.el('span', { class: 'pt-muted' }, 'Please add all travelers before departure.')));
    return card;
  }
  /* ---------- 2. LOADING BOOKINGS ---------- */
  async function load() {
    timers.length = 0;
    list.setAttribute('aria-busy', 'true');
    UI.showState(list, 'loading', 'Loading your bookings...');
    try {
      const data = await Api.myBookings();
      bookings = data.bookings;
      list.textContent = '';
      if (bookings.length === 0) {
        UI.showState(list, 'empty', 'You have no bookings yet.');
        list.firstChild.appendChild(UI.el('a', { class: 'btn btn-dark', href: 'catalog.html' }, 'Browse packages'));
      } else {
        bookings.forEach(function (booking) { list.appendChild(bookingCard(booking)); });
      }
    } catch (error) {
      UI.showState(list, 'error', error.message, load);
    }
    list.setAttribute('aria-busy', 'false');
  }

  // One timer for all countdowns
  setInterval(function () { timers.forEach(function (tick) { tick(); }); }, 1000);

  /* ---------- 3. PASSENGER POP-UP ---------- */
  const nameField = paxForm.elements.full_name;
  const birthField = paxForm.elements.birthdate;
  const idField = paxForm.elements.id_number;
  UI.liveCheck(nameField, UI.Validate.name);
  UI.liveCheck(birthField, UI.Validate.birthdate);
  UI.liveCheck(idField, UI.Validate.idNumber);

  function resetForm() {
    paxForm.reset();
    paxForm.elements.id.value = '';
    [nameField, birthField, idField].forEach(UI.clearError);
    paxError.hidden = true;
    document.getElementById('pax-form-title').textContent = 'Add passenger';
    document.getElementById('pax-save').textContent = 'Save passenger';
    document.getElementById('pax-cancel').hidden = true;
  }

  function startEdit(passenger) {
    paxForm.hidden = false;                          // the form may be hidden when the list is full
    paxForm.elements.id.value = passenger.id;
    nameField.value = passenger.full_name;
    birthField.value = passenger.birthdate;
    idField.value = passenger.id_number;
    document.getElementById('pax-form-title').textContent = 'Edit passenger';
    document.getElementById('pax-save').textContent = 'Save changes';
    document.getElementById('pax-cancel').hidden = false;
    nameField.focus();
  }

  function renderPassengers() {
    paxList.textContent = '';
    const full = passengers.length >= openBooking.group_size;
    document.getElementById('pax-sub').textContent = openBooking.invoice_ref + ' · ' +
      passengers.length + ' of ' + openBooking.group_size + ' added';
    if (passengers.length === 0) {
      paxList.appendChild(UI.el('p', { class: 'pt-muted' }, 'No passengers added yet.'));
    }
    const ul = UI.el('ul', { class: 'pt-pax-list' });
    passengers.forEach(function (passenger, index) {
      const edit = UI.el('button', { type: 'button', class: 'pt-link', 'aria-label': 'Edit ' + passenger.full_name }, 'Edit');
      edit.addEventListener('click', function () { startEdit(passenger); });
      ul.appendChild(UI.el('li', {},
        UI.el('span', {}, (index + 1) + '. ', UI.el('strong', {}, passenger.full_name)),
        UI.el('span', { class: 'pt-muted' }, 'Born ' + UI.formatDate(passenger.birthdate)), edit));
    });
    paxList.appendChild(ul);
    // Hide the "add" form when every seat has a passenger (editing is still possible)
    const editing = paxForm.elements.id.value !== '';
    paxForm.hidden = full && !editing;
    if (full) { paxList.appendChild(UI.el('p', { class: 'pt-countdown is-ok' }, 'All travelers added. Use Edit to change details.')); }
  }

  async function openPassengers(booking) {
    openBooking = booking;
    resetForm();
    paxList.textContent = '';
    UI.showState(paxList, 'loading', 'Loading passengers...');
    dialog.showModal();
    try {
      passengers = (await Api.passengers(booking.id)).passengers;
      renderPassengers();
    } catch (error) {
      UI.showState(paxList, 'error', error.message, function () { openPassengers(booking); });
    }
  }
  /* ---------- 4. SAVE PASSENGER ---------- */
  paxForm.addEventListener('submit', async function (event) {
    event.preventDefault();
    paxError.hidden = true;
    const ok = UI.checkAll([[nameField, UI.Validate.name], [birthField, UI.Validate.birthdate], [idField, UI.Validate.idNumber]]);
    if (!ok) { return; }

    const payload = { full_name: nameField.value.trim(), birthdate: birthField.value, id_number: idField.value.trim() };
    const editingId = paxForm.elements.id.value;
    const button = document.getElementById('pax-save');
    button.disabled = true;
    try {
      if (editingId) {
        payload.id = Number(editingId);
        const saved = (await Api.updatePassenger(payload)).passenger;
        passengers = passengers.map(function (item) { return item.id === saved.id ? saved : item; });
      } else {
        payload.booking_id = openBooking.id;
        passengers.push((await Api.addPassenger(payload)).passenger);
      }
      resetForm();
      renderPassengers();
      openBooking.passenger_count = passengers.length;
    } catch (error) {
      UI.showServerErrors(paxForm, error);
      paxError.textContent = error.message;
      paxError.hidden = false;
    }
    button.disabled = false;
  });

  document.getElementById('pax-cancel').addEventListener('click', function () { resetForm(); renderPassengers(); });
  document.getElementById('pax-close').addEventListener('click', function () { dialog.close(); });
  // Clicking the dark area outside the box closes the pop-up too
  dialog.addEventListener('click', function (event) { if (event.target === dialog) { dialog.close(); } });
  dialog.addEventListener('close', function () { load(); });


  /* ---------- 5. START ---------- */
  UI.requireLogin().then(function (user) {
    UI.wireHeader(user);
    load();
  });
})();