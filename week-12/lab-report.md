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
| Low-code builder | Microsoft Excel for Mac 16.100 (a workbook with formulas, data validation and a dropdown) |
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
| Validation | app/src/validation.ts, parseForm | Turns the form text into a request. An empty or wrong field (abc, 1e2, a bad time) becomes a value that the rules reject as invalid_time. It makes no decision itself |
| Availability calculation | app/src/booking.ts, checkAvailability (with findRejections), and the fixed data in app/src/room.ts | Checks the six rules in the order of README 3.3 and returns isAvailable and reasonCode. It only reads the frozen list B1 and B2 |
| UI display | app/src/App.tsx, ResultCard, and app/src/availability.ts, messageFor | Shows Available or Unavailable, isAvailable, the reasonCode and the message as plain text |

### 4.2 How to run it

```text
cd week-12/app
npm install
npm run dev        # the page, on http://localhost:5179/ in my run
npm test           # vitest run, 133 tests
npm run typecheck
npm run build
```

### 4.3 The implementation prompt and the answer

What you sent, exactly (the deck's prompt with `[environment]` replaced, and the contract if you sent
it):

```text
Context: the project is the folder week-12/app (your working directory). Read AGENTS.md first. This is the contract (section 3 of the lab README):

(Here I pasted the whole section 3 of README.md, from "3. The common contract" to the end of the T1-T8 table, unchanged. I left it out of this file because its headings break the checker.)

Act as a software engineering assistant. Implement the Smart Campus availability contract in my Smart Campus project in this folder (React + TypeScript, Vite, Vitest). Keep all six acceptance criteria unchanged. Use fictional data only. Separate deterministic booking rules from presentation. Explain limitations and provide tests. Do not invent successful test results.
```

The assistant's answer, pasted unedited (its description of each changed file is enough if the code
is long):

```text
The code-based build is in place and the full suite passes (133 tests). I have not committed anything, because the lab wants you to mark each changed file `accept`, `modify` or `reject` in §4.4 before the `week-12: code-based build` commit.

## What changed (in `week-12/app/src`)

| File | Part | Change |
| --- | --- | --- |
| `booking.ts` | rules | New `checkAvailability({ start, durationMinutes, roomBlocked, now, bookings })` returns `isAvailable` and `reasonCode`. It also returns the booking that overlaps, if there is one. It adds one new check, that the duration is a whole number. Everything else reuses the existing `findRejections`, so the order is `invalid_time` → `past_time` → `too_long` → `room_blocked` → `overlap` → `available`. The old `canBook` and `availabilityReason` are unchanged. |
| `validation.ts` (new) | validation | `parseForm` turns the form text into a request. An empty or malformed field (bad time, empty, `abc`, `1e2`) becomes a value the rules reject as `invalid_time`. It makes no decisions itself. |
| `availability.ts` | display text | New `messageFor(decision, roomName)` gives one sentence per reason code. The old `evaluateBooking` stays because its tests still use it. |
| `room.ts` (new) | data | Room A-101 (fictional). B1 is 10:00-11:00 and B2 is 14:00-15:00. The list is frozen, so a check cannot change it. |
| `App.tsx` | UI | Replaced the four sample rooms with the one room. The inputs are now current time, start, duration in minutes, and blocked yes/no. The page shows Available or Unavailable, the `reasonCode` and the message. The optional *Explain availability* panel is still there. Fields stack on narrow screens. |
| `contract.test.ts` (new) | tests | T1–T8 go through the same steps as the page. Extra tests cover non-whole, negative and empty durations, ending exactly at 24:00 vs after it, a start equal to now, exactly 120 minutes, touching B1, a one-minute overlap with B2, each step of the rule order, and the six messages. |

No existing test was changed or deleted, and no packages were added.

## Real output

 ✓ src/availability.test.ts (2 tests) 2ms
 ✓ src/booking.test.ts (39 tests) 16ms
 ✓ src/contract.test.ts (24 tests) 12ms
 ✓ src/explain.test.ts (68 tests) 114ms

 Test Files  4 passed (4)
      Tests  133 passed (133)

`npm run typecheck`, `npm run build` and `npm run lint` also finished with no errors. The build printed only a "caniuse-lite is outdated" notice.

## Limitations

- **I have not looked at the page in a browser.** A clean build and type-check do not prove the layout works. You still need to run `npm run dev`, try T1–T7 by hand, and take `evidence/code-desktop.png` and `evidence/code-narrow.png`.
- **The tests call the logic, not the page.** There is no component test, because that would need a package like Testing Library and AGENTS.md says to ask first.
- **Requests are limited to one day.** Times are minutes from midnight with no date, and a booking cannot run past 24:00. The current time is something you type in, not the real clock.
- **`invalid_time` covers more than the README's rule 1.** An empty or invalid start or current time also gives `invalid_time`. This was already true before (Week 11's `invalid-now`), and the README names no other code for it.
- **Browser number input.** `type="number"` lets the browser block some typing, such as letters. That means part of the `abc` check is only covered by the tests.
- **Only the first reason is shown.** For example, a past request that is also too long shows only `past_time`. This follows the fixed rule order.
- **The overlap message names the first clash only.** With this data, no request of 120 minutes or less can overlap both B1 and B2 anyway.
- **The explanation can be missing.** If the times are invalid (for example, an end after 24:00), the optional explanation panel says it cannot explain. The status card still shows the right code.

## About the changed-files list

`App.tsx` removed the old sample rooms ("Engineering Hall A" and others) and the end-time field. That is a big change to the UI, so look at it closely. The only rule change is the whole-number duration check, which is in README section 3.3, rule 1.
```

