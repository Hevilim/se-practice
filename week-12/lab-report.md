# Week 12 — Lab report

**Name:** Karim Aliyev
**Group:** Monday 16:00 - 19:00
**Date:** 02.12.2026

Fill in every section. **Do not delete, rename or renumber the headings.** The checker and the
grader find your answers by them. You can add rows to any table, but never remove its header.

---

## 1. Setup

| | |
| --- | --- |
| Starting point (`week-11`, `week-10`, `week-08` or `new`) | week-11 |
| Baseline commit — Part 1, step 5 | 169a189 |
| Code-based stack (language, framework, test runner) | TypeScript, React 18 with Vite 5, Vitest 3.2.7 |
| Low-code builder | LibreOffice Calc (a spreadsheet with formulas, data validation and dropdowns) |
| Assistant (tool) | Claude Code (claude -p, a separate session) |
| Its exact model (with its version, or `not displayed`) | Claude Opus 5.5 (claude-opus-5-5) |
| Where the code build ran (Bolt.new / my computer / Codespace) | my computer (macOS, Node v24.7.0) |

---

## 2. Task 1 — the baseline

### 2.1 The frozen version

| | |
| --- | --- |
| Current version (commit hash) | 2dc8dee, the last commit of week-11. The app was copied from it without changes |
| The availability function (file and name) | app/src/booking.ts, canBook and availabilityReason. The page uses evaluateBooking in app/src/availability.ts |
| The booking data the page holds now | Four fictional rooms. Engineering Hall A has 09:00-10:00, 13:00-14:00 and 18:00-19:00. Innovation Lab is blocked and has 10:00-11:00. Library Study Room 3 has 11:00-12:00 and 17:00-18:00. Auditorium B has 10:00-11:00. The current time is 09:00 by default. There is no B2 at 14:00-15:00 yet |
| The behaviour I expect, in one sentence | The page takes a room, the current time, a start and an end, and says Available or Unavailable with the reasons, without changing the bookings |

### 2.2 The existing checks

The command you ran and its **real** output, before any change. A project with no checks yet: write
`none:` and why, in the block.

```text
$ npx vitest run

 RUN  v3.2.7 /Users/hevilim/Developer/se-practice/week-12/app

 ✓ src/availability.test.ts (2 tests) 2ms
 ✓ src/booking.test.ts (39 tests) 16ms
 ✓ src/explain.test.ts (68 tests) 114ms

 Test Files  3 passed (3)
      Tests  109 passed (109)
   Start at  20:28:02
   Duration  507ms (transform 80ms, setup 0ms, collect 112ms, tests 133ms, environment 0ms, prepare 124ms)
```

### 2.3 The baseline screenshot

<!-- What evidence/baseline.png shows. Write below this line -->

The page from week 11 before any change, at desktop width. Engineering Hall A is selected, the current time is 09:00, the start is 10:00 and the end is 11:00. On the right are the timeline and the three existing bookings of this room. The page asks for a start and an end, not a duration.

---

## 3. Task 2 — the common contract, before any build

### 3.1 The user story

<!-- One story both builds share: As a ..., I want ..., so that ... -->

As a student, I want to enter a start time and a duration for Room A-101, so that I see at once if the room is available, and if not, the reason.

### 3.2 SC1–SC6, for both builds

How each build will **show** the criterion: the field, the message, the rule.

