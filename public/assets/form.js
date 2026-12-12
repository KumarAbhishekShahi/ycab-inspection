// Inspection form: block double taps (would create two drafts) and jump to the first error.
(function () {
  var form = document.querySelector('form[novalidate]');
  if (!form) return;

  var sending = false;
  form.addEventListener('submit', function (event) {
    // PHP drops fields beyond max_input_vars, so stop here while the typed values are still on screen.
    var max = Number(form.getAttribute('data-max-fields'));
    var count = 1; // the pressed button
    new FormData(form).forEach(function () { count++; });
    if (max && count > max) {
      event.preventDefault();
      alert('Too many material lines to save at once. Use "Same for all units" or tick fewer items.');
      return;
    }
    if (sending) event.preventDefault();
    sending = true;
  });
  window.addEventListener('pageshow', function () { sending = false; });

  // A disabled fieldset is not submitted, which keeps the request small.
  function show(box, visible) {
    if (!box) return;
    box.hidden = !visible;
    box.disabled = !visible;
  }
  function refresh() {
    form.querySelectorAll('[data-show-when]').forEach(function (box) {
      show(box, form.elements[box.getAttribute('data-show-when')].value === '1');
    });
    form.querySelectorAll('[data-material]').forEach(function (row) {
      show(row.querySelector('fieldset'), row.querySelector('input[type="checkbox"]').checked);
    });
    var same = document.getElementById('same_for_all_units');
    if (same) {
      show(form.querySelector('[data-units="all"]'), same.checked);
      show(form.querySelector('[data-units="each"]'), !same.checked);
    }
  }
  form.addEventListener('change', refresh);
  refresh();

  var bad = form.querySelector('[aria-invalid="true"]');
  if (bad) {
    bad.scrollIntoView({ block: 'center' });
    bad.focus({ preventScroll: true });
  }
})();