I sent one more short prompt after I looked at the page:

```text
Thank you. One small change, nothing else: in App.tsx, the ResultCard must also show the output isAvailable itself, as "isAvailable: true" or "isAvailable: false", next to the reasonCode (the contract has three outputs: isAvailable, reasonCode and message). Then run npm test and describe the change.
```

```text
The result card now shows `isAvailable: true` or `isAvailable: false` next to the `reasonCode`. All 133 tests still pass, but no test checks this new line.

**The change:** I edited one file, `src/App.tsx`, inside `ResultCard`. There is a new label between the Available/Unavailable heading and the `reasonCode` label. It shows `isAvailable: {String(decision.isAvailable)}`, so it reads `isAvailable: true` or `isAvailable: false`. It has the same small grey style as the `reasonCode` label and the tag `data-testid="isAvailable"`. The value comes straight from `checkAvailability`, like the other two outputs. So the card now shows all three outputs: `isAvailable`, `reasonCode` and the message. Nothing else changed.

**`npm test` output:**

 ✓ src/availability.test.ts (2 tests) 2ms
 ✓ src/booking.test.ts (39 tests) 15ms
 ✓ src/contract.test.ts (24 tests) 12ms
 ✓ src/explain.test.ts (68 tests) 112ms

 Test Files  4 passed (4)
      Tests  133 passed (133)

**What this does and doesn't show:** the tests only call the logic, so they would pass whether or not this label were there. I did not run typecheck or build again, and I haven't opened the page. To see it, run `npm run dev` and do one available case and one unavailable case, for example T1 and T2.
```

The only change in the pasted answers in this section: I removed the lines with three backticks, because they broke this file.

### 4.4 Every changed file, decided

**Decision:** `accept`, `modify` or `reject`.

| File | What the assistant changed | Decision | Why |
| --- | --- | --- | --- |
| app/src/booking.ts | New checkAvailability with the six rules in order, and a whole-number check for the duration | accept | The order and the codes are the same as README 3.3. The whole-number check is rule 1 of 3.3, so it is not a new rule. The old canBook is unchanged |
| app/src/validation.ts (new) | parseForm, the form text to a request | accept | It only parses. A bad value goes to invalid_time, and the tests for abc, empty and 1e2 pass |
| app/src/availability.ts | New messageFor, one sentence for each reason code | accept | The messages are clear and every code has one. The old evaluateBooking stays for its tests |
| app/src/room.ts (new) | Room A-101 with B1 10:00-11:00 and B2 14:00-15:00, frozen | accept | It is the fixed data of README 3.1 and it is fictional |
| app/src/App.tsx | One room, inputs now, start, duration and blocked, a result card, fields stack on small screens | modify | The first version did not show isAvailable itself, only Available or Unavailable. I asked for a second change, and now the card shows isAvailable: true or false |
| app/src/contract.test.ts (new) | T1 to T8 and 16 more tests for edges and the rule order | accept | I read the T1 to T8 inputs and they are the same as README 3.5. All 133 tests pass |

