import { describe, test, expect } from 'vitest';
import { checkAvailability, REASON_CODES } from './booking';
import { messageFor } from './availability';
import { BOOKINGS, ROOM_NAME } from './room';
import { parseForm, type AvailabilityForm } from './validation';

// Week 12 contract, README §3. Fixed data of §3.1: Room A-101, B1 10:00-11:00,
// B2 14:00-15:00, now 09:00, not blocked unless a case says so.
// Every case goes through the same path as the page: form -> parseForm -> checkAvailability.
function check(start: string, durationMinutes: string, roomBlocked: 'yes' | 'no' = 'no') {
  const form: AvailabilityForm = { start, durationMinutes, roomBlocked, now: '09:00' };
  return checkAvailability(parseForm(form, BOOKINGS));
}

const B1_B2 = [
  { id: 'B1', start: 600, end: 660 },
  { id: 'B2', start: 840, end: 900 },
];

describe('Week 12 contract - the eight cases T1-T8 (README §3.5)', () => {
  test('T1 SC3: valid free interval (11:30, 60 min) is Available · available', () => {
    const d = check('11:30', '60');
    expect(d.isAvailable).toBe(true);
    expect(d.reasonCode).toBe('available');
  });

  test('T2 SC3: overlap with B1 (10:30, 60 min) is Unavailable · overlap', () => {
    const d = check('10:30', '60');
    expect(d.isAvailable).toBe(false);
    expect(d.reasonCode).toBe('overlap');
    expect(d.overlapWith).toEqual({ id: 'B1', start: 600, end: 660 });
  });

  test('T3 SC4: blocked room (11:30, 60 min, blocked = yes) is Unavailable · room_blocked', () => {
    const d = check('11:30', '60', 'yes');
    expect(d.isAvailable).toBe(false);
    expect(d.reasonCode).toBe('room_blocked');
  });

  test('T4 SC2: duration 0 (11:30, 0 min) is a validation error · invalid_time', () => {
    const d = check('11:30', '0');
    expect(d.isAvailable).toBe(false);
    expect(d.reasonCode).toBe('invalid_time');
  });

  test('T5 SC2: duration 121 (11:30, 121 min) is a validation error · too_long', () => {
    const d = check('11:30', '121');
    expect(d.isAvailable).toBe(false);
    expect(d.reasonCode).toBe('too_long');
  });

  test('T6 SC1: past start (08:00, 30 min) is a validation error · past_time', () => {
    const d = check('08:00', '30');
    expect(d.isAvailable).toBe(false);
    expect(d.reasonCode).toBe('past_time');
  });

  test('T7 SC3: adjacent interval ending when B2 starts (13:00, 60 min) is Available · available', () => {
    const d = check('13:00', '60');
    expect(d.isAvailable).toBe(true);
    expect(d.reasonCode).toBe('available');
  });

  test('T8 SC5: after T1-T7 the bookings are still exactly B1 and B2 · unchanged', () => {
    const before = structuredClone(BOOKINGS);
    check('11:30', '60');
    check('10:30', '60');
    check('11:30', '60', 'yes');
    check('11:30', '0');
    check('11:30', '121');
    check('08:00', '30');
    check('13:00', '60');
    expect(BOOKINGS).toEqual(before);
    expect(BOOKINGS).toEqual(B1_B2);
    expect(Object.isFrozen(BOOKINGS)).toBe(true);
  });
});

describe('Week 13 regression - the 121-minute message (issue #21)', () => {
  test('C3: 121 minutes is too_long and says the limit', () => {
    const d = check('11:30', '121');
    expect(d.isAvailable).toBe(false);
    expect(d.reasonCode).toBe('too_long');
    const message = messageFor(d, ROOM_NAME);
    expect(message).toMatch(/\b120 minutes\b/);
    expect(message).toMatch(/^121 minutes is too long/);
    expect(message).toMatch(/Choose 120 minutes or less/);
  });

  test('C3: the message names the duration that was entered, not a fixed 121', () => {
    const d = check('11:30', '300');
    expect(d.reasonCode).toBe('too_long');
    expect(messageFor(d, ROOM_NAME)).toMatch(/^300 minutes is too long/);
  });

  test('C2: 120 minutes, the limit, is still available', () => {
    const d = check('11:30', '120');
    expect(d.reasonCode).toBe('available');
    expect(messageFor(d, ROOM_NAME)).toBe('Room A-101 is available 11:30-13:30.');
  });
});

