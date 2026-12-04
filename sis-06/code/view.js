// User-facing output: the messages, one submission from raw text to a result, and the page output.
// All user text is written with textContent, never as HTML.
(function (root) {
  'use strict';

  var isNode = typeof module === 'object' && module.exports;
  var Validate = isNode ? require('./validate.js') : root.SignupValidate;
  var Logic = isNode ? require('./logic.js') : root.SignupLogic;

  var MESSAGES = {
    R1: 'Enter your name, 2 to 30 characters.',
    R2: 'Choose a whole number of seats from 1 to 4.',
    R3: 'This name already has a reservation.',
    R4: 'The event is full.'
  };

  function rejectionMessage(rule, seatsLeft) {
    if (rule === 'R5') {
      return 'Not enough seats. Seats left: ' + seatsLeft + '.';
    }
    return MESSAGES[rule];
  }

  function successMessage(reservation, seatsLeft) {
    return 'Reserved for ' + reservation.name + '. Seats: ' + reservation.seats +
      '. Seats left: ' + seatsLeft + '.';
  }

  // One submission: validate, then apply the rules, then word the answer.
  // Returns { status: 'reserved' | 'rejected', rule, message, seatsLeft }.
  function submit(event, rawName, rawSeats) {
    var checked = Validate.validateRequest(rawName, rawSeats);
    if (!checked.ok) {
      var left = Logic.seatsLeft(event);
      return { status: 'rejected', rule: checked.rule, message: rejectionMessage(checked.rule, left), seatsLeft: left };
    }

    var outcome = Logic.reserve(event, checked.request);
    if (!outcome.ok) {
      return { status: 'rejected', rule: outcome.rule, message: rejectionMessage(outcome.rule, outcome.seatsLeft), seatsLeft: outcome.seatsLeft };
    }
    return { status: 'reserved', rule: null, message: successMessage(outcome.reservation, outcome.seatsLeft), seatsLeft: outcome.seatsLeft };
  }

  // ---- Page output (browser only) ----

  function renderResult(els, result) {
    els.status.textContent = result.status;
    els.status.className = 'status ' + result.status;
    els.message.textContent = result.message;
    els.seatsLeft.textContent = String(result.seatsLeft);
  }

  function renderList(doc, listEl, reservations) {
    while (listEl.firstChild) {
      listEl.removeChild(listEl.firstChild);
    }
    reservations.forEach(function (r) {
      var item = doc.createElement('li');
      item.textContent = r.name + ' (' + r.seats + (r.seats === 1 ? ' seat)' : ' seats)');
      listEl.appendChild(item);
    });
  }

  function mount(doc, event) {
    var els = {
      form: doc.getElementById('signup-form'),
      name: doc.getElementById('name'),
      seats: doc.getElementById('seats'),
      eventName: doc.getElementById('event-name'),
      capacity: doc.getElementById('capacity'),
      status: doc.getElementById('result-status'),
      message: doc.getElementById('result-message'),
      seatsLeft: doc.getElementById('seats-left'),
      list: doc.getElementById('reservation-list')
    };

    els.eventName.textContent = event.name;
    els.capacity.textContent = String(event.capacity);
    els.seatsLeft.textContent = String(Logic.seatsLeft(event));
    renderList(doc, els.list, event.reservations);

    els.form.addEventListener('submit', function (e) {
      e.preventDefault();
      var result = submit(event, els.name.value, els.seats.value);
      renderResult(els, result);
      renderList(doc, els.list, event.reservations);
      if (result.status === 'reserved') {
        els.form.reset();
      }
    });
  }

  var api = {
    MESSAGES: MESSAGES,
    rejectionMessage: rejectionMessage,
    successMessage: successMessage,
    submit: submit,
    mount: mount
  };

  if (isNode) {
    module.exports = api;
  } else {
    root.SignupView = api;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
