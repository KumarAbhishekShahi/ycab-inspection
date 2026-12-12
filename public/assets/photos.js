// F04: resize on the phone, upload one photo per request, edit captions, delete.
(function () {
  var box = document.getElementById('photos');
  if (!box) return;
  var form = box.closest('form');
  var template = document.getElementById('photo-card');
  var limit = Number(box.getAttribute('data-limit'));
  var queue = Promise.resolve();
  var busy = 0;

  function fields(values) {
    var body = new FormData();
    Object.keys(values).forEach(function (key) { body.append(key, values[key]); });
    return body;
  }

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

  function send(body, onProgress, keepOpen) {
    return new Promise(function (resolve, reject) {
      var request = new XMLHttpRequest();
      request.open('POST', '/api/photo_upload.php');
      request.setRequestHeader('X-CSRF-Token', form.elements.csrf.value);
      request.timeout = keepOpen || 120000;
      if (onProgress) {
        request.upload.onprogress = function (event) {
          if (event.lengthComputable) onProgress(event.loaded / event.total);
        };
      }
      request.onload = function () {
        var reply = {};
        try { reply = JSON.parse(request.responseText); } catch (e) { /* plain-text error page */ }
        if (request.status >= 200 && request.status < 300) return resolve(reply);
        reject(new Error(reply.error || 'Could not save. Please refresh the page and try again.'));
      };
      request.onerror = request.ontimeout = function () { reject(new Error('No connection.')); };
      request.send(body);
    });
  }

  function addCard(category, id) {
    var card = template.content.firstElementChild.cloneNode(true);
    card.setAttribute('data-photo', id);
    card.querySelector('img').src = '/photo.php?id=' + id;
    category.querySelector('.photo-grid').appendChild(card);
  }

  // One line per waiting file: name, progress bar, and Retry / Remove if it fails.
  function enqueue(category, file) {
    var item = document.createElement('div');
    var text = document.createElement('div');
    var bar = document.createElement('progress');
    text.className = 'muted';
    text.textContent = file.name + ' — waiting';
    bar.max = 1;
    bar.value = 0;
    item.append(text, bar);
    category.querySelector('[data-queue]').appendChild(item);

    function run() {
      busy++;
      queue = queue.then(function () {
        text.textContent = file.name + ' — uploading';
        return resize(file).then(function (blob) {
          var body = fields({ inspection_id: box.getAttribute('data-inspection'), category: category.getAttribute('data-category') });
          body.append('photo', blob, 'photo.jpg');
          return send(body, function (done) { bar.value = done; });
        }).then(function (reply) {
          addCard(category, reply.id);
          item.remove();
        }).catch(function (error) {
          text.textContent = file.name + ' — ' + error.message;
          text.className = 'error';
          bar.hidden = true;
          var actions = document.createElement('div');
          actions.className = 'actions';
          [['Retry', function () { text.className = 'muted'; bar.hidden = false; bar.value = 0; actions.remove(); run(); }],
           ['Remove', function () { item.remove(); }]].forEach(function (choice) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'secondary';
            button.textContent = choice[0];
            button.addEventListener('click', choice[1]);
            actions.appendChild(button);
          });
          item.appendChild(actions);
        }).then(function () { busy--; });
      });
    }
    run();
  }

  box.addEventListener('change', function (event) {
    var target = event.target;
    if (target.type === 'file') {
      var category = target.closest('[data-category]');
      var room = limit - category.querySelectorAll('.photo').length - category.querySelectorAll('[data-queue] progress').length;
      var files = Array.from(target.files);
      if (files.length > room) alert('Only ' + limit + ' photos are allowed in each category.');
      files.slice(0, Math.max(0, room)).forEach(function (file) { enqueue(category, file); });
      target.value = ''; // lets the same file be picked again
      return;
    }
    var card = target.closest('.photo');
    if (!card) return;
    var status = card.querySelector('[data-status]');
    var unit = card.querySelector('[data-unit]');
    status.textContent = '';
    send(fields({
      action: 'update',
      id: card.getAttribute('data-photo'),
      caption: card.querySelector('[data-caption]').value,
      unit_no: unit ? unit.value : 0
    })).catch(function (error) { status.textContent = 'Not saved: ' + error.message; });
  });

  box.addEventListener('click', function (event) {
    var button = event.target.closest('[data-delete]');
    if (!button || !confirm('Delete this photo?')) return;
    var card = button.closest('.photo');
    button.disabled = true;
    send(fields({ action: 'delete', id: card.getAttribute('data-photo') }))
      .then(function () { card.remove(); })
      .catch(function (error) {
        card.querySelector('[data-status]').textContent = error.message;
        button.disabled = false;
      });
  });

  // Enter in a caption must not submit the inspection form.
  box.addEventListener('keydown', function (event) {
    if (event.key === 'Enter' && event.target.matches('[data-caption]')) {
      event.preventDefault();
      event.target.blur();
    }
  });

  document.getElementById('photos-done').addEventListener('click', function () {
    var next = box.closest('details').nextElementSibling;
    next.open = true;
    next.scrollIntoView({ block: 'start' });
  });

  // Saving the form reloads the page, which would drop uploads still in the queue.
  document.addEventListener('submit', function (event) {
    if (!busy) return;
    event.preventDefault();
    event.stopPropagation();
    alert('Photos are still uploading. Please wait a moment, then save.');
  }, true);
  window.addEventListener('beforeunload', function (event) {
    if (busy) {
      event.preventDefault();
      event.returnValue = '';
    }
  });
})();
