// F08: one section per screen, rooms, autosave, and photos resized on the phone and uploaded one at a time.
(function () {
  var STORE = 'ycab-selfsurvey:';
  var form = document.getElementById('precheck');
  if (!form) {
    // Thank-you page: the answers have been sent, so forget the copy kept in this browser.
    try {
      Object.keys(localStorage).forEach(function (key) {
        if (key.indexOf(STORE) === 0) localStorage.removeItem(key);
      });
    } catch (error) { /* storage blocked */ }
    return;
  }
  var maxMb = Number(form.getAttribute('data-max-mb'));
  var token = form.elements.t.value;
  var storeKey = STORE + location.pathname;
  var queue = Promise.resolve();
  var busy = 0;

  function all(selector, root) { return Array.prototype.slice.call((root || form).querySelectorAll(selector)); }

  // ----- Autosave -----
  var skip = ['csrf', 'form', 't', 'ref', 'consent', 'website_url', 'send_anyway'];
  function fields() {
    return all('input, textarea, select').filter(function (el) {
      return el.name && el.type !== 'file' && skip.indexOf(el.name) === -1;
    });
  }
  function restore() {
    var saved;
    try { saved = JSON.parse(localStorage.getItem(storeKey)); } catch (error) { return; }
    if (!saved) return;
    fields().forEach(function (el) {
      var value = saved[el.name];
      if (value === undefined) return;
      if (el.type === 'radio') el.checked = value === el.value;
      else if (el.type === 'checkbox') el.checked = [].concat(value).indexOf(el.value) !== -1;
      else el.value = value;
    });
  }
  function keepLocal() {
    var data = {};
    fields().forEach(function (el) {
      if (el.type === 'checkbox') {
        data[el.name] = data[el.name] || [];
        if (el.checked) data[el.name].push(el.value);
      } else if (el.type !== 'radio' || el.checked) {
        data[el.name] = el.value;
      }
    });
    try { localStorage.setItem(storeKey, JSON.stringify(data)); } catch (error) { /* storage blocked */ }
  }
  var timer;
  function keep() {
    keepLocal();
    if (!token) return;
    clearTimeout(timer);
    timer = setTimeout(function () {
      var body = new FormData(form);
      body.append('action', 'draft');
      // A failed background save is retried by the next change.
      fetch('/api/precheck_photo.php', { method: 'POST', body: body }).catch(function () {});
    }, 1500);
  }

  // ----- Rooms and the "physical inspection" choice -----
  function roomCount() {
    var chosen = form.querySelector('input[name=rooms]:checked');
    return chosen ? Number(chosen.value) : 1;
  }
  function apply() {
    var count = roomCount();
    all('[data-room]').forEach(function (block) {
      var off = Number(block.getAttribute('data-room')) > count;
      block.hidden = off;
      if (block.tagName === 'FIELDSET') block.disabled = off;
    });
    var visit = form.elements.prefers_visit.checked;
    all('[data-full]:not([data-step])').forEach(function (el) { el.hidden = visit; });
    all('[data-visit]').forEach(function (el) { el.hidden = !visit; });
  }

  // ----- One section per screen -----
  var sections = all('section[data-step]');
  var progress = document.getElementById('progress');
  var label = document.getElementById('step-label');
  var current = sections[0];
  function steps() {
    var visit = form.elements.prefers_visit.checked;
    return sections.filter(function (s) { return !(visit && s.hasAttribute('data-full')); });
  }
  function show(section, scroll) {
    var list = steps();
    if (list.indexOf(section) === -1) section = list[list.length - 1];
    current = section;
    sections.forEach(function (s) { s.hidden = s !== section; });
    var at = list.indexOf(section);
    progress.max = list.length;
    progress.value = at + 1;
    label.textContent = 'Step ' + (at + 1) + ' of ' + list.length;
    all('[data-back]', section).forEach(function (b) { b.hidden = at === 0; });
    if (scroll) window.scrollTo(0, 0);
  }
  function move(by) {
    var list = steps();
    keep();
    show(list[Math.max(0, Math.min(list.length - 1, list.indexOf(current) + by))], true);
  }

  if (form.getAttribute('data-restore') === '1') restore();
  apply();
  progress.hidden = false;
  all('.step-nav').forEach(function (el) { el.hidden = false; });
  all('[data-next]').forEach(function (b) { b.addEventListener('click', function () { move(1); }); });
  all('[data-back]').forEach(function (b) { b.addEventListener('click', function () { move(-1); }); });
  var wrong = form.querySelector('.error:not([data-status])');
  var start = form.getAttribute('data-start');
  show((start && form.querySelector('[data-step="' + start + '"]')) || (wrong && wrong.closest('section')) || sections[0]);

  form.addEventListener('change', function (event) {
    var el = event.target;
    if (el.type === 'file') return;
    if (el.name === 'outside_near[]' && el.checked) {
      var alone = el.value === 'none' || el.value === 'unknown';
      all('input[name="outside_near[]"]').forEach(function (other) {
        if (other !== el && (alone || other.value === 'none' || other.value === 'unknown')) other.checked = false;
      });
    }
    apply();
    if (el.name === 'prefers_visit') show(current);
    keep();
  });
  form.addEventListener('input', keep);
  // Enter moves to the next screen instead of sending a half-filled form.
  form.addEventListener('keydown', function (event) {
    if (event.key !== 'Enter' || event.target.tagName !== 'INPUT') return;
    if (current !== steps()[steps().length - 1]) {
      event.preventDefault();
      move(1);
    }
  });

  var locate = document.getElementById('use-location');
  locate.addEventListener('click', function () {
    var status = document.getElementById('location-status');
    if (!navigator.geolocation) {
      status.textContent = 'Your browser cannot share a location. Please type the address.';
      return;
    }
    status.textContent = 'Finding you…';
    navigator.geolocation.getCurrentPosition(function (position) {
      form.elements.lat.value = position.coords.latitude.toFixed(6);
      form.elements.lng.value = position.coords.longitude.toFixed(6);
      status.textContent = 'Location pin attached ✓ Please also type the address.';
      keep();
    }, function () {
      status.textContent = 'Could not get your location. Please type the address.';
    }, { enableHighAccuracy: true, timeout: 15000 });
  });

  // ----- Photos -----
  // Resolves with a JPEG no longer than 1600 px on its long edge. The browser applies EXIF rotation.
  function resize(file) {
    return new Promise(function (resolve, reject) {
      var url = URL.createObjectURL(file);
      var image = new Image();
      var fail = function () {
        URL.revokeObjectURL(url);
        reject(new Error('This file is not a photo we can read.'));
      };
      image.onerror = fail;
      image.onload = function () {
        var scale = Math.min(1, 1600 / Math.max(image.naturalWidth, image.naturalHeight));
        var canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
        var context = canvas.getContext('2d');
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(image, 0, 0, canvas.width, canvas.height);
        canvas.toBlob(function (blob) {
          if (!blob) return fail();
          URL.revokeObjectURL(url);
          resolve(blob);
        }, 'image/jpeg', 0.75);
      };
      image.src = url;
    });
  }

  function send(slot, extra) {
    var body = new FormData();
    body.append('csrf', form.elements.csrf.value);
    body.append('form', form.elements.form.value);
    body.append('t', token);
    body.append('slot', slot);
    Object.keys(extra).forEach(function (key) { body.append(key, extra[key]); });
    return fetch('/api/precheck_photo.php', { method: 'POST', body: body }).then(function (response) {
      return response.json().catch(function () { return {}; }).then(function (reply) {
        if (!response.ok) throw new Error(reply.error || 'Could not send the photo. Please reload the page.');
      });
    }, function () { throw new Error('No connection. Please try again.'); });
  }

  // F18: advice on the photo just sent. Outside the upload queue, so it never holds up Send.
  function check(slot, status, stale) {
    var body = new FormData(form);
    body.append('slot', slot);
    status.textContent = 'Photo added ✓ Checking…';
    fetch('/api/ai_check.php', { method: 'POST', body: body }).then(function (response) {
      return response.ok ? response.json() : {};
    }).catch(function () { return {}; }).then(function (reply) {
      if (stale()) return;
      var text = 'Photo added ✓';
      if (reply.status === 'ok') text = 'Photo looks good ✓';
      else if (reply.status === 'retake') text = 'Please retake: ' + reply.tip;
      else if (reply.status === 'doubt') text = 'Photo added. It may not match your answer for this room, please check both.';
      else if (reply.status === 'pending' || reply.status === 'error') text = 'Photo added ✓ We will check it shortly.';
      status.className = reply.status === 'retake' || reply.status === 'doubt' ? 'error' : 'muted';
      status.textContent = text;
    });
  }

  all('[data-slot]').forEach(function (tile) {
    var slot = tile.getAttribute('data-slot');
    var input = tile.querySelector('input[type=file]');
    var status = tile.querySelector('[data-status]');
    var image = tile.querySelector('img');
    var remove = tile.querySelector('[data-remove]');
    var add = tile.querySelector('[data-add]');
    var version = 0; // a late reply about a replaced photo is ignored

    function run(message, job, done) {
      version++;
      busy++;
      status.className = 'muted';
      status.textContent = message;
      queue = queue.then(job).then(done).catch(function (error) {
        status.className = 'error';
        status.textContent = error.message;
      }).then(function () { busy--; });
    }

    input.addEventListener('change', function () {
      var file = input.files[0];
      input.value = '';
      if (!file) return;
      if (file.size > maxMb * 1024 * 1024) {
        status.className = 'error';
        status.textContent = 'This photo is larger than ' + maxMb + ' MB.';
        return;
      }
      var sent;
      run('Uploading…', function () {
        return resize(file).then(function (blob) {
          sent = blob;
          return send(slot, { photo: blob });
        });
      }, function () {
        status.textContent = 'Photo added ✓';
        image.src = URL.createObjectURL(sent);
        image.hidden = false;
        remove.hidden = false;
        add.textContent = 'Change photo';
        var mine = version;
        check(slot, status, function () { return mine !== version; });
      });
    });

    remove.addEventListener('click', function () {
      run('Removing…', function () { return send(slot, { action: 'remove' }); }, function () {
        status.textContent = '';
        image.hidden = true;
        remove.hidden = true;
        add.textContent = 'Add photo';
      });
    });
  });

  form.addEventListener('submit', function (event) {
    if (busy) {
      event.preventDefault();
      alert('Photos are still uploading. Please wait a moment, then press Send.');
      return;
    }
    clearTimeout(timer);
    keepLocal();
    document.getElementById('send').disabled = true;
  });
  // Coming back with the Back button must not leave Send disabled.
  window.addEventListener('pageshow', function () { document.getElementById('send').disabled = false; });
})();
