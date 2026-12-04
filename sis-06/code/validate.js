// Input validation: turns the raw form text into a clean request, or an R1 / R2 error.
// No messages here: view.js turns the rule code into the text the user sees.
(function (root) {
  'use strict';

  var NAME_MIN = 2;
  var NAME_MAX = 30;
  var SEATS_MIN = 1;
  var SEATS_MAX = 4;

  function toText(raw) {
    return raw === null || raw === undefined ? '' : String(raw);
  }

  // Returns { ok: true, request: { name, seats } } or { ok: false, rule: 'R1' | 'R2' }.
  // R1 is checked before R2, as the contract orders them.
  function validateRequest(rawName, rawSeats) {
    // One Unicode form, and no invisible format characters (zero-width space, BOM), so a name
    // cannot look like an existing one and pass R1 or R3.
    var name = toText(rawName).normalize('NFC').replace(/\p{Cf}/gu, '').trim();
    // Count characters, not UTF-16 code units, so a name like "Ånna" or one with an emoji is measured fairly.
    var nameLength = Array.from(name).length;
    if (nameLength < NAME_MIN || nameLength > NAME_MAX) {
      return { ok: false, rule: 'R1' };
    }

    // Only plain digits count as a whole number: "2.5", "2e0", "-1", "" and "two" are all rejected.
    var seatsText = toText(rawSeats).trim();
    if (!/^[0-9]+$/.test(seatsText)) {
      return { ok: false, rule: 'R2' };
    }
    var seats = Number(seatsText);
    if (seats < SEATS_MIN || seats > SEATS_MAX) {
      return { ok: false, rule: 'R2' };
    }

    return { ok: true, request: { name: name, seats: seats } };
  }

  var api = { validateRequest: validateRequest };

  if (typeof module === 'object' && module.exports) {
    module.exports = api;
  } else {
    root.SignupValidate = api;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
