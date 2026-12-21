(function () {
  "use strict";

  function pad2(n) {
    return n < 10 ? "0" + n : String(n);
  }

  function formatDuration(ms) {
    var totalMinutes = Math.floor(ms / 60000);
    var days = Math.floor(totalMinutes / (60 * 24));
    var hours = Math.floor((totalMinutes % (60 * 24)) / 60);
    var mins = totalMinutes % 60;
    return days + "d " + pad2(hours) + "h " + pad2(mins) + "m";
  }

  function updateAll() {
    var now = Date.now();
    var els = document.querySelectorAll("[data-countdown-deadline]");

    els.forEach(function (el) {
      var raw = el.getAttribute("data-countdown-deadline");
      var mode = el.getAttribute("data-countdown-mode") || "deadline";
      if (!raw) return;

      var iso;
      try {
        iso = JSON.parse(raw);
      } catch (e) {
        iso = raw;
      }
      if (!iso) return;

      var targetMs = Date.parse(iso);
      if (isNaN(targetMs)) return;

      var diff = targetMs - now;
      el.classList.remove("is-urgent", "is-passed");

      if (mode === "deadline") {
        if (diff <= 0) {
          el.textContent = "Deadline passed";
          el.classList.add("is-passed");
          return;
        }
        if (diff < 24 * 60 * 60 * 1000) {
          el.classList.add("is-urgent");
        }
        el.textContent = formatDuration(diff) + " left";
      } else if (mode === "departure") {
        if (diff <= 0) {
          el.textContent = "Departing / in progress";
          return;
        }
        el.textContent = formatDuration(diff) + " until departure";
      }
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      updateAll();
      setInterval(updateAll, 15000);
    });
  } else {
    updateAll();
    setInterval(updateAll, 15000);
  }
})();
