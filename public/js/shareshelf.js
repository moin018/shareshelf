/* ShareShelf front-end behaviour. Plain JavaScript, no build step. */
(function () {
  'use strict';

  /* ---- Theme toggle (remembers choice; falls back to system preference) ---- */
  var root = document.documentElement;
  function applyTheme(t) {
    root.setAttribute('data-bs-theme', t);
    var icon = document.querySelector('[data-theme-icon]');
    if (icon) icon.className = t === 'dark' ? 'bi bi-sun' : 'bi bi-moon-stars';
  }
  applyTheme(root.getAttribute('data-bs-theme') || 'light');
  var toggle = document.querySelector('[data-theme-toggle]');
  if (toggle) {
    toggle.addEventListener('click', function () {
      var next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
      applyTheme(next);
      try { localStorage.setItem('ss-theme', next); } catch (e) { /* storage unavailable */ }
    });
  }

  /* ---- Confirm before destructive actions: <form data-confirm="Are you sure?"> ---- */
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute && e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  /* ---- Prevent double submits ---- */
  document.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;
    var form = e.target;
    if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-allow-resubmit')) return;
    var btn = e.submitter || form.querySelector('button[type="submit"]');
    if (btn && btn.form === form) {
      setTimeout(function () { btn.disabled = true; }, 0);
    }
  });

  /* Re-enable buttons if the page is restored from the back/forward cache. */
  window.addEventListener('pageshow', function (e) {
    if (e.persisted) {
      document.querySelectorAll('button[type="submit"]:disabled').forEach(function (b) { b.disabled = false; });
    }
  });

  /* ---- Auto-dismiss flash messages ---- */
  document.querySelectorAll('[data-autoclose]').forEach(function (el) {
    setTimeout(function () { el.remove(); }, 6500);
  });
  document.querySelectorAll('.flash .btn-close').forEach(function (b) {
    b.addEventListener('click', function () { b.closest('.flash').remove(); });
  });

  /* ---- Image preview for file inputs ---- */
  var file = document.querySelector('[data-image-input]');
  var preview = document.querySelector('[data-image-preview]');
  if (file && preview) {
    file.addEventListener('change', function () {
      var f = file.files && file.files[0];
      if (!f) { preview.classList.remove('show'); return; }
      if (f.size > 2 * 1024 * 1024) {
        alert('That photo is larger than 2 MB. Please choose a smaller one.');
        file.value = '';
        preview.classList.remove('show');
        return;
      }
      preview.src = URL.createObjectURL(f);
      preview.classList.add('show');
    });
  }

  /* ---- Borrow form: keep return date >= pickup date and show the loan length ---- */
  var pickup = document.querySelector('[data-pickup]');
  var back = document.querySelector('[data-return]');
  var summary = document.querySelector('[data-loan-summary]');
  function parse(v) { return v ? new Date(v + 'T00:00:00') : null; }
  function fmt(d) { return d.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' }); }
  function refresh() {
    if (!pickup || !back) return;
    if (pickup.value) back.min = pickup.value;
    var a = parse(pickup.value), b = parse(back.value);
    if (summary) {
      if (a && b && b >= a) {
        var days = Math.round((b - a) / 86400000) + 1;
        summary.textContent = fmt(a) + ' to ' + fmt(b) + ' · ' + days + (days === 1 ? ' day' : ' days');
        summary.classList.remove('d-none');
      } else {
        summary.classList.add('d-none');
      }
    }
  }
  if (pickup && back) {
    pickup.addEventListener('change', function () {
      if (back.value && back.value < pickup.value) back.value = pickup.value;
      refresh();
    });
    back.addEventListener('change', refresh);
    refresh();
  }

  /* ---- Colour picker + hex text stay in sync (admin categories) ---- */
  document.querySelectorAll('[data-color-sync]').forEach(function (picker) {
    var text = document.querySelector(picker.getAttribute('data-color-sync'));
    if (!text) return;
    picker.addEventListener('input', function () { text.value = picker.value; });
  });
})();
