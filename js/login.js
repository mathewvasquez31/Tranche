/* =========================================================
   CELESTIA TRAVELS AND TOURS — js/login.js
   Customer sign in and create account (portal flow)

     Page: login.html (#panel-login, #panel-register)

     1. Tabs             -> Sign in / Create account
     2. After sign-in    -> directors to DIRECTOR_HOME, customers
                            back to the page they came from
     3. Sign in          -> checks the form, calls Api.login()
     4. Create account   -> checks the form, calls Api.register()
     5. Start            -> skips the form if already signed in
   ========================================================= */

(function () {
  'use strict';

  const DIRECTOR_HOME = 'director.html';        // change to Mathew's director page
  const DEFAULT_HOME = 'catalog.html';

  const tabs = document.querySelectorAll('.pt-tab');
  const loginForm = document.getElementById('panel-login');
  const registerForm = document.getElementById('panel-register');

  /* ---------- 1. TABS ---------- */
  function showTab(name) {
    const isLogin = name === 'login';
    loginForm.hidden = !isLogin;
    registerForm.hidden = isLogin;
    tabs.forEach(function (tab) {
      const active = tab.id === 'tab-' + name;
      tab.classList.toggle('is-active', active);
      tab.setAttribute('aria-selected', String(active));
      tab.tabIndex = active ? 0 : -1;
    });
  }
  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () { showTab(tab.id.replace('tab-', '')); });
    tab.addEventListener('keydown', function (event) {       // arrow keys move between tabs
      if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
        const other = tab.id === 'tab-login' ? 'register' : 'login';
        showTab(other);
        document.getElementById('tab-' + other).focus();
      }
    });
  });

  /* ---------- 2. AFTER SIGN-IN ---------- */
  function nextPage(user) {
    if (user.role === 'director') { return DIRECTOR_HOME; }
    const next = new URLSearchParams(location.search).get('next') || '';
    // Only allow a plain page name like "book.html?departure=3" (stops redirects to other sites)
    return /^[a-z0-9\-]+\.html(\?[A-Za-z0-9=&_\-]*)?$/.test(next) ? next : DEFAULT_HOME;
  }

  function showFormError(box, message) {
    box.textContent = message;
    box.hidden = !message;
  }

  function setBusy(form, busy) {
    const button = form.querySelector('.pt-submit');
    button.disabled = busy;
    form.setAttribute('aria-busy', String(busy));
    if (!button.dataset.label) { button.dataset.label = button.textContent; }
    button.textContent = busy ? 'Please wait...' : button.dataset.label;
  }

  /* ---------- 3. SIGN IN ---------- */
  const loginEmail = loginForm.elements.email;
  const loginPassword = loginForm.elements.password;
  UI.liveCheck(loginEmail, UI.Validate.email);

  loginForm.addEventListener('submit', async function (event) {
    event.preventDefault();
    const errorBox = document.getElementById('login-error');
    showFormError(errorBox, '');
    const ok = UI.checkAll([[loginEmail, UI.Validate.email], [loginPassword, UI.Validate.loginPassword]]);
    if (!ok) { return; }

    setBusy(loginForm, true);
    try {
      const result = await Api.login(loginEmail.value.trim(), loginPassword.value);
      location.href = nextPage(result.user);
    } catch (error) {
      showFormError(errorBox, error.message);
      loginPassword.value = '';
      loginPassword.focus();
      setBusy(loginForm, false);
    }
  });

  /* ---------- 4. CREATE ACCOUNT ---------- */
  const regName = registerForm.elements.name;
  const regEmail = registerForm.elements.email;
  const regPassword = registerForm.elements.password;
  UI.liveCheck(regName, UI.Validate.name);
  UI.liveCheck(regEmail, UI.Validate.email);
  UI.liveCheck(regPassword, UI.Validate.newPassword);

  registerForm.addEventListener('submit', async function (event) {
    event.preventDefault();
    const errorBox = document.getElementById('register-error');
    showFormError(errorBox, '');
    const ok = UI.checkAll([[regName, UI.Validate.name], [regEmail, UI.Validate.email], [regPassword, UI.Validate.newPassword]]);
    if (!ok) { return; }

    setBusy(registerForm, true);
    try {
      const result = await Api.register(regName.value.trim(), regEmail.value.trim(), regPassword.value);
      location.href = nextPage(result.user);
    } catch (error) {
      UI.showServerErrors(registerForm, error);          // e.g. "That email already has an account."
      if (!error.fields || !Object.keys(error.fields).length) { showFormError(errorBox, error.message); }
      setBusy(registerForm, false);
    }
  });

  /* ---------- 5. START ---------- */
  document.getElementById('demo-note').hidden = !PORTAL.USE_MOCK;
  // Already signed in? Skip the form.
  Api.me().then(function (result) { location.replace(nextPage(result.user)); }).catch(function () { /* stay */ });
  UI.wireHeader(null);
})();