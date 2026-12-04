import type { AvailabilityRequest, BookingInterval } from "./booking";
import { toMinutes } from "./availability";

// What the student typed, as the page holds it.
export type AvailabilityForm = {
  start: string; // "HH:MM"
  durationMinutes: string;
  roomBlocked: "yes" | "no";
  now: string; // "HH:MM"
};

// Turns the form into a request for checkAvailability. It decides nothing itself:
// an empty or malformed field becomes a value the rules reject as invalid_time
// (start or now = -1, duration = NaN), so every decision comes from booking.ts.
export function parseForm<B extends BookingInterval>(
  form: AvailabilityForm,
  bookings: readonly B[],
): AvailabilityRequest<B> {
  const duration = form.durationMinutes.trim();
  return {
    start: toMinutes(form.start) ?? -1,
    // Plain decimal numbers only: "", "abc", "1e2" or "0x10" are not durations.
    durationMinutes: /^-?\d+(\.\d+)?$/.test(duration) ? Number(duration) : NaN,
    roomBlocked: form.roomBlocked === "yes",
    now: toMinutes(form.now) ?? -1,
    bookings,
  };
}
