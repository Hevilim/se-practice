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
| Plan (must be a free one: say so) | free, the Microsoft 365 Education licence that KBTU gives to students. I did not buy anything |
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
| Functional tests | 8/8 | 8/8 | Section 6, every case PASS on both sides. Code: the result card, Excel: cells B9 to B11 and the Bookings sheet |
| Build and repair time | 4 min (3 + 1) | 4 min (3 + 1) | Section 7.1. In code the repair was the missing isAvailable label, in Excel the end time printed as hh:mm and had to be built with INT and MOD |
| Customization | Any layout, a Check button, a list of bookings, works at 390 px | Only cells, no button without a macro, no real time field | Section 4.5 and section 5.3, the screenshots code-narrow.png and lowcode-t1-available.png |
| Security controls | 133 automatic tests, React text output, select for yes / no, but npm audit shows 25 vulnerabilities | No tests, a list validation that a script can bypass (maybe gave available), no packages to audit | Section 8, rows Input validation, SCA and DAST |
| Versioning / portability | Plain text files in git, a diff per change, runs with Node on any OS | One binary .xlsx in git, no useful diff, needs Excel (or a program that reads .xlsx), formulas.txt made by a script | Section 7.3, lowcode/formulas.txt |
| Ongoing cost | 0, free tools (Node, Vite, Vitest), only the time to update packages | 0 for me with the free KBTU licence, but a Microsoft 365 licence for every editor after university | Section 5.1 and the 25 findings of npm audit in section 8 |

### 9.2 The comparison prompt and the answer