| ID | Criterion (the deck's) | Code-based build | Low-code build |
| --- | --- | --- | --- |
| SC1 | Start time must be in the future. | The start field and the current time field (09:00). If start is not after now, the rule past_time gives Unavailable and the message "Choose a start time later than now." | The start cell and the now cell (09:00). The formula gives past_time if start <= now, with the same message |
| SC2 | Duration must be greater than zero and at most 120 minutes. | The duration field (whole minutes). 0, a negative or a non-whole number gives invalid_time. More than 120 gives too_long. Each with its own message | The duration cell with data validation. The formula gives invalid_time for 0, a negative or a non-whole number, and too_long for more than 120 |
| SC3 | Overlapping bookings are unavailable. | The bookings B1 10:00-11:00 and B2 14:00-15:00 in the code. The rule start < b.end and end > b.start gives overlap and the message names the booking | The bookings B1 and B2 in a separate Bookings sheet. The formula checks start < end of booking and end > start of booking for each row and gives overlap |
| SC4 | Blocked room is unavailable. | The room blocked control (yes / no). yes gives room_blocked and "Room A-101 is blocked." | The roomBlocked dropdown cell (yes / no). yes gives room_blocked with the same message |
| SC5 | Display a clear decision without changing existing bookings. | A result card shows isAvailable, reasonCode and message. The check only reads the bookings, the list of bookings on the page stays B1 and B2 | Three output cells show isAvailable, reasonCode and message. The formulas only read the Bookings sheet, nothing writes to it |
| SC6 | Invalid input receives understandable feedback. | The message is a plain sentence for each of the six codes, shown next to the reason code | The message cell shows a plain sentence for each of the six codes, next to the reasonCode cell |

### 3.3 Inputs and outputs

| Field | Type and allowed values | Code-based control or value | Low-code control or value |
| --- | --- | --- | --- |
| `start` | time HH:MM, the same day | a time input on the page, Start | the start cell (text HH:MM) |
| `durationMinutes` | whole number of minutes, valid 1 to 120 | a number input on the page, Duration (minutes) | the duration cell (a number) |
| `roomBlocked` | yes / no | a yes / no select on the page, Room blocked, default no | the roomBlocked cell, a dropdown yes / no, default no |
| `now` | time HH:MM, 09:00 in the tests | a time input on the page, Current time, default 09:00 | the now cell (text HH:MM), 09:00 |
| `bookings` | the fixed list B1 10:00-11:00, B2 14:00-15:00, never changed | a constant list in the code, shown on the page | the Bookings sheet, two rows B1 and B2 |
| `isAvailable` | true / false | shown in the result card as true or false, with Available or Unavailable | the isAvailable cell, TRUE or FALSE |
| `reasonCode` | one of invalid_time, past_time, too_long, room_blocked, overlap, available | shown in the result card | the reasonCode cell |
| `message` | a clear sentence for the student | shown in the result card as plain text | the message cell |

---

## 4. Task 3 — the code-based build

### 4.1 Three parts

| Part | File in `app/` (and function) | What it does |
| --- | --- | --- |
| Validation | | |
| Availability calculation | | |
| UI display | | |

### 4.2 How to run it

```text
(paste here)
```

### 4.3 The implementation prompt and the answer

What you sent, exactly (the deck's prompt with `[environment]` replaced, and the contract if you sent
it):

```text
(paste here)
```

The assistant's answer, pasted unedited (its description of each changed file is enough if the code
is long):

```text
(paste here)
```

### 4.4 Every changed file, decided

**Decision:** `accept`, `modify` or `reject`.

| File | What the assistant changed | Decision | Why |
| --- | --- | --- | --- |
| | | | |
| | | | |

### 4.5 Desktop and narrow screens

<!-- What evidence/code-desktop.png and evidence/code-narrow.png show, and anything you changed so the
     page works at phone width. Write below this line -->

---

## 5. Task 4 — the low-code build

### 5.1 The builder

| | |
| --- | --- |
| Builder | |
| Plan (must be a free one: say so) | |
| Built-in AI used (`no`, or `yes` and for what) | |
| Export (what is in `lowcode/`) | |

### 5.2 The configuration

| | |
| --- | --- |
| Start-time control | |
| Duration control | |
| Room-status control | |
| Current-time control | |
| Bookings data (where B1 and B2 live) | |
| Availability workflow (the rules, in order) | |
| Expressions or scripts (paste each one) | |

### 5.3 What the builder cannot implement

One row per requirement it could not meet, and what you did instead. If it met them all, one row:
`none`, and how you know.

| Requirement | What I did instead |
| --- | --- |
| | |

### 5.4 Incomplete, mocked or simulated

<!-- Name every part of the low-code build that is not real. "None" only if true. Write below this line -->

---

## 6. Task 5 — the identical tests

**Input** and **Expected** come from README §3.5, copied **before** either build. **Verdict:**
`PASS`, `FAIL`, `SIMULATED` or `NOT RUN`.

