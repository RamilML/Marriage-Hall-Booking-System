(function () {
  'use strict';

  var root = document.getElementById('booking-calendar');
  if (!root) {
    return;
  }

  var apiUrl = root.getAttribute('data-api');
  var venueId = root.getAttribute('data-venue');
  var months = root.getAttribute('data-months').split(',');
  var weekdays = root.getAttribute('data-weekdays').split(',');
  var errorText = root.getAttribute('data-error');

  var grid = document.getElementById('cal-grid');
  var title = document.getElementById('cal-title');
  var prevBtn = document.getElementById('cal-prev');
  var nextBtn = document.getElementById('cal-next');
  var errorBox = document.getElementById('cal-error');
  var dateInput = document.getElementById('event_date');
  var guestsInput = document.getElementById('guests_count');
  var totalBox = document.getElementById('booking-total');

  var today = new Date();
  var minIndex = today.getFullYear() * 12 + today.getMonth();
  var year = today.getFullYear();
  var month = today.getMonth() + 1;
  var selected = dateInput ? dateInput.value : '';
  var requestId = 0;

  var match = /^(\d{4})-(\d{2})-\d{2}$/.exec(selected);
  if (match) {
    var savedYear = parseInt(match[1], 10);
    var savedMonth = parseInt(match[2], 10);
    if (savedYear * 12 + savedMonth - 1 >= minIndex) {
      year = savedYear;
      month = savedMonth;
    }
  }

  function pad(n) {
    return n < 10 ? '0' + n : String(n);
  }

  function render(days) {
    grid.innerHTML = '';

    weekdays.forEach(function (name) {
      var head = document.createElement('div');
      head.className = 'cal-weekday';
      head.textContent = name;
      grid.appendChild(head);
    });

    var offset = (new Date(year, month - 1, 1).getDay() + 6) % 7;
    for (var i = 0; i < offset; i++) {
      var gap = document.createElement('div');
      gap.className = 'cal-gap';
      grid.appendChild(gap);
    }

    var total = new Date(year, month, 0).getDate();
    for (var d = 1; d <= total; d++) {
      var key = year + '-' + pad(month) + '-' + pad(d);
      var status = days[key] || 'past';
      var cell = document.createElement('button');
      cell.type = 'button';
      cell.className = 'cal-day cal-' + status;
      cell.textContent = String(d);
      cell.setAttribute('data-date', key);
      if (status !== 'free') {
        cell.disabled = true;
      }
      if (key === selected && status === 'free') {
        cell.classList.add('cal-selected');
      }
      grid.appendChild(cell);
    }
  }

  function load() {
    var current = ++requestId;
    title.textContent = months[month - 1] + ' ' + year;
    prevBtn.disabled = year * 12 + month - 1 <= minIndex;
    errorBox.classList.add('hidden');

    var url = apiUrl + '?venue_id=' + encodeURIComponent(venueId) + '&year=' + year + '&month=' + month;

    fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (response) {
        return response.json();
      })
      .then(function (data) {
        if (current !== requestId) {
          return;
        }
        if (!data.ok) {
          throw new Error(data.error || errorText);
        }
        render(data.days);
      })
      .catch(function () {
        if (current !== requestId) {
          return;
        }
        grid.innerHTML = '';
        errorBox.textContent = errorText;
        errorBox.classList.remove('hidden');
      });
  }

  function updateTotal() {
    if (!guestsInput || !totalBox) {
      return;
    }
    var price = parseFloat(totalBox.getAttribute('data-price')) || 0;
    var guests = parseInt(guestsInput.value, 10);
    if (isNaN(guests) || guests < 1) {
      totalBox.textContent = '—';
      return;
    }
    totalBox.textContent = Math.round(guests * price).toLocaleString('ru-RU') + ' ' + totalBox.getAttribute('data-currency');
  }

  grid.addEventListener('click', function (event) {
    var cell = event.target.closest('.cal-day');
    if (!cell || cell.disabled || !dateInput) {
      return;
    }
    var previous = grid.querySelector('.cal-selected');
    if (previous) {
      previous.classList.remove('cal-selected');
    }
    cell.classList.add('cal-selected');
    selected = cell.getAttribute('data-date');
    dateInput.value = selected;
  });

  prevBtn.addEventListener('click', function () {
    month -= 1;
    if (month < 1) {
      month = 12;
      year -= 1;
    }
    load();
  });

  nextBtn.addEventListener('click', function () {
    month += 1;
    if (month > 12) {
      month = 1;
      year += 1;
    }
    load();
  });

  if (guestsInput) {
    guestsInput.addEventListener('input', updateTotal);
  }

  updateTotal();
  load();
})();