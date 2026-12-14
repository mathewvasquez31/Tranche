/* =========================================================
   CELESTIA TRAVELS AND TOURS — js/catalog.js
   Customer package catalog (portal flow)

     Page: catalog.html (#filters, #catalog-results)

     1. Filters          -> nation, budget, month, open slots only
     2. Availability     -> slots left: open, "Only 3 left" or Full
     3. Package cards    -> package details and departures with Book links
     4. Loading results  -> loading, empty and error states
     5. Address bar      -> filters are saved in the URL
     6. Start            -> sign-in guard, then the first load
   ========================================================= */

(function () {
  'use strict';

  const results = document.getElementById('catalog-results');
  const count = document.getElementById('result-count');
  const form = document.getElementById('filters');
  let requestNumber = 0;          // lets us ignore an old answer that arrives late

  /* ---------- 1. FILTERS ---------- */
  function readFilters() {
    const filters = {};
    if (form.nation.value) { filters.nation = form.nation.value; }
    if (form.max_price.value) { filters.max_price = form.max_price.value; }
    if (form.month.value) { filters.month = form.month.value; }
    if (form.available.checked) { filters.available = '1'; }
    return filters;
  }

  /* ---------- 2. AVAILABILITY ---------- */

  function slotLabel(left) {
    if (left === 0) { return { text: 'Full', css: 'is-full' }; }
    if (left <= 3) { return { text: 'Only ' + left + ' left', css: 'is-low' }; }
    return { text: left + ' slots left', css: 'is-open' };
  }

  /* ---------- 3. PACKAGE CARDS ---------- */
  function card(pkg) {
    const departures = UI.el('ul', { class: 'pt-departures' });
    if (pkg.departures.length === 0) {
      departures.appendChild(UI.el('li', { class: 'pt-muted' }, 'No departures match your filters.'));
    }
    pkg.departures.forEach(function (departure) {
      const label = slotLabel(departure.left);
      const item = UI.el('li', { class: 'pt-departure' },
        UI.el('span', { class: 'pt-date' }, UI.formatDate(departure.start_date)),
        UI.el('span', { class: 'pt-slots ' + label.css }, label.text));
      if (departure.left > 0) {
        item.appendChild(UI.el('a', { class: 'btn btn-dark btn-sm', href: 'book.html?departure=' + departure.id,
          'aria-label': 'Book ' + pkg.nation + ' departing ' + UI.formatDate(departure.start_date) }, 'Book'));
      } else {
        item.appendChild(UI.el('span', { class: 'btn btn-sm pt-disabled', 'aria-hidden': 'true' }, 'Closed'));
      }
      departures.appendChild(item);
    });

    return UI.el('article', { class: 'pt-card' },
      UI.el('img', { class: 'pt-card-photo', src: pkg.photo, alt: pkg.nation + ' tour package', loading: 'lazy' }),
      UI.el('div', { class: 'pt-card-body' },
        UI.el('p', { class: 'selected-label' }, pkg.code),
        UI.el('h2', { class: 'pt-card-title' }, pkg.nation),
        UI.el('div', { class: 'pt-card-meta' },
          UI.el('span', { class: 'package-badge' }, pkg.days + 'D / ' + pkg.nights + 'N'),
          UI.el('span', { class: 'pt-price' }, UI.peso(pkg.price), UI.el('small', {}, ' / head'))),
        UI.el('h3', { class: 'pt-subhead' }, 'Departures'),
        departures));
  }
  /* ---------- 4. LOADING RESULTS ---------- */
  async function load() {
    const mine = requestNumber + 1;
    requestNumber = mine;
    results.setAttribute('aria-busy', 'true');
    count.textContent = '';
    UI.showState(results, 'loading', 'Loading packages...');

    try {
      const data = await Api.packages(readFilters());
      if (mine !== requestNumber) { return; }            // a newer search already started
      results.textContent = '';
      if (data.packages.length === 0) {
        UI.showState(results, 'empty', 'No packages match these filters. Try a different nation, month or budget.');
      } else {
        data.packages.forEach(function (pkg) { results.appendChild(card(pkg)); });
      }
      count.textContent = data.packages.length + ' package' + (data.packages.length === 1 ? '' : 's') + ' found';
    } catch (error) {
      if (mine !== requestNumber) { return; }
      UI.showState(results, 'error', error.message, load);
    }
    results.setAttribute('aria-busy', 'false');
  }
  /* ---------- 5. ADDRESS BAR ---------- */
  function saveToAddress() {
    const params = new URLSearchParams(readFilters());
    history.replaceState(null, '', params.toString() ? '?' + params : location.pathname);
  }

  function restoreFromAddress() {
    const params = new URLSearchParams(location.search);
    form.nation.value = params.get('nation') || '';
    form.max_price.value = params.get('max_price') || '';
    form.month.value = /^\d{4}-\d{2}$/.test(params.get('month') || '') ? params.get('month') : '';
    form.available.checked = params.get('available') === '1';
  }

  let timer = null;
  form.addEventListener('change', function () {
    saveToAddress();
    clearTimeout(timer);
    timer = setTimeout(load, 150);
  });
  form.addEventListener('submit', function (event) { event.preventDefault(); });
  document.getElementById('f-reset').addEventListener('click', function () {
    form.reset();
    saveToAddress();
    load();
  });

  /* ---------- 6. START ---------- */
  UI.requireLogin().then(function (user) {
    UI.wireHeader(user);
    restoreFromAddress();
    load();
  });
})();