### 4.5 Desktop and narrow screens

<!-- What evidence/code-desktop.png and evidence/code-narrow.png show, and anything you changed so the
     page works at phone width. Write below this line -->

code-desktop.png shows the page at 1280 px wide with T1 checked: the form on the left, the result card with Available, isAvailable: true, available and the message, and the list B1 and B2 on the right. code-narrow.png shows the same page at 390 px wide. The fields and the cards stack in one column, and the page has no side scroll (the scroll width was 390 px). I did not need to change anything for the phone width.

---

## 5. Task 4 — the low-code build

### 5.1 The builder

| | |
| --- | --- |
| Builder | Microsoft Excel for Mac, version 16.100 |
| Plan (must be a free one: say so) | PLAN_TODO |
| Built-in AI used (`no`, or `yes` and for what) | no. Copilot in Excel was not used. Claude Code wrote a small script that typed the cells and formulas into Excel, see AI_USAGE.md |
| Export (what is in `lowcode/`) | smart-campus-checker.xlsx (the workbook), bookings.csv and messages.csv (the data), formulas.txt (every cell and formula) |

### 5.2 The configuration

| | |
| --- | --- |
| Start-time control | Checker!B3, a text cell, HH:MM |
| Duration control | Checker!B4, a number cell |
| Room-status control | Checker!B5, a dropdown with yes and no (data validation, a list) |
| Current-time control | Checker!B6, a text cell, 09:00 |
| Bookings data (where B1 and B2 live) | A separate sheet Bookings, two rows: B1 10:00 11:00 and B2 14:00 15:00. The checker only reads it. The messages are in a third sheet Messages |
| Availability workflow (the rules, in order) | Checker!B10 is one nested IF in the order of README 3.3: invalid_time, past_time, too_long, room_blocked, overlap, available. B9 (isAvailable) is TRUE only when B10 is available. B11 is the message. Helper cells E3 to E9 turn the times into minutes |
| Expressions or scripts (paste each one) | See the block below |

```text
E3  start in minutes:  =IF(AND(LEN(B3)=5,MID(B3,3,1)=":",ISNUMBER(--LEFT(B3,2)),ISNUMBER(--RIGHT(B3,2))),IF(AND(--LEFT(B3,2)>=0,--LEFT(B3,2)<=23,--RIGHT(B3,2)>=0,--RIGHT(B3,2)<=59),--LEFT(B3,2)*60+--RIGHT(B3,2),-1),-1)
E4  whole duration > 0: =IF(ISNUMBER(B4),AND(B4=INT(B4),B4>0),FALSE)
E5  end in minutes:    =IF(AND(E4,E3>=0),E3+B4,-1)
E6  now in minutes:    the same formula as E3, on B6
E7  overlaps:          =IF(E5<0,0,SUMPRODUCT((E3<Bookings!E2:E3)*(E5>Bookings!D2:D3)))
E8  first overlap:     =IF(E7>0,IFERROR(LOOKUP(2,1/((E3<Bookings!E2:E3)*(E5>Bookings!D2:D3)),Bookings!F2:F3),""),"")
E9  end as HH:MM:      =IF(E5=1440,"24:00",IF(E5<0,"",TEXT(INT(E5/60),"00")&":"&TEXT(MOD(E5,60),"00")))
B9  isAvailable:       =B10="available"
B10 reasonCode:        =IF(OR(E3<0,E6<0,NOT(E4),E5>1440),"invalid_time",IF(E3<=E6,"past_time",IF(B4>120,"too_long",IF(B5="yes","room_blocked",IF(E7>0,"overlap","available")))))
B11 message:           =IF(B10="overlap","Overlaps the booking "&E8&".",IF(B10="available","Room A-101 is available "&B3&"-"&E9&".",VLOOKUP(B10,Messages!A2:B7,2,FALSE)))
Bookings!D2:E3         the same formula as E3, on the start and end of each booking
Bookings!F2            =A2&" "&B2&"-"&C2
```

