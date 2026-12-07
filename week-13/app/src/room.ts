import type { BookingInterval } from "./booking";

// The fixed fictional data of README §3.1. Frozen, so a check cannot change it (SC5).
export type RoomBooking = BookingInterval & { id: string };

export const ROOM_NAME = "Room A-101";

export const DEFAULT_NOW = "09:00";

export const BOOKINGS: readonly RoomBooking[] = Object.freeze([
  Object.freeze({ id: "B1", start: 600, end: 660 }), // 10:00-11:00
  Object.freeze({ id: "B2", start: 840, end: 900 }), // 14:00-15:00
]);