describe('Week 12 contract - rule 1 invalid_time (README §3.3)', () => {
  test('a duration that is not a whole number (30.5) is invalid_time', () => {
    expect(check('11:30', '30.5').reasonCode).toBe('invalid_time');
  });

  test('a negative duration (-30) is invalid_time', () => {
    expect(check('11:30', '-30').reasonCode).toBe('invalid_time');
  });

  test('an empty or non-numeric duration is invalid_time', () => {
    expect(check('11:30', '').reasonCode).toBe('invalid_time');
    expect(check('11:30', 'abc').reasonCode).toBe('invalid_time');
    expect(check('11:30', '1e2').reasonCode).toBe('invalid_time');
  });

  test('an end after 24:00 (23:30, 31 min) is invalid_time', () => {
    expect(check('23:30', '31').reasonCode).toBe('invalid_time');
  });

  test('an end exactly at 24:00 (23:30, 30 min) is available', () => {
    expect(check('23:30', '30').reasonCode).toBe('available');
  });

  test('an empty start or an empty current time is invalid_time', () => {
    expect(check('', '60').reasonCode).toBe('invalid_time');
    const noNow = parseForm({ start: '11:30', durationMinutes: '60', roomBlocked: 'no', now: '' }, BOOKINGS);
    expect(checkAvailability(noNow).reasonCode).toBe('invalid_time');
  });
});

describe('Week 12 contract - boundaries and rule order (README §3.3)', () => {
  test('a start equal to now (09:00) is past_time; one minute later (09:01) is available', () => {
    expect(check('09:00', '30').reasonCode).toBe('past_time');
    expect(check('09:01', '30').reasonCode).toBe('available');
  });

  test('exactly 120 minutes (11:00-13:00) is available', () => {
    expect(check('11:00', '120').reasonCode).toBe('available');
  });

  test('touching the end of B1 (11:00) and the start of B1 (09:30-10:00) is available', () => {
    expect(check('11:00', '30').reasonCode).toBe('available');
    expect(check('09:30', '30').reasonCode).toBe('available');
  });

  test('a one-minute overlap with B2 (13:00, 61 min) is overlap with B2', () => {
    const d = check('13:00', '61');
    expect(d.reasonCode).toBe('overlap');
    expect(d.overlapWith?.id).toBe('B2');
  });

  test('order: invalid_time comes before past_time (08:00, 0 min)', () => {
    expect(check('08:00', '0').reasonCode).toBe('invalid_time');
  });

  test('order: past_time comes before too_long (08:00, 121 min)', () => {
    expect(check('08:00', '121').reasonCode).toBe('past_time');
  });

  test('order: too_long comes before room_blocked (11:30, 121 min, blocked)', () => {
    expect(check('11:30', '121', 'yes').reasonCode).toBe('too_long');
  });

  test('order: room_blocked comes before overlap (10:30, 60 min, blocked)', () => {
    expect(check('10:30', '60', 'yes').reasonCode).toBe('room_blocked');
  });

  test('isAvailable is true exactly when reasonCode is available, over a grid of requests', () => {
    for (const blocked of ['no', 'yes'] as const) {
      for (let h = 7; h <= 23; h++) {
        for (const duration of ['-15', '0', '15', '45', '60', '120', '121', '200']) {
          const d = check(`${String(h).padStart(2, '0')}:15`, duration, blocked);
          expect(REASON_CODES).toContain(d.reasonCode);
          expect(d.isAvailable).toBe(d.reasonCode === 'available');
        }
      }
    }
  });
});

describe('Week 12 contract - messages the student sees (SC6)', () => {
  test('every reason code has a non-empty message that names the facts', () => {
    expect(messageFor(check('11:30', '60'), ROOM_NAME)).toBe('Room A-101 is available 11:30-12:30.');
    expect(messageFor(check('10:30', '60'), ROOM_NAME)).toBe('Overlaps the existing booking 10:00-11:00.');
    expect(messageFor(check('11:30', '60', 'yes'), ROOM_NAME)).toBe('Room A-101 is blocked and cannot be booked.');
    expect(messageFor(check('11:30', '121'), ROOM_NAME)).toBe(
      '121 minutes is too long: a booking can last at most 120 minutes. Choose 120 minutes or less.',
    );
    expect(messageFor(check('08:00', '30'), ROOM_NAME)).toBe('Choose a start time later than the current time.');
    expect(messageFor(check('11:30', '0'), ROOM_NAME)).toMatch(/from 1 to 120 minutes/);
  });
});
