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

  // F02: "Use my location" and PIN confirmation. Every failure leaves manual entry working.
  function getJson(url, options) {
    var abort = new AbortController();
    var timer = setTimeout(function () { abort.abort(); }, 8000);
    options.signal = abort.signal;
    return fetch(url, options).then(function (response) {
      if (!response.ok) throw new Error('HTTP ' + response.status);
      return response.json();
    }).finally(function () { clearTimeout(timer); });
  }

  var locate = document.getElementById('use-location');
  if (locate) {
    var status = document.getElementById('location-status');
    var failed = function () {
      status.textContent = "Couldn't fetch location — please type the address.";
      locate.disabled = false;
    };
    locate.addEventListener('click', function () {
      if (!navigator.geolocation) return failed();
      locate.disabled = true;
      status.textContent = 'Fetching location…';
      navigator.geolocation.getCurrentPosition(function (position) {
        var body = new URLSearchParams({ lat: position.coords.latitude, lng: position.coords.longitude });
        // Kept even if the address lookup fails.
        form.elements.lat.value = body.get('lat');
        form.elements.lng.value = body.get('lng');
        getJson('/api/geocode.php', { method: 'POST', body: body, headers: { 'X-CSRF-Token': form.elements.csrf.value } })
          .then(function (found) {
            form.elements.site_address.value = found.address;
            if (found.pin) form.elements.pin.value = found.pin;
            document.getElementById('pin-place').textContent = found.pin ? found.place : '';
            status.textContent = found.pin ? 'Please check the address and PIN.' : 'Please check the address and add the PIN.';
            locate.disabled = false;
          })
          .catch(failed);
      }, failed, { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 });
    });
  }

  var pinTimer;
  form.addEventListener('input', function (event) {
    if (event.target.name !== 'pin') return;
    var input = event.target;
    var place = document.getElementById('pin-place');
    var pin = input.value.replace(/\s+/g, '');
    place.textContent = '';
    clearTimeout(pinTimer);
    if (!/^[1-9]\d{5}$/.test(pin)) return;
    // The delay also keeps calls at least a second apart, as the server requires.
    pinTimer = setTimeout(function () {
      getJson('/api/pincode.php?pin=' + pin, {})
        .then(function (found) {
          if (input.value.replace(/\s+/g, '') === pin) place.textContent = found.place;
        })
        .catch(function () {}); // lookup is only a confirmation
    }, 1100);
  });

  var bad = form.querySelector('[aria-invalid="true"]');
  if (bad) {
    bad.scrollIntoView({ block: 'center' });
    bad.focus({ preventScroll: true });
  }
})();
