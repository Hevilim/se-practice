// Core logic: rules R3 to R5 and adding the reservation.
// Expects a request that validate.js has already accepted. A rejection never changes the list.
(function (root) {
  'use strict';

  function seatsLeft(event) {
    var reserved = event.reservations.reduce(function (sum, r) {
      return sum + r.seats;
    }, 0);
    return event.capacity - reserved;
  }

  // Compare after trimming, ignoring upper and lower case.
  function sameName(a, b) {
    return a.trim().toLowerCase() === b.trim().toLowerCase();
  }

  // Returns { ok: true, seatsLeft, reservation } or { ok: false, rule: 'R3' | 'R4' | 'R5', seatsLeft }.
  function reserve(event, request) {
    var left = seatsLeft(event);

    var taken = event.reservations.some(function (r) {
      return sameName(r.name, request.name);
    });
    if (taken) {
      return { ok: false, rule: 'R3', seatsLeft: left };
    }
    if (left === 0) {
      return { ok: false, rule: 'R4', seatsLeft: left };
    }
    if (request.seats > left) {
      return { ok: false, rule: 'R5', seatsLeft: left };
    }

    // The only place the list changes, and only after every rule has passed.
    var reservation = { name: request.name.trim(), seats: request.seats };
    event.reservations.push(reservation);
    return { ok: true, seatsLeft: left - request.seats, reservation: reservation };
  }

  var api = { seatsLeft: seatsLeft, reserve: reserve };

  if (typeof module === 'object' && module.exports) {
    module.exports = api;
  } else {
    root.SignupLogic = api;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
