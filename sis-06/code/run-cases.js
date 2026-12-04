// Runs T1 to T8 from report.md §5 against the same functions the page uses.
// Usage: node run-cases.js
'use strict';

var Data = require('./data.js');
var View = require('./view.js');

var MSG_R1 = 'Enter your name, 2 to 30 characters.';
var MSG_R2 = 'Choose a whole number of seats from 1 to 4.';
var MSG_R3 = 'This name already has a reservation.';
var MSG_R4 = 'The event is full.';

// Each step is one form submission with the raw text a user would type.
// Every case starts from the sample data.
var CASES = [
  {
    id: 'T1', category: 'normal',
    steps: [{ name: 'Timur', seats: '2', status: 'reserved', message: 'Reserved for Timur. Seats: 2. Seats left: 3.', seatsLeft: 3 }],
    finalCheck: function (list) { return expectCount(list, 6) && hasName(list, 'Timur', 1); },
    finalText: '6 names in the list, Timur once'
  },
  {
    id: 'T2', category: 'boundary',
    steps: [{ name: 'Timur', seats: '4', status: 'reserved', message: 'Reserved for Timur. Seats: 4. Seats left: 1.', seatsLeft: 1 }]
  },
  {
    id: 'T3', category: 'boundary',
    steps: [{ name: 'Timur', seats: '5', status: 'rejected', message: MSG_R2, seatsLeft: 5 }]
  },
  {
    id: 'T4', category: 'invalid',
    steps: [{ name: '   ', seats: '2', status: 'rejected', message: MSG_R1, seatsLeft: 5 }]
  },
  {
    id: 'T5', category: 'invalid',
    steps: [{ name: 'Timur', seats: '2.5', status: 'rejected', message: MSG_R2, seatsLeft: 5 }]
  },
  {
    id: 'T6', category: 'repeated',
    steps: [
      { name: 'Timur', seats: '2', status: 'reserved', message: 'Reserved for Timur. Seats: 2. Seats left: 3.', seatsLeft: 3 },
      { name: 'timur ', seats: '2', status: 'rejected', message: MSG_R3, seatsLeft: 3 }
    ],
    finalCheck: function (list) { return hasName(list, 'Timur', 1); },
    finalText: 'Timur only once in the list'
  },
  {
    id: 'T7', category: 'error',
    steps: [
      { name: 'Timur', seats: '4', status: 'reserved', message: 'Reserved for Timur. Seats: 4. Seats left: 1.', seatsLeft: 1 },
      { name: 'Zarina', seats: '2', status: 'rejected', message: 'Not enough seats. Seats left: 1.', seatsLeft: 1 }
    ],
    finalCheck: function (list) { return hasName(list, 'Zarina', 0); },
    finalText: 'Zarina not in the list'
  },
  {
    id: 'T8', category: 'error',
    steps: [
      { name: 'Timur', seats: '4', status: 'reserved', message: 'Reserved for Timur. Seats: 4. Seats left: 1.', seatsLeft: 1 },
      { name: 'Zarina', seats: '1', status: 'reserved', message: 'Reserved for Zarina. Seats: 1. Seats left: 0.', seatsLeft: 0 },
      { name: 'Yerlan', seats: '1', status: 'rejected', message: MSG_R4, seatsLeft: 0 }
    ],
    finalCheck: function (list) { return hasName(list, 'Yerlan', 0); },
    finalText: 'Yerlan not in the list'
  }
];

function countName(list, name) {
  return list.filter(function (r) { return r.name === name; }).length;
}
function hasName(list, name, times) { return countName(list, name) === times; }
function expectCount(list, n) { return list.length === n; }

function snapshot(list) { return JSON.stringify(list); }
function listText(list) {
  return list.map(function (r) { return r.name + ' ' + r.seats; }).join(', ');
}

function runCase(c) {
  var event = Data.createEvent();
  var ok = true;
  var lines = [];

  c.steps.forEach(function (step, i) {
    var before = event.reservations.slice();
    var beforeSnap = snapshot(event.reservations);
    var result = View.submit(event, step.name, step.seats);

    var stepOk = result.status === step.status &&
      result.message === step.message &&
      result.seatsLeft === step.seatsLeft;

    // List effect: a rejection leaves the list exactly as it was; a reservation adds one row.
    var listOk;
    var listNote;
    if (step.status === 'rejected') {
      listOk = snapshot(event.reservations) === beforeSnap;
      listNote = listOk ? 'list unchanged' : 'LIST CHANGED';
    } else {
      listOk = event.reservations.length === before.length + 1;
      listNote = listOk ? 'list +1 row' : 'list did not grow by one';
    }
    ok = ok && stepOk && listOk;

    lines.push('  step ' + (i + 1) + ': name ' + JSON.stringify(step.name) + ', seats ' + JSON.stringify(step.seats));
    lines.push('    expected: ' + step.status + ' | "' + step.message + '" | seats left ' + step.seatsLeft);
    lines.push('    observed: ' + result.status + ' | "' + result.message + '" | seats left ' + result.seatsLeft + ' | ' + listNote);
  });

  if (c.finalCheck) {
    var finalOk = c.finalCheck(event.reservations);
    ok = ok && finalOk;
    lines.push('  check: ' + c.finalText + ' -> ' + (finalOk ? 'yes' : 'NO'));
  }
  lines.push('  list after: ' + listText(event.reservations));

  console.log(c.id + ' (' + c.category + ')');
  lines.forEach(function (l) { console.log(l); });
  console.log('  ' + (ok ? 'PASS' : 'FAIL'));
  console.log('');
  return ok;
}

var passed = CASES.filter(runCase).length;
console.log('Result: ' + passed + '/' + CASES.length + ' PASS');
process.exitCode = passed === CASES.length ? 0 : 1;
