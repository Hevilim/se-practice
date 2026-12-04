// Sample data for Student Event Signup. All names are fictional.
// Loads as a classic <script> in the browser (window.SignupData) and with require() in Node.
(function (root) {
  'use strict';

  var EVENT_NAME = 'Board Game Night';
  var CAPACITY = 20;

  // 4 + 3 + 4 + 2 + 2 = 15 seats, so 5 seats are left.
  var SAMPLE_RESERVATIONS = Object.freeze([
    Object.freeze({ name: 'Aida', seats: 4 }),
    Object.freeze({ name: 'Bolat', seats: 3 }),
    Object.freeze({ name: 'Dana', seats: 4 }),
    Object.freeze({ name: 'Erlan', seats: 2 }),
    Object.freeze({ name: 'Farida', seats: 2 })
  ]);

  // A fresh, editable copy of the event, so every run starts from the same sample data.
  function createEvent() {
    return {
      name: EVENT_NAME,
      capacity: CAPACITY,
      reservations: SAMPLE_RESERVATIONS.map(function (r) {
        return { name: r.name, seats: r.seats };
      })
    };
  }

  var api = {
    EVENT_NAME: EVENT_NAME,
    CAPACITY: CAPACITY,
    SAMPLE_RESERVATIONS: SAMPLE_RESERVATIONS,
    createEvent: createEvent
  };

  if (typeof module === 'object' && module.exports) {
    module.exports = api;
  } else {
    root.SignupData = api;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
