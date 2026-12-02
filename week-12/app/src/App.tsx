import { useMemo, useState } from "react";
import {
  Building2,
  CalendarClock,
  CheckCircle2,
  Clock,
  MapPin,
  Sparkles,
  XCircle,
} from "lucide-react";
import { messageFor, toHHMM } from "./availability";
import { checkAvailability, type AvailabilityDecision } from "./booking";
import {
  explainAvailability,
  mockAdapter,
  type ExplainAdapter,
  type ExplainResult,
} from "./explain";
import { BOOKINGS, DEFAULT_NOW, ROOM_NAME } from "./room";
import { parseForm, type AvailabilityForm } from "./validation";

// Demo only: behaves like a provider call that fails, with no network.
const failingAdapter: ExplainAdapter = async () => {
  throw new Error("Simulated API failure");
};

const INPUT_CLASS =
  "w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500";

function App() {
  const [form, setForm] = useState<AvailabilityForm>({
    start: "11:30",
    durationMinutes: "60",
    roomBlocked: "no",
    now: DEFAULT_NOW,
  });
  const [submitted, setSubmitted] = useState(false);

  // Validation (validation.ts) -> rules (booking.ts) -> wording (availability.ts).
  // This component only displays the result.
  const decision = useMemo(() => checkAvailability(parseForm(form, BOOKINGS)), [form]);
  const message = messageFor(decision, ROOM_NAME);

  // Structured input for the optional explanation (Week 11). The decision fields come
  // from the deterministic rules.
  const explainInput = useMemo(
    () => ({
      roomLabel: ROOM_NAME,
      start: form.start,
      end: Number.isFinite(decision.end) ? toHHMM(decision.end) : "",
      isAvailable: decision.isAvailable,
      reasonCode: decision.reasonCode,
    }),
    [form.start, decision],
  );

  const update = (field: keyof AvailabilityForm) => (value: string) => {
    setForm((f) => ({ ...f, [field]: value }));
    setSubmitted(false);
  };

  const check = () => setSubmitted(true);

  const reset = () => {
    setSubmitted(false);
  };

  return (
    <div className="min-h-screen bg-slate-50 text-slate-800">
      {/* Header */}
      <header className="bg-white border-b border-slate-200">
        <div className="max-w-5xl mx-auto px-4 sm:px-6 py-6 flex items-center gap-3">
          <div className="h-10 w-10 rounded-xl bg-sky-600 text-white flex items-center justify-center shadow-sm shrink-0">
            <Building2 className="h-5 w-5" />
          </div>
          <div>
            <h1 className="text-xl sm:text-2xl font-semibold tracking-tight text-slate-900">
              Smart Campus Room Availability
            </h1>
            <p className="text-sm text-slate-500">
              Check whether {ROOM_NAME} is free for your requested time slot.
            </p>
          </div>
        </div>
      </header>

      <main className="max-w-5xl mx-auto px-4 sm:px-6 py-8 grid gap-6 lg:grid-cols-5">
        {/* Form column */}
        <section className="lg:col-span-2">
          <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
            <div className="flex items-center gap-2 mb-5">
              <CalendarClock className="h-4 w-4 text-sky-600" />
              <h2 className="font-semibold text-slate-900">Check a slot</h2>
            </div>

            <div className="space-y-4">
              <div>
                <label htmlFor="now" className="block text-sm font-medium text-slate-700 mb-1">
                  Current time (HH:MM)
                </label>
                <input
                  id="now"
                  type="time"
                  value={form.now}
                  onChange={(e) => update("now")(e.target.value)}
                  className={INPUT_CLASS}
                />
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label htmlFor="start" className="block text-sm font-medium text-slate-700 mb-1">
                    Start (HH:MM)
                  </label>
                  <input
                    id="start"
                    type="time"
                    value={form.start}
                    onChange={(e) => update("start")(e.target.value)}
                    className={INPUT_CLASS}
                  />
                </div>
                <div>
                  <label
                    htmlFor="durationMinutes"
                    className="block text-sm font-medium text-slate-700 mb-1"
                  >
                    Duration (minutes)
                  </label>
                  <input
                    id="durationMinutes"
                    type="number"
                    inputMode="numeric"
                    step={1}
                    value={form.durationMinutes}
                    onChange={(e) => update("durationMinutes")(e.target.value)}
                    className={INPUT_CLASS}
                  />
                </div>
              </div>

              <div>
                <label htmlFor="roomBlocked" className="block text-sm font-medium text-slate-700 mb-1">
                  Room blocked
                </label>
                <select
                  id="roomBlocked"
                  value={form.roomBlocked}
                  onChange={(e) => update("roomBlocked")(e.target.value)}
                  className={INPUT_CLASS}
                >
                  <option value="no">no</option>
                  <option value="yes">yes</option>
                </select>
              </div>

              <div className="flex gap-2 pt-1">
                <button
                  onClick={check}
                  className="flex-1 rounded-lg bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-sky-700 active:bg-sky-800 transition-colors"
                >
                  Check availability
                </button>
                <button
                  onClick={reset}
                  className="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                >
                  Reset
                </button>
              </div>
            </div>
          </div>
        </section>

        {/* Result + schedule column */}
        <section className="lg:col-span-3 space-y-6">
          {submitted ? (
            <>
              <ResultCard decision={decision} message={message} />
              <ExplanationPanel key={JSON.stringify(explainInput)} input={explainInput} />
            </>
          ) : (
            <div className="bg-white rounded-2xl border border-dashed border-slate-300 p-8 text-center text-slate-500 text-sm">
              Fill in the form and press{" "}
              <span className="font-semibold text-slate-700">
                Check availability
              </span>{" "}
              to see the result.
            </div>
          )}

          <RoomSchedule blocked={form.roomBlocked === "yes"} />
        </section>
      </main>

      <footer className="max-w-5xl mx-auto px-4 sm:px-6 pb-10 text-center text-xs text-slate-400">
        Fictional sample data · Times are in 24-hour format · No bookings are
        actually saved
      </footer>
    </div>
  );
}