| ID | Input | Expected | Code-based observed | Code verdict | Low-code observed | Low-code verdict |
| --- | --- | --- | --- | --- | --- | --- |
| T1 | 11:30, 60 min | Available · `available` | | | | |
| T2 | 10:30, 60 min | Unavailable · `overlap` | | | | |
| T3 | 11:30, 60 min, blocked = yes | Unavailable · `room_blocked` | | | | |
| T4 | 11:30, 0 min | validation error · `invalid_time` | | | | |
| T5 | 11:30, 121 min | validation error · `too_long` | | | | |
| T6 | 08:00, 30 min | validation error · `past_time` | | | | |
| T7 | 13:00, 60 min (ends when B2 starts) | Available · `available` | | | | |
| T8 | run T1–T7, then look at the bookings | still exactly B1 and B2 · `unchanged` | | | | |

---

## 7. Task 6 — the engineering effort

### 7.1 Minutes per phase

Whole minutes, timed as you went.

| Phase | Code-based | Low-code |
| --- | --- | --- |
| Setup | | |
| Implementation | | |
| Debugging | | |
| Testing | | |

### 7.2 Results

| | Code-based | Low-code |
| --- | --- | --- |
| Acceptance tests passed (`N/8`, as in §6) | | |
| Unresolved defects (a number) | | |

### 7.3 Review, export and version control

| | Code-based | Low-code |
| --- | --- | --- |
| How a change is reviewed | | |
| How it is exported | | |
| How it is version-controlled | | |

### 7.4 Measured or impression

**Kind:** `measured` or `impression`. At least one of each.

| Statement | Kind |
| --- | --- |
| | |
| | |

---

## 8. Task 7 — the security review

**Result:** `ok`, `issue` or `n/a` (with the reason in the evidence).

| Area | What I inspected or tried | Code-based | Low-code | Evidence |
| --- | --- | --- | --- | --- |
| Input validation and output handling | | | | |
| Permissions and public sharing | | | | |
| Secrets | | | | |
| Connector access | | | | |
| Dependency and platform updates (SCA) | | | | |
| Safe manual runtime checks (DAST) | | | | |

**Only my own builds and my own account were tested:** yes / no

---

## 9. Comparison and recommendation

### 9.1 The comparison matrix

Evidence, not opinions. *Functional tests* is `N/8`, as in §6. *Build and repair time* is
implementation + debugging from §7.1, in minutes.

| Criterion | Code-based | Low-code | Evidence |
| --- | --- | --- | --- |
| Functional tests | | | |
| Build and repair time | | | |
| Customization | | | |
| Security controls | | | |
| Versioning / portability | | | |
| Ongoing cost | | | |

### 9.2 The comparison prompt and the answer

What you sent, exactly (the deck's prompt, then what you attached or pasted):

```text
(paste here)
```

The answer, unedited:

```text
(paste here)
```

### 9.3 Its claims, checked

**Label:** `confirmed`, `plausible` or `unsupported`.

| Claim (from the answer) | What I checked | Label |
| --- | --- | --- |
| | | |
| | | |
| | | |

### 9.4 My recommendation

**Recommended:** code-based / low-code

<!-- At least 40 words, citing your own numbers from §6, §7 and §8. Write below this line -->

### 9.5 Checks I am keeping as FAIL or ERROR

Use the same IDs as `known_fails` in `submission.yml`. Write `none` if the run is clean.

| Check | Why it stays |
| --- | --- |
| | |

---

## 10. Reflection

<!-- 80-150 words, in your own words, without the assistant: what the AI produced, what it got
     wrong, and what you verified yourself. Name at least one test case (T1...).
     Worthless: "Low-code was easier but code is more flexible. AI helped a lot."
     Worth everything: "The builder's AI wrote the overlap rule with <=, so T7 (13:00, 60 min) came
     back Unavailable; I fixed the expression to <. The comparison answer said the builder 'encrypts
     all data', which I marked unsupported: nothing on the free plan's settings page says so. Setup
     took 34 minutes against 6." -->

<!-- Write your reflection below this line -->
