/* assets/js/script.js
 * Lightweight client-side helpers for the Real Estate Manager.
 * No external dependencies. Plain JS.
 */

// Auto-dismiss flash messages after 5 seconds.
document.addEventListener('DOMContentLoaded', function () {
  var flash = document.querySelector('.flash');
  if (flash) {
    setTimeout(function () {
      flash.style.transition = 'opacity .4s';
      flash.style.opacity = '0';
      setTimeout(function () { flash.remove(); }, 400);
    }, 5000);
  }

  // Confirm before any destructive action (links/buttons with data-confirm).
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (evt) {
      var msg = el.getAttribute('data-confirm') || 'Are you sure?';
      if (!window.confirm(msg)) {
        evt.preventDefault();
        evt.stopPropagation();
      }
    });
  });

  // Simple client-side validation hook for required fields.
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.addEventListener('submit', function (evt) {
      var ok = true;
      form.querySelectorAll('[required]').forEach(function (field) {
        if (!field.value.trim()) {
          field.style.borderColor = '#dc2626';
          ok = false;
        } else {
          field.style.borderColor = '';
        }
      });
      if (!ok) {
        evt.preventDefault();
        window.alert('Please fill in all required fields.');
      }
    });
  });
});