// Shows isAvailable, reasonCode and message exactly as checkAvailability and messageFor return them.
function ResultCard({ decision, message }: { decision: AvailabilityDecision; message: string }) {
  const ok = decision.isAvailable;
  const palette = ok
    ? {
        border: "border-emerald-200",
        bg: "bg-emerald-50",
        icon: "text-emerald-600",
        title: "text-emerald-900",
        body: "text-emerald-800",
        Icon: CheckCircle2,
        label: "Available",
      }
    : {
        border: "border-rose-200",
        bg: "bg-rose-50",
        icon: "text-rose-600",
        title: "text-rose-900",
        body: "text-rose-800",
        Icon: XCircle,
        label: "Unavailable",
      };

  return (
    <div
      className={`rounded-2xl border ${palette.border} ${palette.bg} p-5 sm:p-6 shadow-sm`}
      aria-live="polite"
    >
      <div className="flex items-start gap-3">
        <palette.Icon className={`h-6 w-6 ${palette.icon} mt-0.5 shrink-0`} />
        <div className="min-w-0">
          <div className="flex flex-wrap items-center gap-2">
            <h3 className={`font-semibold ${palette.title}`}>{palette.label}</h3>
            <code
              data-testid="isAvailable"
              className="rounded bg-white/70 px-1.5 py-0.5 text-xs text-slate-600 break-all"
            >
              isAvailable: {String(decision.isAvailable)}
            </code>
            <code
              data-testid="reasonCode"
              className="rounded bg-white/70 px-1.5 py-0.5 text-xs text-slate-600 break-all"
            >
              {decision.reasonCode}
            </code>
          </div>
          <p className={`text-sm ${palette.body} mt-1`}>{message}</p>
        </div>
      </div>
    </div>
  );
}

