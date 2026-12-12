// F19: small enhancements. Every page works without them.
(function () {
  function all(selector, root) { return Array.prototype.slice.call((root || document).querySelectorAll(selector)); }

  // Instant filter of the records on this page.
  var search = document.querySelector('[data-filter]');
  if (search) {
    search.addEventListener('input', function () {
      var wanted = search.value.trim().toLowerCase();
      all('[data-row]').forEach(function (row) {
        row.hidden = wanted !== '' && row.textContent.toLowerCase().indexOf(wanted) === -1;
      });
    });
  }

  // Segmented buttons: tapping the chosen one again clears it, like the empty option of a list.
  all('[data-clearable] input').forEach(function (radio) {
    radio.dataset.was = radio.checked ? '1' : '';
    radio.addEventListener('click', function () {
      var clear = radio.dataset.was === '1';
      all('input', radio.closest('[data-clearable]')).forEach(function (other) { other.dataset.was = ''; });
      if (clear) {
        radio.checked = false;
        radio.dispatchEvent(new Event('change', { bubbles: true }));
      } else {
        radio.dataset.was = '1';
      }
    });
  });

  // Stepper: open the section and go to it.
  all('.stepper a').forEach(function (link) {
    link.addEventListener('click', function (event) {
      var section = document.getElementById(link.getAttribute('href').slice(1));
      if (!section) return;
      event.preventDefault();
      section.open = true;
      section.scrollIntoView({ block: 'start' });
    });
  });

  // Material quantities: - and + around the number.
  all('input[name$="[qty]"]').forEach(function (input) {
    var box = document.createElement('div');
    box.className = 'qty';
    input.parentNode.insertBefore(box, input);
    function button(label, name, by) {
      var el = document.createElement('button');
      el.type = 'button';
      el.className = 'secondary';
      el.textContent = label;
      el.setAttribute('aria-label', name);
      el.addEventListener('click', function () {
        var value = Math.max(1, (parseFloat(input.value) || 0) + by);
        input.value = String(Math.round(value * 100) / 100);
        input.dispatchEvent(new Event('input', { bubbles: true }));
      });
      return el;
    }
    box.append(button('−', 'Less', -1), input, button('+', 'More', 1));
  });

  // Units as tabs. Hidden panels are still submitted.
  all('[data-units="each"]').forEach(function (group) {
    var panels = all('[data-unit-panel]', group);
    var tabs = document.createElement('div');
    tabs.className = 'tabs';
    tabs.setAttribute('role', 'tablist');
    function show(index) {
      panels.forEach(function (panel, i) {
        panel.hidden = i !== index;
        tabs.children[i].setAttribute('aria-selected', String(i === index));
      });
    }
    panels.forEach(function (panel, i) {
      var tab = document.createElement('button');
      tab.type = 'button';
      tab.setAttribute('role', 'tab');
      tab.textContent = 'Unit ' + panel.getAttribute('data-unit-panel');
      tab.addEventListener('click', function () { show(i); });
      tabs.appendChild(tab);
    });
    group.insertBefore(tabs, group.firstChild);
    var wrong = panels.findIndex(function (panel) { return panel.querySelector('[aria-invalid="true"]'); });
    show(Math.max(0, wrong));
  });
})();
