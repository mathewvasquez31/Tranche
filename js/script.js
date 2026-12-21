/* =========================================================
   CELESTIA TRAVELS AND TOURS — js/script.js
   Client-side form validation & dynamic booking helpers
   (Convenience only — every rule is enforced on the server)
   ========================================================= */

(function () {
  "use strict";

  var RULES = {
    name: function (value) {
      value = String(value || "").trim();
      if (!value) return "Full name is required.";
      if (value.length < 2 || value.length > 100) {
        return "Full name must be between 2 and 100 characters.";
      }
      if (!/^[A-Za-z\u00C0-\u024F][A-Za-z\u00C0-\u024F .'\-]*$/.test(value)) {
        return "Full name contains invalid characters.";
      }
      return "";
    },

    email: function (value) {
      value = String(value || "").trim();
      if (!value) return "Email address is required.";
      if (value.length > 100) return "Email address must be 100 characters or less.";
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) {
        return "Enter a valid email address (e.g. name@example.com).";
      }
      return "";
    },

    phone: function (value) {
      var raw = String(value || "").trim();
      var cleaned = raw.replace(/[\s\-()]/g, "");
      if (!cleaned) return "Mobile number is required.";
      if (raw.length > 20 || !/^(\+63|0)9\d{9}$/.test(cleaned)) {
        return "Enter a valid PH mobile number (09XXXXXXXXX or +639XXXXXXXXX).";
      }
      return "";
    },

    inquiryType: function (value) {
      var allowed = ["Package Inquiry", "Booking Concern", "Payments", "General Inquiry"];
      if (!value || allowed.indexOf(value) === -1) {
        return "Please choose an inquiry type.";
      }
      return "";
    },

    message: function (value) {
      value = String(value || "").trim();
      if (value.length < 10 || value.length > 1000) {
        return "Message must be between 10 and 1000 characters.";
      }
      return "";
    },

    password: function (value) {
      value = String(value || "");
      if (value.length < 8 || value.length > 72) {
        return "Password must be between 8 and 72 characters.";
      }
      return "";
    },

    passportNumber: function (value) {
      var clean = String(value || "").trim().toUpperCase();
      if (!clean) return "Passport number is required.";
      if (!/^[A-Z0-9\-]{5,30}$/.test(clean)) {
        return "Passport number must be 5-30 letters, digits, or hyphens.";
      }
      return "";
    },

    nationality: function (value) {
      value = String(value || "").trim();
      if (value.length < 2 || value.length > 60) {
        return "Nationality must be between 2 and 60 characters.";
      }
      return "";
    },

    birthDate: function (value) {
      value = String(value || "").trim();
      if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return "Birth date is required.";
      var today = new Date().toISOString().slice(0, 10);
      if (value < "1900-01-01" || value > today) {
        return "Birth date must be between 1900-01-01 and today.";
      }
      return "";
    },

    passportExpiry: function (value, minDate) {
      value = String(value || "").trim();
      if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return "Passport expiry date is required.";
      if (minDate && value < minDate) {
        return "Passport expiry must be after the trip end date.";
      }
      return "";
    }
  };

  function getOrCreateErrorEl(field) {
    var described = field.getAttribute("aria-describedby");
    if (described) {
      var existing = document.getElementById(described);
      if (existing) return existing;
    }
    var next = field.nextElementSibling;
    if (next && next.classList.contains("field-error")) {
      return next;
    }
    var p = document.createElement("p");
    p.className = "field-error";
    p.setAttribute("aria-live", "polite");
    field.parentNode.insertBefore(p, field.nextSibling);
    return p;
  }

  function showFieldError(field, message) {
    var errEl = getOrCreateErrorEl(field);
    errEl.textContent = message;
    if (message) {
      field.setAttribute("aria-invalid", "true");
    } else {
      field.removeAttribute("aria-invalid");
    }
    return message === "";
  }

  /* ---------------------------------------------------------
     1. INQUIRY FORM (about.php #contact-form)
     Allows valid submissions to POST normally to PHP.
     --------------------------------------------------------- */
  function initInquiryForm() {
    var form = document.getElementById("contact-form");
    if (!form) return;

    var items = [
      { id: "contact-name", rule: RULES.name },
      { id: "contact-phone", rule: RULES.phone },
      { id: "contact-email", rule: RULES.email },
      { id: "contact-type", rule: RULES.inquiryType },
      { id: "contact-message", rule: RULES.message }
    ];

    function check(item) {
      var field = document.getElementById(item.id);
      if (!field) return true;
      return showFieldError(field, item.rule(field.value));
    }

    items.forEach(function (item) {
      var field = document.getElementById(item.id);
      if (!field) return;
      field.addEventListener("blur", function () { check(item); });
      field.addEventListener("change", function () { check(item); });
      field.addEventListener("input", function () {
        if (field.getAttribute("aria-invalid") === "true") check(item);
      });
    });

    form.addEventListener("submit", function (event) {
      var firstInvalid = null;
      items.forEach(function (item) {
        if (!check(item) && !firstInvalid) {
          firstInvalid = document.getElementById(item.id);
        }
      });
      if (firstInvalid) {
        event.preventDefault();
        firstInvalid.focus();
      }
    });
  }

  /* ---------------------------------------------------------
     2. AUTH FORMS (login.php, register.php)
     --------------------------------------------------------- */
  function initAuthForms() {
    var regForm = document.getElementById("register-form");
    if (regForm) {
      var nameEl = document.getElementById("full_name");
      var emailEl = document.getElementById("email");
      var mobEl = document.getElementById("mobile_number");
      var pwEl = document.getElementById("password");
      var confEl = document.getElementById("confirm_password");

      var checks = [
        { el: nameEl, fn: function () { return RULES.name(nameEl.value); } },
        { el: emailEl, fn: function () { return RULES.email(emailEl.value); } },
        { el: mobEl, fn: function () { return RULES.phone(mobEl.value); } },
        { el: pwEl, fn: function () { return RULES.password(pwEl.value); } },
        {
          el: confEl,
          fn: function () {
            if (!confEl.value) return "Please confirm your password.";
            return confEl.value === pwEl.value ? "" : "Passwords do not match.";
          }
        }
      ];

      checks.forEach(function (c) {
        if (!c.el) return;
        c.el.addEventListener("blur", function () { showFieldError(c.el, c.fn()); });
        c.el.addEventListener("input", function () {
          if (c.el.getAttribute("aria-invalid") === "true") showFieldError(c.el, c.fn());
        });
      });

      regForm.addEventListener("submit", function (event) {
        var first = null;
        checks.forEach(function (c) {
          if (c.el && !showFieldError(c.el, c.fn()) && !first) {
            first = c.el;
          }
        });
        if (first) {
          event.preventDefault();
          first.focus();
        }
      });
    }

    var loginForm = document.getElementById("login-form");
    if (loginForm) {
      var lEmail = document.getElementById("email");
      var lPass = document.getElementById("password");
      loginForm.addEventListener("submit", function (event) {
        var okEmail = lEmail ? showFieldError(lEmail, RULES.email(lEmail.value)) : true;
        var okPass = lPass ? showFieldError(lPass, lPass.value ? "" : "Password is required.") : true;
        if (!okEmail || !okPass) {
          event.preventDefault();
          (!okEmail ? lEmail : lPass).focus();
        }
      });
    }
  }

  /* ---------------------------------------------------------
     3. PASSENGER FORMS (customer/book.php & customer/booking_view.php)
     Validates dynamically generated passenger blocks as well.
     --------------------------------------------------------- */
  function validatePassengerBlock(block) {
    var firstInvalid = null;
    var fields = [
      { sel: 'input[name$="[full_name]"]', rule: function (el) { return RULES.name(el.value); } },
      { sel: 'input[name$="[birth_date]"]', rule: function (el) { return RULES.birthDate(el.value); } },
      { sel: 'input[name$="[nationality]"]', rule: function (el) { return RULES.nationality(el.value); } },
      { sel: 'input[name$="[passport_number]"]', rule: function (el) { return RULES.passportNumber(el.value); } },
      {
        sel: 'input[name$="[passport_expiry]"]',
        rule: function (el) { return RULES.passportExpiry(el.value, el.getAttribute("min") || ""); }
      }
    ];

    fields.forEach(function (cfg) {
      var el = block.querySelector(cfg.sel);
      if (!el) return;
      var ok = showFieldError(el, cfg.rule(el));
      if (!ok && !firstInvalid) firstInvalid = el;
    });

    return firstInvalid;
  }

  function initPassengerForms() {
    var bookingForm = document.getElementById("booking-form");
    var paxEditForm = document.getElementById("customer-passengers-form");
    var targetForm = bookingForm || paxEditForm;
    if (!targetForm) return;

    targetForm.addEventListener("blur", function (event) {
      var el = event.target;
      if (!el || !el.name) return;
      if (/\[full_name\]$/.test(el.name)) showFieldError(el, RULES.name(el.value));
      else if (/\[birth_date\]$/.test(el.name)) showFieldError(el, RULES.birthDate(el.value));
      else if (/\[nationality\]$/.test(el.name)) showFieldError(el, RULES.nationality(el.value));
      else if (/\[passport_number\]$/.test(el.name)) showFieldError(el, RULES.passportNumber(el.value));
      else if (/\[passport_expiry\]$/.test(el.name)) showFieldError(el, RULES.passportExpiry(el.value, el.getAttribute("min") || ""));
    }, true);

    targetForm.addEventListener("submit", function (event) {
      var firstInvalid = null;
      targetForm.querySelectorAll(".passenger-block").forEach(function (block) {
        var bad = validatePassengerBlock(block);
        if (bad && !firstInvalid) firstInvalid = bad;
      });
      if (firstInvalid) {
        event.preventDefault();
        firstInvalid.focus();
      }
    });
  }

  /* ---------------------------------------------------------
     4. PAYMENT PROOF UPLOAD CHECK (customer/booking_view.php)
     --------------------------------------------------------- */
  function initProofForm() {
    var form = document.getElementById("proof-upload-form");
    if (!form) return;

    var refEl = document.getElementById("reference_no");
    var fileEl = document.getElementById("proof_file");

    form.addEventListener("submit", function (event) {
      var first = null;
      if (refEl) {
        var refMsg = refEl.value.trim().length >= 3 ? "" : "Please enter the payment transaction reference number.";
        if (!showFieldError(refEl, refMsg) && !first) first = refEl;
      }
      if (fileEl && fileEl.files && fileEl.files.length > 0) {
        var f = fileEl.files[0];
        var extOk = /\.(jpe?g|png|pdf)$/i.test(f.name);
        var sizeOk = f.size <= 5 * 1024 * 1024;
        var fileMsg = !extOk
          ? "Only JPG, PNG, or PDF files are allowed."
          : (!sizeOk ? "Receipt file must be 5 MB or smaller." : "");
        if (!showFieldError(fileEl, fileMsg) && !first) first = fileEl;
      } else if (fileEl) {
        if (!showFieldError(fileEl, "Please choose a receipt file to upload.") && !first) first = fileEl;
      }

      if (first) {
        event.preventDefault();
        first.focus();
      }
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initInquiryForm();
    initAuthForms();
    initPassengerForms();
    initProofForm();
  });
})();