// F5: the explanation is optional, visually separate from the status card above, and
// labelled as generated text. It never decides availability; the status card does.
function ExplanationPanel({ input }: { input: unknown }) {
  const [result, setResult] = useState<ExplainResult | null>(null);
  const [loading, setLoading] = useState(false);
  const [simulateFailure, setSimulateFailure] = useState(false);

  const explain = async () => {
    setLoading(true);
    const adapter = simulateFailure ? failingAdapter : mockAdapter;
    setResult(await explainAvailability(input, adapter, 2000));
    setLoading(false);
  };

  return (
    <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-5 sm:p-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="flex items-center gap-2">
          <Sparkles className="h-4 w-4 text-violet-600" />
          <h3 className="font-semibold text-slate-900">Explain availability</h3>
          <span className="text-xs text-slate-400">(optional)</span>
        </div>
        <button
          onClick={explain}
          disabled={loading}
          className="rounded-lg border border-violet-300 px-3 py-1.5 text-sm font-semibold text-violet-700 hover:bg-violet-50 disabled:opacity-50 transition-colors"
        >
          Explain availability
        </button>
      </div>

      <label className="mt-3 flex items-center gap-2 text-sm text-slate-600">
        <input
          type="checkbox"
          checked={simulateFailure}
          onChange={(e) => {
            setSimulateFailure(e.target.checked);
            setResult(null);
          }}
          className="h-4 w-4 rounded border-slate-300 text-violet-600 focus:ring-violet-500"
        />
        Simulate API failure
      </label>

      {result && (
        <div className="mt-4" aria-live="polite">
          {result.ok ? (
            <>
              <p className="text-xs font-medium uppercase tracking-wide text-violet-700">
                {result.source === "model"
                  ? "Generated explanation (mock), not a booking decision"
                  : "Standard explanation (fallback): the generated explanation was not available"}
              </p>
              <p className="mt-1 text-sm text-slate-700">{result.explanation}</p>
            </>
          ) : (
            <p className="text-sm text-slate-500">
              No explanation: the request details are incomplete or invalid. The status above still
              applies.
            </p>
          )}
          <p className="mt-2 text-xs text-slate-400">
            The booking status above is decided by the booking rules only.
          </p>
        </div>
      )}
    </div>
  );
}

function RoomSchedule({ blocked }: { blocked: boolean }) {
  const sorted = [...BOOKINGS].sort((a, b) => a.start - b.start);
  return (
    <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
      <div className="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div className="flex items-center gap-2">
          <MapPin className="h-4 w-4 text-sky-600" />
          <h2 className="font-semibold text-slate-900">{ROOM_NAME} (fictional)</h2>
        </div>
        {blocked ? (
          <span className="inline-flex items-center rounded-full bg-rose-100 text-rose-700 px-2 py-0.5 text-xs font-medium">
            Blocked
          </span>
        ) : (
          <span className="inline-flex items-center rounded-full bg-emerald-100 text-emerald-700 px-2 py-0.5 text-xs font-medium">
            Open
          </span>
        )}
      </div>

      <Timeline blocked={blocked} />

      <h3 className="text-sm font-medium text-slate-700 mt-5 mb-2">
        Existing bookings (same day)
      </h3>
      <ul className="divide-y divide-slate-100">
        {sorted.map((b) => (
          <li key={b.id} className="flex items-center justify-between py-2 text-sm">
            <span className="text-slate-700">{b.id}</span>
            <span className="flex items-center gap-1 text-slate-500 tabular-nums">
              <Clock className="h-3.5 w-3.5" />
              {toHHMM(b.start)}–{toHHMM(b.end)}
            </span>
          </li>
        ))}
      </ul>
    </div>
  );
}

function Timeline({ blocked }: { blocked: boolean }) {
  const blocks = Array.from({ length: 24 }, (_, h) => h);
  return (
    <div>
      <div className="flex h-8 w-full overflow-hidden rounded-md border border-slate-200">
        {blocks.map((h) => {
          const start = h * 60;
          const end = start + 60;
          const booking = BOOKINGS.find((b) => start < b.end && end > b.start);
          let cls = "bg-emerald-100 hover:bg-emerald-200";
          if (blocked) cls = "bg-rose-200 hover:bg-rose-300";
          else if (booking) cls = "bg-sky-200 hover:bg-sky-300";
          return (
            <div
              key={h}
              title={`${toHHMM(start)}–${toHHMM(end)}`}
              className={`flex-1 transition-colors ${cls}`}
            />
          );
        })}
      </div>
      <div className="flex justify-between mt-1 text-[10px] text-slate-400 tabular-nums">
        <span>00:00</span>
        <span>06:00</span>
        <span>12:00</span>
        <span>18:00</span>
        <span>24:00</span>
      </div>
      <div className="flex flex-wrap gap-x-4 gap-y-1 mt-2 text-xs text-slate-500">
        <span className="flex items-center gap-1">
          <span className="h-2.5 w-2.5 rounded-sm bg-emerald-200" /> Free
        </span>
        <span className="flex items-center gap-1">
          <span className="h-2.5 w-2.5 rounded-sm bg-sky-300" /> Booked
        </span>
        <span className="flex items-center gap-1">
          <span className="h-2.5 w-2.5 rounded-sm bg-rose-300" /> Blocked
        </span>
      </div>
    </div>
  );
}

export default App;