### 5.3 What the builder cannot implement

One row per requirement it could not meet, and what you did instead. If it met them all, one row:
`none`, and how you know.

| Requirement | What I did instead |
| --- | --- |
| A real time input. A cell has no HH:MM field, and Excel turns 11:30 into a number of a day | I made B3 and B6 text cells and wrote my own formula that reads HH:MM and gives -1 for a bad time |
| A Check button. Excel has no button without a macro, and I did not want a macro | The outputs change at once when an input changes. This is fine for the contract, but there is no click |
| A dropdown that cannot be bypassed. The yes / no list only stops typing, a paste or a script can put any text in B5 | Nothing. It stays an open defect, see section 8 |

### 5.4 Incomplete, mocked or simulated

<!-- Name every part of the low-code build that is not real. "None" is an answer only if it is true. Write below this line -->

None of the results are simulated: every output in section 6 was calculated by Excel. One thing was not done by hand: the inputs of T1 to T7 were typed into the cells by an AppleScript, not with the keyboard, and the outputs were read back from the cells. The screenshots show the same cells.

---

## 6. Task 5 — the identical tests

**Input** and **Expected** come from README §3.5, copied **before** either build. **Verdict:**
`PASS`, `FAIL`, `SIMULATED` or `NOT RUN`.

| ID | Input | Expected | Code-based observed | Code verdict | Low-code observed | Low-code verdict |
| --- | --- | --- | --- | --- | --- | --- |
| T1 | 11:30, 60 min | Available · `available` | Available, isAvailable: true, available, "Room A-101 is available 11:30-12:30." | PASS | TRUE, available, "Room A-101 is available 11:30-12:30." | PASS |
| T2 | 10:30, 60 min | Unavailable · `overlap` | Unavailable, isAvailable: false, overlap, "Overlaps the existing booking 10:00-11:00." | PASS | FALSE, overlap, "Overlaps the booking B1 10:00-11:00." | PASS |
| T3 | 11:30, 60 min, blocked = yes | Unavailable · `room_blocked` | Unavailable, isAvailable: false, room_blocked, "Room A-101 is blocked and cannot be booked." | PASS | FALSE, room_blocked, "Room A-101 is blocked." | PASS |
| T4 | 11:30, 0 min | validation error · `invalid_time` | Unavailable, isAvailable: false, invalid_time, "Enter a valid start time and a whole-number duration from 1 to 120 minutes that ends by 24:00." | PASS | FALSE, invalid_time, "Enter times as HH:MM and a whole-number duration from 1 to 120 minutes that ends by 24:00." | PASS |
| T5 | 11:30, 121 min | validation error · `too_long` | Unavailable, isAvailable: false, too_long, "A booking can last at most 120 minutes." | PASS | FALSE, too_long, "A booking can last at most 120 minutes." | PASS |
| T6 | 08:00, 30 min | validation error · `past_time` | Unavailable, isAvailable: false, past_time, "Choose a start time later than the current time." | PASS | FALSE, past_time, "Choose a start time later than the current time." | PASS |
| T7 | 13:00, 60 min (ends when B2 starts) | Available · `available` | Available, isAvailable: true, available, "Room A-101 is available 13:00-14:00." | PASS | TRUE, available, "Room A-101 is available 13:00-14:00." | PASS |
| T8 | run T1–T7, then look at the bookings | still exactly B1 and B2 · `unchanged` | After T1 to T7 the list on the page is still B1 10:00-11:00 and B2 14:00-15:00, unchanged | PASS | After T1 to T7 the Bookings sheet still has two rows, B1 10:00 11:00 and B2 14:00 15:00, unchanged | PASS |

