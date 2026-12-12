// F08: resize photos on the phone and upload them one at a time, progress dots, single send.
(function () {
  var form = document.getElementById('precheck');
  if (!form) return;
  var maxMb = Number(form.getAttribute('data-max-mb'));
  var queue = Promise.resolve();
  var busy = 0;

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
    body.append('slot', slot);
    Object.keys(extra).forEach(function (key) { body.append(key, extra[key]); });
    return fetch('/api/precheck_photo.php', { method: 'POST', body: body }).then(function (response) {
      return response.json().catch(function () { return {}; }).then(function (reply) {
        if (!response.ok) throw new Error(reply.error || 'Could not send the photo. Please reload the page.');
      });
    }, function () { throw new Error('No connection. Please try again.'); });
  }

  form.querySelectorAll('[data-slot]').forEach(function (tile) {
    var slot = tile.getAttribute('data-slot');
    var input = tile.querySelector('input[type=file]');
    var status = tile.querySelector('[data-status]');
    var image = tile.querySelector('img');
    var remove = tile.querySelector('[data-remove]');
    var add = tile.querySelector('[data-add]');

    function run(message, job, done) {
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
    document.getElementById('send').disabled = true;
  });
  // Coming back with the Back button must not leave Send disabled.
  window.addEventListener('pageshow', function () { document.getElementById('send').disabled = false; });

  var dots = document.querySelectorAll('.dots a');
  if ('IntersectionObserver' in window) {
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        dots.forEach(function (dot) { dot.classList.toggle('on', dot.hash === '#' + entry.target.id); });
      });
    }, { rootMargin: '-40% 0px -55% 0px' });
    form.querySelectorAll('section').forEach(function (section) { observer.observe(section); });
  }
})();