What you sent, exactly (the deck's prompt, then what you attached or pasted):

```text
Compare these code-based and low-code implementations against the same requirements and test evidence. Assess correctness, maintainability, portability, cost, and security. Identify unsupported assumptions. For each risk, provide the observable evidence needed to verify it. Do not treat a platform as secure merely because it is low-code.

(Then I pasted sections 3, 6, 7 and 8 of this lab-report.md as they are above, in the same message.)
```

The answer, unedited:

```text
Code-based vs. low-code (Excel) build: comparative assessment

Bottom line

Both builds report 8/8, but the evidence does not support calling them equivalent.

- **The low-code build has a confirmed fail-open defect.** `roomBlocked = maybe` returns `TRUE, available`. That is a correctness bug before it is a security finding, and no acceptance test covers it. That is why "8/8" and "1 unresolved defect" can both be true.
- **The code build has a confirmed supply-chain issue.** `npm audit` found 25 vulnerabilities, 1 high in production dependencies. It also has an unused dependency, `@supabase/supabase-js`, that probably brings that vulnerability in.
- **The two builds were not tested the same way.** The input that broke Excel was never sent past the code build's UI, so "code: ok" on input validation is not yet proven.
- **The `ok` ratings for Excel are mostly absences.** No sharing, no connections, no HTML rendering. These describe a local file, not controls. Nothing prevents a user from editing the Bookings sheet, the `now` cell, or the formulas.

---

1. Correctness

1.1 Contract drift that the PASS verdicts hide

The Expected column checks only status and `reasonCode`. The SC table promises more than that, and both builds differ from it.

| Contract (§3.2) | Code observed | Low-code observed | Problem |
|---|---|---|---|
| SC1: "Choose a start time later than **now**." | "...later than **the current time**." | same as code | Both builds differ from the contract text |
| SC3: the message **names the booking** | "Overlaps the existing booking 10:00-11:00." | "Overlaps the booking **B1** 10:00-11:00." | The code build does not name B1, so SC3 is not met as written |
| SC4: "Room A-101 is blocked." ("same message" in both) | "...is blocked and cannot be booked." | "Room A-101 is blocked." | The builds give different messages for the same code |
| SC6 / T4: "validation error" | `Unavailable`, isAvailable false | `FALSE` | A validation error is shown exactly like an unavailable room. The contract never says how it should look |
| SC2 / T4 messages | "Enter a valid start time..." | "Enter **times as HH:MM**..." | Both add an "ends by 24:00" rule that §3.3 does not state |

**Evidence needed:** A test that also compares `message` to a single canonical string per code, or a contract update that says messages may vary.

1.2 Cases the suite does not cover

Each of these can differ between the builds today without any test failing.

- **Rule precedence.** For example, blocked + past time, or overlap + too long. The contract defines no order, and every test triggers only one rule.
- **Boundaries:**
  - `start == now` (09:00). SC1 says `<=` means past.
  - Duration exactly 1, exactly 120, and 1.5.
  - Start 11:00, which touches B1's end. T7 only tests touching a booking's start.
  - 23:30 + 60, which crosses midnight.
- **Malformed times.** `9:00`, `24:00`, `25:99`, an empty start. This matters most for Excel, where `start` is a text cell.
- **`roomBlocked` outside yes/no.** This is the known defect.

1.3 How T8 is checked

- **Code:** T8 reads the list on the page. If the logic mutated the constant array without a re-render, the page could still show B1 and B2. Stronger evidence is a unit test that runs the check against an `Object.freeze`d bookings array, or one that deep-compares the array before and after.
- **Excel:** Formulas cannot write to other cells, so the claim is structurally sound. However, T8 does not test what a user can do, such as typing over the Bookings rows (see §5).

---

2. Comparison by dimension

| Dimension | Code-based | Low-code (Excel) | Confidence in the report's evidence |
|---|---|---|---|
| Correctness | 8/8. SC3 wording not met. Input outside yes/no not tested in the logic | 8/8 plus 1 known fail-open defect | Medium. Only one rule is triggered per test, no boundary cases, messages not compared |
| Maintainability | Text diffs and 133 tests (count claimed, no output shown) | One long nested IF with no names. Binary in git. `formulas.txt` can drift from the workbook | High that code is easier to maintain. The "harder in a month" statement is correctly labelled an impression |
| Portability | "Runs anywhere with Node" is not shown: no Node version, `engines` field or lockfile is mentioned. `<input type=time>` shows differently by locale (12-hour vs. 24-hour) | Tested only in Excel for Mac 16.100. Not tested in LibreOffice, Google Sheets or Excel for Windows. Text-to-time parsing may depend on locale | Low for both |
| Cost | Ongoing dependency patching (25 vulnerabilities). Hosting not addressed | Microsoft 365 licence per editor. Manual testing costs about 2× per run, and that repeats on every change | Low. One run of each, minutes too small to compare, order of builds not stated |
| Security | Real supply-chain exposure. The client controls trust inputs | Fail-open input. No integrity protection. Metadata leakage not fully checked. CSV injection not considered | Medium. See §5 |

---

3. Unsupported assumptions

1. **"Excel data validation enforces yes/no."** The report itself disproves this. Data validation applies only to typing in the UI. Paste, scripts, fill-down and macros bypass it, and so does a disabled error alert. The formula must fail closed, not rely on the dropdown.
2. **"The code build cannot receive `maybe` because the select allows only yes and no."** This is the same assumption, made about the browser instead. DevTools, a changed `<option>`, or a direct call to the logic function bypasses it. It was not tested.
3. **"abc could not be typed, therefore the input is safe."** This describes Chrome's number input. Firefox accepts letters in `type=number`, and every browser accepts `e`, so `1e2` and `1e3` are possible inputs. The validator must be tested with raw strings, separately from the browser control.
4. **"`now` and `roomBlocked` are inputs."** This is acceptable for a test harness, but the student is the one who sets them. In any deployment, a student could set the current time to 00:00 or unblock the room. The trust boundary is not stated in either build.
5. **"localhost only means permissions are ok."** This is true only for `npm run dev`. The production build and its hosting are not described, and the app has no authentication or authorisation at all.
6. **"The file is local and not shared, so permissions are ok" (Excel).** Being local controls who can reach the file. It does nothing for integrity: anyone who opens it can edit Bookings, `now` or the formulas. Sheet protection is not mentioned.
7. **"Microsoft patches Excel, so dependency risk is n/a."** The risk does not disappear. It moves to the platform vendor. The rating should be "not assessed" or "ok, version current as of <date>", with evidence.
8. **"0 defects" for the code build.** This holds only if defects exclude the 25 known vulnerabilities and the SC3 message gap. The report should define what a defect is.
9. **Timing as a cost signal.** n = 1, minutes in single digits, AI-assisted, and both builds were done by the same person. The second build benefits from the design work of the first, and the build order is not recorded.
10. **"133 tests" as review evidence.** No run output is shown, and it is unclear which tests correspond to T1–T8 or to the hostile inputs.

---

4. Risk register with verification evidence

| # | Risk | Build | Observable evidence to confirm or close it |
|---|---|---|---|
| R1 | Any `roomBlocked` value other than `yes` is treated as not blocked | Excel (confirmed) | Already observed: `maybe` gives `TRUE, available`. After the fix, `maybe`, `""`, `Yes` and `YES ` (trailing space) each return `invalid_time` or `room_blocked`, never `available`. The new formula text in `formulas.txt` shows an explicit `="no"` check |
| R2 | The same fail-open exists in the logic, hidden by the `<select>` | Code (unverified) | A unit test calling the check function with `roomBlocked: 'maybe'` and with `undefined`. Also a DevTools test: change an option's value to `maybe`, submit, and record the result card |
| R3 | Rule precedence differs between the builds | Both | A combined test, for example 08:00 + 0 min + blocked. Record the `reasonCode` in each build. They must match each other and an order written into the contract |
| R4 | Boundary errors | Both | Results for `start=09:00`, durations 1, 120 and 1.5, start 11:00 + 60, and 23:30 + 60, recorded in both builds |
| R5 | Excel converts the "text HH:MM" input to a time value, which breaks the parsing | Excel | The cell's format (Text vs. General) and the result of `=ISTEXT(start)` after typing `11:30`. Also T1 repeated after pasting `11:30` from another app |
| R6 | A vulnerable production dependency is shipped | Code (confirmed) | `npm ls ws` shows the path, likely through `@supabase/supabase-js` → realtime-js. Then remove the unused package, and `npm audit --omit=dev` should report 0 |
| R7 | Dev-server vulnerabilities (Vite) can be exploited | Code | The Vite version from `npm ls vite`, checked against the audit advisories. Confirm that `--host` is never used. Record whether the critical findings are in vite or esbuild, or only in unused tooling |
| R8 | Secrets elsewhere than `app/src` | Code | `git log -p --all \| grep -iE 'supabase\|key\|token\|secret'`. Also search `dist/` after `npm run build`, because `VITE_*` environment variables are embedded in the bundle. Also check the screenshots |
| R9 | The workbook leaks local paths and usernames | Excel | `unzip -p file.xlsx xl/workbook.xml \| grep -i absPath`, which shows the local directory path. Also `docProps/app.xml` and the `lastModifiedBy` field in `docProps/core.xml`. Checking only the author field is not enough |
| R10 | Users can tamper with bookings or formulas | Excel | Whether sheet or workbook protection is on (Review → Protect Sheet). Try overwriting B1's end cell and record whether Excel refuses. A hash of the Bookings range before and after a session |
| R11 | CSV export enables formula injection | Excel | Enter `=HYPERLINK("http://x","click")` or `=1+1` in `start`, export to CSV, and inspect the raw CSV text. Check whether the value is written unescaped |
| R12 | `formulas.txt` drifts from the workbook | Excel | The script that generates it, stored in the repo, and a check (CI or a pre-commit hook) that regenerates the file and diffs it |
| R13 | The workbook contains macros or other active content | Excel | The extension is `.xlsx` and `unzip -l` shows no `vbaProject.bin`. Also record what the "script" used to write `formulas.txt` was (VBA, Office Script or external) |
| R14 | The client controls `now` and `roomBlocked` | Both | For the prototype, a note in the contract that these are test inputs. For deployment, evidence that the server provides `now` and that only an administrator can set `roomBlocked` |
| R15 | Portability claims are untested | Both | Code: `node --version`, the `engines` field, a committed lockfile, and T1–T8 passing on a clean clone in a second environment. Excel: T1–T8 repeated in Excel for Windows or Excel for web, and LibreOffice Calc, with the formula functions used listed (for example `LET`, `TEXTSPLIT`, `XLOOKUP`) |
| R16 | The 133-test claim cannot be audited | Code | The `npm test` output with pass and fail counts and a commit hash. A mapping from T1–T8 and the hostile inputs to test names |

---

5. Suggested corrections to the report

1. **Make the defect a test.** Add T9: `roomBlocked = maybe` → expected `invalid_time`, applied to both builds. Low-code would then honestly score 8/9 until it is fixed.
2. **Change Excel's input-validation rating from "issue (security)" to also "FAIL (correctness)".** Fix it in the formula so it fails closed.
3. **Re-run the hostile inputs against the code build's logic, not only its UI.** Until then, change the code's DAST rating from `ok` to "UI ok, logic untested".
4. **Fix or remove the SC3 message gap in the code build,** and decide whether messages must be identical. SC1 and SC4 say "same message".
5. **Change dependency updates for Excel from `n/a` to an assessed rating,** with the date and the current version from Microsoft's release notes.
6. **Add sheet protection to the Excel build** and state the trust boundary for `now` and `roomBlocked` in both builds.
7. **Remove `@supabase/supabase-js`,** re-run `npm audit --omit=dev`, and record the result.
8. **Add the `absPath` metadata check and the CSV injection check** to the Secrets and Output handling rows.

None of the points above lead to "low-code is secure" or "code is secure". In this run, each build's main risk was different. Excel's came from trusting the platform's UI controls, and the code build's came from its dependency graph. Both builds share the same untested assumption that whoever enters the data can be trusted.
```

The answer came from a new Claude Code chat with no tools (claude -p in an empty folder), model Claude Opus 5.5. The only change: I removed the # signs at the start of the 10 heading lines, because they break the sections of this file.

### 9.3 Its claims, checked

**Label:** `confirmed`, `plausible` or `unsupported`.

| Claim (from the answer) | What I checked | Label |
| --- | --- | --- |
| R2: the code build has the same fail-open as Excel, hidden by the select | I ran checkAvailability(parseForm(...)) with roomBlocked = maybe in a short Vitest test (I deleted it after). The result was isAvailable true, available. So my ok for the code build in section 8 is only true for the page, not for the logic | confirmed |
| R6: the high ws vulnerability comes through the unused @supabase/supabase-js | npm ls ws shows @supabase/supabase-js 2.57.4, then @supabase/realtime-js 2.15.5, then ws 8.18.3. grep shows nothing in app/src imports supabase | confirmed |
| R9: the workbook leaks the local path, not only the author name | unzip -p lowcode/smart-campus-checker.xlsx xl/workbook.xml shows absPath url="/Users/hevilim/Developer/se-practice/week-12/lowcode/". So my Secrets row missed it | confirmed |
| R16: the 133 tests have no run output shown | Section 4.3 has the pasted npm test output with 133 passed, and the run of section 2.2 is there too. The answer only saw sections 3, 6, 7 and 8 | unsupported |
| R5: Excel may turn the text 11:30 into a time value after a paste | I did not paste from another app, the cells are formatted as text and T1 worked when a script set them | plausible |

### 9.4 My recommendation

**Recommended:** low-code

<!-- At least 40 words, citing your own numbers from §6, §7 and §8. Write below this line -->

For this small feature I recommend the low-code build. Both builds passed 8 of 8 cases and both took 4 minutes to build and repair. The Excel build has no packages, so it has 0 npm audit findings against 25 in the code build, and it needs no server and no Node. Its 1 open defect (maybe gave available) can be fixed in one formula, and the code build has the same problem in its logic. If the feature grows, the 133 tests and the git diff of the code build will matter more, and I would switch.

### 9.5 Checks I am keeping as FAIL or ERROR

Use the same IDs as `known_fails` in `submission.yml`. Write `none` if the run is clean.

| Check | Why it stays |
| --- | --- |
| none | |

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

Claude Code with Opus 5.5 built the code version and wrote the script that typed the Excel formulas. The first Excel run gave invalid_time for every case, because the script wrote to the wrong workbook and sent the duration as text. After that fix, T1 and T7 said "available 11:30-hh:mm", because TEXT with "hh:mm" depends on the Excel language. INT and MOD fixed it. In the code build the first card did not show isAvailable, so I asked for a second change. Then T1 to T8 passed on both sides. The comparison answer said the code logic also accepts roomBlocked = maybe. A small test showed it is true, so my ok in section 8 was only about the page. Its claim that the 133 tests have no output was unsupported, because section 4.3 has it.
