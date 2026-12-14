/* =========================================================
   CELESTIA TRAVELS AND TOURS — js/api.js
   The only file that talks to the backend (portal flow)

   To go live, change only this file:
   USE_MOCK = false, then set API_BASE to the PHP endpoints folder.

     1. Settings    -> USE_MOCK, API_BASE, payment window
     2. Error type  -> ApiError (message, status, field messages)
     3. Real mode   -> calls the PHP endpoints
     4. Mock mode   -> fake server kept in the browser (localStorage)
     5. Export      -> window.Api, window.ApiError, window.PORTAL
   ========================================================= */
   
(function () {
  'use strict';

  /* ---------- 1. SETTINGS ---------- */
  const USE_MOCK = true;
  const API_BASE = 'api/';                     // used only when USE_MOCK is false
  const PAYMENT_WINDOW_HOURS = 48;             // mock only: time to pay before a booking expires
  const MAX_PASSWORD_LENGTH = 72;

  /* ---------- 2. ERROR TYPE ---------- */
  // Pages show error.message, and error.fields[name] under the matching input
  function ApiError(message, status, fields) {
    const error = new Error(message);
    error.status = status || 400;
    error.fields = fields || {};
    return error;
  }

  /* ---------- 3. REAL MODE ---------- */
  async function http(method, path, body) {
    let response;
    try {
      response = await fetch(API_BASE + path, {
        method: method,
        credentials: 'same-origin',
        headers: body ? { 'Content-Type': 'application/json' } : {},
        body: body ? JSON.stringify(body) : undefined
      });
    } catch (networkError) {
      throw ApiError('Cannot reach the server. Check your connection and try again.', 0);
    }
    let data = {};
    try { data = await response.json(); } catch (parseError) { /* empty body */ }
    if (!response.ok) {
      throw ApiError(data.error || 'Something went wrong. Please try again.', response.status, data.fields);
    }
    return data;
  }

  const realApi = {
    login: function (email, password) { return http('POST', 'auth/login.php', { email: email, password: password }); },
    register: function (name, email, password) { return http('POST', 'auth/register.php', { name: name, email: email, password: password }); },
    logout: function () { return http('POST', 'auth/logout.php'); },
    me: function () { return http('GET', 'auth/me.php'); },
    packages: function (filters) { return http('GET', 'packages.php?' + new URLSearchParams(filters)); },
    addons: function () { return http('GET', 'addons.php'); },
    createBooking: function (payload) { return http('POST', 'bookings.php', payload); },
    myBookings: function () { return http('GET', 'bookings.php'); },
    passengers: function (bookingId) { return http('GET', 'passengers.php?booking_id=' + encodeURIComponent(bookingId)); },
    addPassenger: function (payload) { return http('POST', 'passengers.php', payload); },
    updatePassenger: function (payload) { return http('PUT', 'passengers.php', payload); }
  };

  /* ---------- 4. MOCK MODE ---------- */

  const DB_KEY = 'celestia_mock_db_v1';
  const SESSION_KEY = 'celestia_mock_session_v1';

  function pause(ms) { return new Promise(function (resolve) { setTimeout(resolve, ms); }); }

  function addDays(date, days) {
    const copy = new Date(date.getTime());
    copy.setDate(copy.getDate() + days);
    return copy;
  }

  function isoDate(date) {
    return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' +
      String(date.getDate()).padStart(2, '0');
  }

  // Seed data, same 7 packages as the nation pages. Departures are always in the future.
  function seedDb() {
    const now = new Date();
    const nextSaturday = addDays(now, ((6 - now.getDay() + 7) % 7) || 7);
    const base = [
      ['MOND-01', 'Mondstadt', 3, 2, 12500, 'assets/mondstadt/mondstadt_tourpackagepic.png'],
      ['LIYU-02', 'Liyue', 4, 3, 15000, 'assets/liyue/tour_package.jpg'],
      ['INAZ-03', 'Inazuma', 4, 3, 18000, 'assets/inazuma/tour_packagepic.jpg'],
      ['SUME-04', 'Sumeru', 3, 3, 14000, 'assets/sumeru/tour_packagepic.jpg'],
      ['FONT-05', 'Fontaine', 5, 4, 20000, 'assets/fontaine/fontaine price card image.webp'],
      ['NATL-06', 'Natlan', 4, 3, 16500, 'assets/natlan/Natlan image price card.webp'],
      ['SNEZ-07', 'Snezhnaya', 5, 4, 22000, 'assets/snezhnaya/snezhnaya price card image.webp']
    ];
    const leftPattern = [10, 6, 1, 15, 0, 8, 3];
    const db = { users: [], packages: [], departures: [], bookings: [], passengers: [], nextBooking: 1, nextPassenger: 1, nextUser: 3 };

    // Sample accounts for the demo (the real ones come from seed.sql)
    db.users.push({ id: 1, name: 'Demo Customer', email: 'customer@example.com', password: 'Customer123', role: 'customer' });
    db.users.push({ id: 2, name: 'Demo Director', email: 'director@example.com', password: 'Director123', role: 'director' });

    base.forEach(function (row, index) {
      db.packages.push({ id: index + 1, code: row[0], nation: row[1], days: row[2], nights: row[3], price: row[4], photo: row[5] });
      for (let k = 0; k < 4; k += 1) {
        const start = addDays(nextSaturday, (k * 7) + (index % 2));
        const capacity = 15;
        const left = leftPattern[(index + k * 3) % leftPattern.length];
        db.departures.push({
          id: (index * 4) + k + 1, package_id: index + 1,
          start_date: isoDate(start), capacity: capacity, booked: capacity - left
        });
      }
    });
    return db;
  }

  function loadDb() {
    try {
      const saved = JSON.parse(localStorage.getItem(DB_KEY));
      if (saved) { return saved; }
    } catch (error) { /* start fresh */ }
    const fresh = seedDb();
    saveDb(fresh);
    return fresh;
  }

  function saveDb(db) {
    try { localStorage.setItem(DB_KEY, JSON.stringify(db)); } catch (error) { /* ignore */ }
  }

  function currentUser(db) {
    try {
      const id = Number(sessionStorage.getItem(SESSION_KEY));
      return db.users.find(function (user) { return user.id === id; }) || null;
    } catch (error) { return null; }
  }

  function requireUser(db) {
    const user = currentUser(db);
    if (!user) { throw ApiError('Please sign in first.', 401); }
    return user;
  }

  function publicUser(user) {
    return { id: user.id, name: user.name, email: user.email, role: user.role };
  }

  const ADDONS = [
    { id: 1, name: 'Travel insurance', price: 500, per: 'traveler' },
    { id: 2, name: 'Extra local food pack', price: 350, per: 'traveler' },
    { id: 3, name: 'Private photographer (half day)', price: 2500, per: 'booking' }
  ];

  function packageView(db, pkg) {
    const departures = db.departures
      .filter(function (departure) { return departure.package_id === pkg.id; })
      .map(function (departure) {
        return { id: departure.id, start_date: departure.start_date, capacity: departure.capacity,
          left: departure.capacity - departure.booked };
      });
    return Object.assign({}, pkg, { departures: departures });
  }

  function bookingView(db, booking) {
    const departure = db.departures.find(function (item) { return item.id === booking.departure_id; });
    const pkg = db.packages.find(function (item) { return item.id === departure.package_id; });
    let status = booking.status;
    if (status === 'Pending' && new Date(booking.payment_deadline) < new Date()) { status = 'Expired'; }
    return Object.assign({}, booking, {
      status: status, package_code: pkg.code, nation: pkg.nation, days: pkg.days, nights: pkg.nights,
      start_date: departure.start_date,
      passenger_count: db.passengers.filter(function (p) { return p.booking_id === booking.id; }).length
    });
  }

  const mockApi = {
    login: async function (email, password) {
      await pause(250);
      const db = loadDb();
      const user = db.users.find(function (item) { return item.email.toLowerCase() === String(email).toLowerCase(); });
      // Same message for a wrong email and a wrong password, so accounts cannot be guessed
      if (!user || user.password !== password) { throw ApiError('Incorrect email or password.', 401); }
      sessionStorage.setItem(SESSION_KEY, String(user.id));
      return { user: publicUser(user) };
    },
    register: async function (name, email, password) {
      await pause(250);
      const db = loadDb();
      if (db.users.some(function (item) { return item.email.toLowerCase() === String(email).toLowerCase(); })) {
        throw ApiError('That email already has an account.', 409, { email: 'That email already has an account.' });
      }
      const user = { id: db.nextUser, name: name, email: email, password: password, role: 'customer' };
      db.nextUser += 1;
      db.users.push(user);
      saveDb(db);
      sessionStorage.setItem(SESSION_KEY, String(user.id));
      return { user: publicUser(user) };
    },
    logout: async function () {
      sessionStorage.removeItem(SESSION_KEY);
      return { ok: true };
    },
    me: async function () {
      const user = currentUser(loadDb());
      if (!user) { throw ApiError('Please sign in first.', 401); }
      return { user: publicUser(user) };
    },
    packages: async function (filters) {
      await pause(300);
      const db = loadDb();
      requireUser(db);
      let list = db.packages.map(function (pkg) { return packageView(db, pkg); });
      if (filters.nation) { list = list.filter(function (pkg) { return pkg.nation === filters.nation; }); }
      if (filters.max_price) { list = list.filter(function (pkg) { return pkg.price <= Number(filters.max_price); }); }
      list = list.map(function (pkg) {
        pkg.departures = pkg.departures.filter(function (departure) {
          const monthOk = !filters.month || departure.start_date.slice(0, 7) === filters.month;
          const slotsOk = !filters.available || departure.left > 0;
          return monthOk && slotsOk;
        });
        return pkg;
      });
      // With a month or availability filter, hide packages that have no matching departure
      if (filters.month || filters.available) {
        list = list.filter(function (pkg) { return pkg.departures.length > 0; });
      }
      return { packages: list };
    },
    addons: async function () {
      await pause(100);
      return { addons: ADDONS };
    },
    createBooking: async function (payload) {
      await pause(400);
      const db = loadDb();
      const user = requireUser(db);
      const departure = db.departures.find(function (item) { return item.id === Number(payload.departure_id); });
      if (!departure) { throw ApiError('That departure no longer exists.', 404); }
      const size = Number(payload.group_size);
      if (!Number.isInteger(size) || size < 1 || size > 20) {
        throw ApiError('Group size must be from 1 to 20.', 422, { group_size: 'Group size must be from 1 to 20.' });
      }
      // Slot check happens here, on the "server", at the moment of booking
      const left = departure.capacity - departure.booked;
      if (size > left) {
        throw ApiError(left === 0 ? 'Sorry, this departure just filled up.' :
          'Only ' + left + ' slot' + (left === 1 ? '' : 's') + ' left. Please lower the group size.', 409);
      }
      const pkg = db.packages.find(function (item) { return item.id === departure.package_id; });
      const lines = [{ label: pkg.nation + ' package (' + pkg.code + ')', qty: size, unit: pkg.price, amount: pkg.price * size }];
      (payload.addons || []).forEach(function (chosen) {
        const addon = ADDONS.find(function (item) { return item.id === Number(chosen.id); });
        if (!addon) { return; }
        const qty = addon.per === 'booking' ? 1 : size;
        lines.push({ label: addon.name, qty: qty, unit: addon.price, amount: addon.price * qty });
      });
      const total = lines.reduce(function (sum, line) { return sum + line.amount; }, 0);
      const created = new Date();
      const booking = {
        id: db.nextBooking, user_id: user.id, departure_id: departure.id, group_size: size,
        invoice_ref: 'INV-' + created.getFullYear() + '-' + String(db.nextBooking).padStart(4, '0'),
        lines: lines, total: total, requests: payload.requests || '', status: 'Pending',
        created_at: created.toISOString(),
        payment_deadline: new Date(created.getTime() + PAYMENT_WINDOW_HOURS * 3600 * 1000).toISOString()
      };
      db.nextBooking += 1;
      departure.booked += size;                 // slot decrement
      db.bookings.push(booking);
      saveDb(db);
      return { booking: bookingView(db, booking) };
    },
    myBookings: async function () {
      await pause(300);
      const db = loadDb();
      const user = requireUser(db);
      const mine = db.bookings.filter(function (item) { return item.user_id === user.id; })
        .map(function (item) { return bookingView(db, item); })
        .sort(function (a, b) { return b.id - a.id; });
      return { bookings: mine };
    },
    passengers: async function (bookingId) {
      await pause(150);
      const db = loadDb();
      const user = requireUser(db);
      const booking = db.bookings.find(function (item) { return item.id === Number(bookingId) && item.user_id === user.id; });
      if (!booking) { throw ApiError('Booking not found.', 404); }
      return { passengers: db.passengers.filter(function (p) { return p.booking_id === booking.id; }) };
    },
    addPassenger: async function (payload) {
      await pause(200);
      const db = loadDb();
      const user = requireUser(db);
      const booking = db.bookings.find(function (item) { return item.id === Number(payload.booking_id) && item.user_id === user.id; });
      if (!booking) { throw ApiError('Booking not found.', 404); }
      const count = db.passengers.filter(function (p) { return p.booking_id === booking.id; }).length;
      if (count >= booking.group_size) { throw ApiError('All ' + booking.group_size + ' passengers are already added.', 409); }
      const passenger = { id: db.nextPassenger, booking_id: booking.id, full_name: payload.full_name,
        birthdate: payload.birthdate, id_number: payload.id_number || '' };
      db.nextPassenger += 1;
      db.passengers.push(passenger);
      saveDb(db);
      return { passenger: passenger };
    },
    updatePassenger: async function (payload) {
      await pause(200);
      const db = loadDb();
      const user = requireUser(db);
      const passenger = db.passengers.find(function (item) { return item.id === Number(payload.id); });
      const booking = passenger && db.bookings.find(function (item) { return item.id === passenger.booking_id && item.user_id === user.id; });
      if (!booking) { throw ApiError('Passenger not found.', 404); }
      passenger.full_name = payload.full_name;
      passenger.birthdate = payload.birthdate;
      passenger.id_number = payload.id_number || '';
      saveDb(db);
      return { passenger: passenger };
    }
  };

  /* ---------- 5. EXPORT ---------- */
  window.Api = USE_MOCK ? mockApi : realApi;
  window.ApiError = ApiError;
  window.PORTAL = { USE_MOCK: USE_MOCK, MAX_PASSWORD_LENGTH: MAX_PASSWORD_LENGTH };
})();