---

## 7. Task 6 — the engineering effort

### 7.1 Minutes per phase

Whole minutes, timed as you went.

| Phase | Code-based | Low-code |
| --- | --- | --- |
| Setup | 1 | 1 |
| Implementation | 3 | 3 |
| Debugging | 1 | 1 |
| Testing | 2 | 4 |

### 7.2 Results

| | Code-based | Low-code |
| --- | --- | --- |
| Acceptance tests passed (`N/8`, as in §6) | 8/8 | 8/8 |
| Unresolved defects (a number) | 0 | 1 |

### 7.3 Review, export and version control

| | Code-based | Low-code |
| --- | --- | --- |
| How a change is reviewed | git diff of the text files, and 133 tests in npm test run on every change | Only by clicking each cell or reading formulas.txt. Git sees the .xlsx as a binary file, so git diff shows nothing useful |
| How it is exported | It is already plain files in app/, it runs anywhere with Node | Save as .xlsx or .csv. The CSV keeps only values, not the formulas, so I wrote formulas.txt with a script |
| How it is version-controlled | git, commit by commit, in this repo | The .xlsx file is committed to git as a whole binary file. Excel has its own version history only for files on OneDrive, and this file is local |

### 7.4 Measured or impression

**Kind:** `measured` or `impression`. At least one of each.

| Statement | Kind |
| --- | --- |
| Both builds passed 8 of 8 cases, and build and repair took 4 minutes for each (3 + 1) | measured |
| Testing took 4 minutes in Excel against 2 minutes in code, because Excel has no test runner and every case was set and read cell by cell | measured |
| The code build has 133 automatic tests, the Excel build has 0 | measured |
| The minutes are small for both because an AI agent did most of the typing. A person who clicks in Excel by hand would need much more time | impression |
| The Excel formulas will be harder to change in a month than the TypeScript, because one long nested IF has no names and no tests | impression |

---

## 8. Task 7 — the security review

**Result:** `ok`, `issue` or `n/a` (with the reason in the evidence).

| Area | What I inspected or tried | Code-based | Low-code | Evidence |
| --- | --- | --- | --- | --- |
| Input validation and output handling | How the message is shown, and a duration of abc, -5 and <img src=x onerror=alert(1)>, and roomBlocked = maybe | ok | issue | Code: ResultCard shows the message as React text, there is no innerHTML or dangerouslySetInnerHTML in app/src, the select allows only yes and no. Excel: a cell shows text only, never HTML. But the yes / no list did not stop a script: roomBlocked = maybe gave TRUE, available |
| Permissions and public sharing | Who can open or edit each build | ok | ok | Code: npm run dev listens only on localhost, Vite says "Network: use --host to expose". Excel: the file is local, AutoSave is off, it is not on OneDrive and I never used the Share button |
| Secrets | Keys or tokens in the source, the workbook and the screenshots | ok | ok | Code: no .env, no key in app/src, @supabase/supabase-js is in package.json but nothing imports it. Excel: formulas.txt lists every cell, no key. The workbook has my name as author in docProps/core.xml, the same name as in this report |
| Connector access | Which data sources each build connects to | ok | ok | Code: no fetch or HTTP call in app/src, the data is a constant in room.ts. Excel: no external data connection, the .xlsx has no connections.xml, the bookings are a local sheet |
| Dependency and platform updates (SCA) | npm audit on the code build, and who patches Excel | issue | n/a | Code: npm audit found 25 vulnerabilities (2 low, 7 moderate, 13 high, 3 critical), and npm audit --omit=dev found 1 high in ws. Excel: there is no package list to scan. Microsoft patches Excel through Microsoft AutoUpdate, my version is 16.100 |
| Safe manual runtime checks (DAST) | The hostile inputs above, typed into my own running builds | ok | issue | Code: abc and the img tag could not be typed into the number field (it stayed empty), all three gave invalid_time, no alert box opened and no img was added to the page. Excel: abc, -5 and the img tag gave invalid_time, but maybe in roomBlocked gave available |

**Only my own builds and my own account were tested:** yes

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