/* =========================================================
   CELESTIA TRAVELS AND TOURS — js/ui.js
   Small helpers shared by the customer portal pages

     1. Safe element builder  -> el()
     2. Formatters            -> pesos, dates, countdown
     3. Loading / empty / error states
     4. Validation            -> rules and error messages
     5. Sign-in guard         -> requireLogin()
     6. Header                -> wireHeader()
     7. Profile icon menu     -> dropdown with trip status and login
   ========================================================= */

(function () {
  'use strict';

  /* ---------- 1. SAFE ELEMENT BUILDER ---------- */
  // el('p', { class: 'note' }, 'Hello ', el('strong', {}, name))
  // Strings become text nodes, so a name like "<img onerror=...>" is only ever shown as text.
  function el(tag, attributes) {
    const node = document.createElement(tag);
    Object.keys(attributes || {}).forEach(function (key) {
      if (attributes[key] === false || attributes[key] == null) { return; }
      node.setAttribute(key, attributes[key] === true ? '' : attributes[key]);
    });
    // Children can be strings, elements, or arrays of them (for example from .map())
    const children = [].concat.apply([], Array.prototype.slice.call(arguments, 2));
    children.forEach(function (child) {
      if (child == null || child === false) { return; }
      node.appendChild(typeof child === 'string' || typeof child === 'number'
        ? document.createTextNode(String(child)) : child);
    });
    return node;
  }

  /* ---------- 2. FORMATTERS ---------- */
  function peso(amount) { return '₱' + Number(amount).toLocaleString('en-PH'); }

  const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  const DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

  // "2026-12-19" -> "Sat, Dec 19, 2026". Built from the parts, so time zones cannot shift the day.
  function formatDate(iso) {
    const parts = String(iso).slice(0, 10).split('-').map(Number);
    const date = new Date(parts[0], parts[1] - 1, parts[2]);
    return DAYS[date.getDay()] + ', ' + MONTHS[date.getMonth()] + ' ' + date.getDate() + ', ' + date.getFullYear();
  }

  function formatDateTime(isoString) {
    const date = new Date(isoString);
    const hours = date.getHours() % 12 || 12;
    return MONTHS[date.getMonth()] + ' ' + date.getDate() + ', ' + date.getFullYear() + ' ' + hours + ':' +
      String(date.getMinutes()).padStart(2, '0') + (date.getHours() >= 12 ? ' PM' : ' AM');
  }

  // Milliseconds left -> "1d 04h 12m 09s"
  function formatCountdown(ms) {
    if (ms <= 0) { return 'Expired'; }
    const total = Math.floor(ms / 1000);
    const days = Math.floor(total / 86400);
    const hours = Math.floor((total % 86400) / 3600);
    const minutes = Math.floor((total % 3600) / 60);
    const seconds = total % 60;
    const pad = function (n) { return String(n).padStart(2, '0'); };
    return (days > 0 ? days + 'd ' : '') + pad(hours) + 'h ' + pad(minutes) + 'm ' + pad(seconds) + 's';
  }

  function travelers(count) { return count + (count === 1 ? ' traveler' : ' travelers'); }

  /* ---------- 3. LOADING / EMPTY / ERROR STATES ---------- */
  // kind: 'loading' | 'empty' | 'error'. `retry` adds a "Try again" button.
  function showState(container, kind, message, retry) {
    container.textContent = '';
    const box = el('div', { class: 'pt-state is-' + kind, role: kind === 'error' ? 'alert' : 'status' });
    if (kind === 'loading') { box.appendChild(el('span', { class: 'pt-spinner', 'aria-hidden': 'true' })); }
    box.appendChild(el('p', {}, message));
    if (retry) {
      const button = el('button', { type: 'button', class: 'btn btn-dark' }, 'Try again');
      button.addEventListener('click', retry);
      box.appendChild(button);
    }
    container.appendChild(box);
  }

  /* ---------- 4. VALIDATION ---------- */
  const NAME_PATTERN = /^[\p{L}][\p{L} .'\-]*$/u;
  const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  // Each rule returns an error message, or '' when the value is fine
  const Validate = {
    name: function (value) {
      const text = value.trim();
      if (text === '') { return 'Please enter a full name.'; }
      if (text.length < 2) { return 'The name must have at least 2 characters.'; }
      if (text.length > 60) { return 'The name must be 60 characters or fewer.'; }
      if (!NAME_PATTERN.test(text)) { return 'Use letters, spaces, periods, apostrophes or hyphens only.'; }
      return '';
    },
    email: function (value) {
      const text = value.trim();
      if (text === '') { return 'Please enter your email address.'; }
      if (text.length > 100) { return 'The email must be 100 characters or fewer.'; }
      if (!EMAIL_PATTERN.test(text)) { return 'Enter a valid email such as name@example.com.'; }
      return '';
    },
    loginPassword: function (value) {
      return value === '' ? 'Please enter your password.' : '';
    },
    newPassword: function (value) {
      if (value === '') { return 'Please choose a password.'; }
      if (value.length < 8) { return 'Use at least 8 characters.'; }
      if (value.length > window.PORTAL.MAX_PASSWORD_LENGTH) { return 'Use ' + window.PORTAL.MAX_PASSWORD_LENGTH + ' characters or fewer.'; }
      if (!/[A-Za-z]/.test(value) || !/\d/.test(value)) { return 'Use both letters and numbers.'; }
      return '';
    },
    birthdate: function (value) {
      if (value === '') { return 'Please enter a birthdate.'; }
      const parts = value.split('-').map(Number);
      const date = new Date(parts[0], parts[1] - 1, parts[2]);
      if (parts.length !== 3 || isNaN(date.getTime()) || date.getMonth() !== parts[1] - 1) { return 'Enter a real date.'; }
      if (date > new Date()) { return 'The birthdate cannot be in the future.'; }
      if (parts[0] < 1900) { return 'Please check the year.'; }
      return '';
    },
    idNumber: function (value) {
      const text = value.trim();
      if (text === '') { return ''; }                     // optional
      if (!/^[A-Za-z0-9\- ]{4,20}$/.test(text)) { return 'Use 4 to 20 letters, numbers, spaces or dashes.'; }
      return '';
    },
    requests: function (value) {
      return value.length > 300 ? 'Special requests must be 300 characters or fewer.' : '';
    }
  };

  // Show a message under a field (the <p class="field-error"> is created if the HTML has none)
  function showError(field, message) {
    const holder = field.closest('.form-field') || field.parentElement;
    let box = holder.querySelector('.field-error');
    if (!box) {
      box = el('p', { class: 'field-error', id: (field.id || 'field') + '-error', 'aria-live': 'polite' });
      holder.appendChild(box);
    }
    box.textContent = message;
    field.setAttribute('aria-invalid', 'true');
    field.setAttribute('aria-describedby', box.id);
  }

  function clearError(field) {
    const holder = field.closest('.form-field') || field.parentElement;
    const box = holder.querySelector('.field-error');
    if (box) { box.textContent = ''; }
    field.removeAttribute('aria-invalid');
  }

  // Run `rule` on `field`; shows or clears the message; returns true when valid
  function check(field, rule) {
    const message = rule(field.value);
    if (message) { showError(field, message); return false; }
    clearError(field);
    return true;
  }

  // Check a list of [field, rule] pairs, focus the first bad one, return true if all pass
  function checkAll(pairs) {
    let firstBad = null;
    pairs.forEach(function (pair) {
      if (!check(pair[0], pair[1]) && !firstBad) { firstBad = pair[0]; }
    });
    if (firstBad) { firstBad.focus(); }
    return !firstBad;
  }

  // Check on blur, then keep the message fresh while typing
  function liveCheck(field, rule) {
    field.addEventListener('blur', function () { check(field, rule); });
    field.addEventListener('input', function () {
      if (field.getAttribute('aria-invalid') === 'true') { check(field, rule); }
    });
  }

  // Show messages the server sent back: error.fields = { email: '...' }
  function showServerErrors(form, error) {
    Object.keys(error.fields || {}).forEach(function (name) {
      if (form.elements[name]) { showError(form.elements[name], error.fields[name]); }
    });
  }

  /* ---------- 5. SIGN-IN GUARD ---------- */
  // Friendly redirect only. The real protection is the server refusing the data.
  async function requireLogin() {
    try {
      const result = await window.Api.me();
      if (result.user.role !== 'customer') { throw new Error('not a customer'); }
      return result.user;
    } catch (error) {
      const back = encodeURIComponent(location.pathname.split('/').pop() + location.search);
      location.replace('login.html?next=' + back);
      return new Promise(function () { /* stop the page script while the browser redirects */ });
    }
  }

  /* ---------- 6. HEADER ---------- */
  function wireHeader(user) {
    // The hamburger (checkbox) and the profile menu are handled by styles.css and account-menu.js
    const greeting = document.querySelector('[data-user-name]');
    if (greeting && user) { greeting.textContent = user.name.split(' ')[0]; }
  }

  window.UI = {
    el: el, peso: peso, formatDate: formatDate, formatDateTime: formatDateTime,
    formatCountdown: formatCountdown, travelers: travelers, showState: showState,
    Validate: Validate, check: check, checkAll: checkAll, liveCheck: liveCheck,
    showError: showError, clearError: clearError, showServerErrors: showServerErrors,
    requireLogin: requireLogin, wireHeader: wireHeader
  };
})();

/* =========================================================
   7. PROFILE ICON MENU
   ========================================================= */
(function () {
  'use strict';
  const menu = document.querySelector('.account-menu');
  if (!menu) return;
  const button = menu.querySelector('.account-btn');
  const dropdown = menu.querySelector('.account-dropdown');
  const loginLink = menu.querySelector('[data-account-login]');
  const profileLink = menu.querySelector('[data-account-profile]');
  const logoutButton = menu.querySelector('[data-account-logout]');
  const hello = menu.querySelector('[data-account-hello]');
  const helloName = menu.querySelector('[data-account-name]');

  // Puts the fixed dropdown right under the icon
  function place() {
    const r = button.getBoundingClientRect();
    dropdown.style.top = Math.round(r.bottom + 10) + 'px';
    dropdown.style.right = Math.max(12, Math.round(window.innerWidth - r.right)) + 'px';
  }
  function open() { dropdown.hidden = false; place(); button.setAttribute('aria-expanded', 'true'); }
  function close(focusBack) {
    dropdown.hidden = true; button.setAttribute('aria-expanded', 'false');
    if (focusBack) button.focus();
  }

  button.addEventListener('click', function (e) {
    e.stopPropagation();
    dropdown.hidden ? open() : close(false);
  });
  document.addEventListener('click', function (e) { if (!dropdown.hidden && !menu.contains(e.target)) close(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !dropdown.hidden) close(true); });
  dropdown.addEventListener('click', function (e) { if (e.target.closest('a, button')) close(false); });
  window.addEventListener('resize', function () { if (!dropdown.hidden) place(); });
  window.addEventListener('scroll', function () { if (!dropdown.hidden) place(); }, { passive: true });

  if (window.Api && typeof window.Api.me === 'function') {
    window.Api.me().then(function (res) {
      if (!res || !res.user) return;
      loginLink.hidden = true;
      profileLink.hidden = false;
      logoutButton.hidden = false;
      helloName.textContent = res.user.name.split(' ')[0];
      hello.hidden = false;
    }).catch(function () {});
  }

  logoutButton.addEventListener('click', async function () {
    try { await window.Api.logout(); } catch (e) {}
    location.href = 'login.html';
  });
})();