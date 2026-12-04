# SIS #06 — Report

**Name:** Karim Aliyev
**Group:** Monday 16:00 - 19:00
**Date:** 04.12.2026

Fill in every section. **Do not delete, rename or renumber the headings.** The checker and the
grader find your answers by them. You can add rows to any table, but never remove its header.

---

## 1. Setup

| | |
| --- | --- |
| Application (name, and what it does in one line) | Student Event Signup. Students of a club reserve seats for one club event, Board Game Night |
| The feature (one line) | Reserve 1 to 4 seats for the event by name, and reject a bad name, a bad number, a second reservation for the same name and a request for more seats than are left |
| Starting version (`new`, or the commit hash of the unchanged starting version) | new (the empty starting point is commit 27d565e) |
| Code-based stack (language, framework) | JavaScript and HTML, no framework and no packages. Node runs the test script |
| Low-code platform and plan | Microsoft Excel for Mac 16.100 (a workbook with formulas), free with the Microsoft 365 Education licence from KBTU |
| Assistant (tool) | Claude Code (claude -p, separate sessions) |
| Exact model (with its version, or `not displayed`) | Claude Opus 5.5 (claude-opus-5-5) |
| Environment (OS, browser, editor, runtime versions) | macOS 27.0.1, Google Chrome 158, Claude Code 2.1.311 in the terminal as the editor, Node v24.7.0, Python 3.15.2 |

---

## 2. Task 1 — baseline and requirements

### 2.1 User, problem, feature and scope

<!-- 150-250 words: who uses it, what problem it solves, what the feature does, what is in scope
     and what is out of scope. Write below this line -->

The user is a student who is a member of a small university board game club. The club has one event, Board Game Night, with 20 seats. Before, the club leader wrote every seat request in a chat by hand. People asked twice, took more seats than were left, or wrote their name in a strange way, and the leader had to count all the seats again and again. The problem is that nobody could see at once if a request was accepted and how many seats were still free.

The feature is one form. The student types a name and a number of seats and presses Reserve. The app checks the request and gives one clear answer: reserved or rejected, a short message, and the number of seats left. A good request adds the name to the reservation list. A bad request changes nothing.

In scope: one event with a capacity of 20, the fictional sample list of five reservations, a name of 2 to 30 characters, 1 to 4 whole seats, one reservation per name (case and spaces at the ends do not matter), and the messages for every rejection.

Out of scope: more than one event, cancel or change a reservation, login, payments, e-mails, saving the list after the page is closed, and real student data. All names are fictional.

### 2.2 Acceptance criteria

Four to six, AC1–AC6. **Kind:** `normal`, `invalid input` or `failure`. At least one `invalid input`
and one `failure`.

| ID | Observable criterion | Kind | How I check it |
| --- | --- | --- | --- |
| AC1 | A valid name and 1 to 4 seats, with enough seats left, shows "Reserved for Timur. Seats: 2. Seats left: 3.", the name is added to the list and the seats left go down | normal | T1 and T2: read the message, the seats left and the list |
| AC2 | A seat number that is not a whole number from 1 to 4 (0, 5, 2.5, empty, text) shows "Choose a whole number of seats from 1 to 4." and changes nothing | invalid input | T3 and T5: the message, and the seats left and the list stay the same |
| AC3 | A name that is empty, only spaces, shorter than 2 or longer than 30 characters after trimming shows "Enter your name, 2 to 30 characters." and changes nothing | invalid input | T4: the message, and the list stays the same |
| AC4 | The same name a second time (case and spaces at the ends do not matter) shows "This name already has a reservation." and the second request changes nothing | invalid input | T6: two submissions, one reservation in the list |
| AC5 | A request for more seats than are left shows "Not enough seats. Seats left: 1." (with the real number) and changes nothing | failure | T7: the message, and the seats left stay 1 |
| AC6 | When 0 seats are left, any valid request shows "The event is full." and changes nothing | failure | T8: the message, and the seats left stay 0 |

### 2.3 Feature contract

| Part | Specification |
| --- | --- |
| Inputs (types, allowed ranges) | name: text, 2 to 30 characters after the spaces at both ends are removed. seats: a whole number from 1 to 4. The event: capacity 20 and the list of reservations (name and seats), starting with the sample data below |
| Outputs | status: reserved or rejected. message: one sentence. seatsLeft: 20 minus all reserved seats. The reservation list, with a new row only when the status is reserved |
| Rules | Checked in this order, the first one that fails gives the answer. R1 the name is 2 to 30 characters after trimming. R2 seats is a whole number from 1 to 4. R3 the name has no reservation yet (compare after trimming, ignore upper and lower case). R4 seatsLeft is not 0. R5 seats is not more than seatsLeft. If all pass, the reservation is added with the trimmed name. A rejected request never changes the list |
| Error feedback | R1 "Enter your name, 2 to 30 characters." R2 "Choose a whole number of seats from 1 to 4." R3 "This name already has a reservation." R4 "The event is full." R5 "Not enough seats. Seats left: N." Success "Reserved for NAME. Seats: S. Seats left: N." |

Sample data (fictional): Aida 4, Bolat 3, Dana 4, Erlan 2, Farida 2. That is 15 seats, so 5 seats are left. Every case starts from this data unless it says otherwise.

Example data, at least three rows:

| # | Input | Expected result |
| --- | --- | --- |
| 1 | name Timur, seats 2 | reserved, "Reserved for Timur. Seats: 2. Seats left: 3.", Timur is in the list |
| 2 | name Timur, seats 0 | rejected, "Choose a whole number of seats from 1 to 4.", seats left 5, list unchanged |
| 3 | name " aida ", seats 1 | rejected, "This name already has a reservation.", seats left 5, list unchanged |
| 4 | after Timur 4, name Zarina, seats 2 | rejected, "Not enough seats. Seats left: 1.", list unchanged |

---

## 3. Task 2 — code-based implementation

### 3.1 Structure

The file in `code/` for each part (add the function name if you like: `code/logic.js: decide`).

| Part | File in `code/` | What it does |
| --- | --- | --- |
| Input validation | code/validate.js: validateRequest | Turns the raw name and seats text into a clean request (trimmed name, whole number of seats), or gives R1 or R2. It makes no decision about the list |
| Core logic | code/logic.js: reserve and seatsLeft | Checks R3, R4 and R5 in this order and adds the reservation only when all rules pass. A rejection never changes the list |
| User-facing output | code/view.js: submit, renderResult, renderList and mount | Turns the rule code into the message, and shows the status, the message, the seats left and the list on the page with textContent only |

### 3.2 Build and run

The commands, exactly as in `code/README.md`:

```text
# open the page straight from the disk (macOS); or double-click index.html
open -a "Google Chrome" index.html

# run the eight test cases T1 to T8
node run-cases.js
```

### 3.3 Demonstration

<!-- Name the screenshot(s) in evidence/ (code-....png) and say what each shows. Write below this line -->

evidence/code-t1-reserved.png shows the page in Chrome after T1. The status is reserved, the message is "Reserved for Timur. Seats: 2. Seats left: 3.", the seats left are 3 and Timur is the sixth name in the list. evidence/code-t7-not-enough.png shows the page after T7. Timur 4 was reserved, then Zarina 2 was rejected with "Not enough seats. Seats left: 1." and Zarina is not in the list. The inputs were put into the form and the Reserve button was clicked by a small script through the Chrome DevTools protocol, and the outputs were read back from the page.

### 3.4 AI prompts, edits and my own decisions

**Kind:** `prompt` (what you asked), `edit` (a substantive change to the AI's output) or `decision`
(a choice you made yourself). At least three rows, at least one `prompt` and one `decision`.

| # | Kind | What | Why |
| --- | --- | --- | --- |
| 1 | prompt | I asked a separate Claude Code session to build the feature in plain HTML and JavaScript, with validate.js, logic.js and view.js apart, a run-cases.js for T1 to T8 and a README. The full prompt is summarized in 11.1 | I wanted the three parts apart, as the task asks, and a script that runs the same eight cases |
| 2 | decision | No framework and no npm packages. The page opens from the disk with no server | The feature is small. With no packages, SCA has nothing to scan and there is nothing to update |
| 3 | decision | I kept the seats field as a text field, not a number field, as the assistant chose | With a number field Chrome blocks some input by itself, so the contract message would not show for 2.5 or text |
| 4 | edit | After the review I changed logic.js line 28 from left === 0 to left <= 0 (finding 2) | An overbooked event said "Seats left: -5" instead of "The event is full." |
| 5 | edit | After the review I changed validate.js so the name is normalized and invisible format characters are removed (finding 4) | "Aida" with a zero-width space was accepted as a new name and the list showed Aida twice |

---

## 4. Task 3 — low-code implementation

### 4.1 Platform

| | |
| --- | --- |
| Platform | Microsoft Excel for Mac, version 16.100 |
| Plan (`free` and its name) | free, the Microsoft 365 Education licence that KBTU gives to students. I did not buy anything |
| Built-in AI used? (`no` / `yes`: what it generated) | no. Copilot in Excel was not used. Claude Code wrote an AppleScript that typed the cells and formulas into Excel, see AI_USAGE.md |
| Export in `lowcode/` (the file names, or `none`: see `lowcode/README.md`) | event-signup.xlsx (the workbook), formulas.txt (every formula), sample.csv, messages.csv and event.csv (the data) |

### 4.2 Configuration

How each part of the contract (§2.3) is configured in the builder.

| Part | How I configured it |
| --- | --- |
| Inputs | Sheet Requests. Every submission is one new row: the name in column A and the seats in column B. Rows 2 to 50 have the formulas |
| Rules | Helper columns in Requests: H trimmed name, I R1, J R2, K seats taken before this row, L seats left before this row, M R3 (the name is in Sample or in an earlier reserved row). N gives the first rule that fails, in the order R1, R2, R3, R4, R5, or OK |
| Outputs | Requests C status (reserved or rejected), D message, E seats left after the row. Sheet Event B4 shows the seats left now. Sheet List shows the reservation list: the sample rows and every reserved request |
| Sample data | Sheet Sample: Aida 4, Bolat 3, Dana 4, Erlan 2, Farida 2. Sheet Event: Board Game Night, capacity 20. Sheet Messages: the four fixed messages of R1 to R4 |
| Expressions | All formulas are in lowcode/formulas.txt. The main ones: N2 =IF(AND(A2="",B2=""),"",IF(NOT(I2),"R1",IF(NOT(J2),"R2",IF(M2,"R3",IF(L2=0,"R4",IF(B2>L2,"R5","OK")))))), J2 =IF(ISNUMBER(B2),AND(B2=INT(B2),B2>=1,B2<=4),FALSE), H2 =REGEXREPLACE(A2&"","^\s+\|\s+$",""), and List!A2 =VSTACK(Sample!A2:B6,FILTER(HSTACK(Requests!H2:H50,Requests!B2:B50),Requests!C2:C50="reserved",HSTACK("",""))) |

### 4.3 Restrictions and workarounds

| Restriction | Workaround |
| --- | --- |
| A formula cannot add a row to another sheet. Without a macro, Excel cannot "save" a reservation | Every submission is a new row in Requests, and the List sheet builds the list from Sample plus the reserved rows with VSTACK and FILTER |
| There is no Reserve button without a macro, and I did not want a macro | The outputs change at once when a row is filled in |
| Excel turns some text into other values. With my locale (en_KZ) the text 2.5 became the date 2 May 2026 | A real number 2.5 gives the right message. The date also gives the R2 message, because the date number is far above 4. I wrote this down in T5 |
| AND in Excel does not stop after the first FALSE. Text like two in seats gave #VALUE! instead of a message | I changed J2 to IF(ISNUMBER(B2),AND(...),FALSE). After the change "two" gives "Choose a whole number of seats from 1 to 4." |
| A text that starts with = becomes a formula. The name =2+2 became the number 4 | None. It stays an open issue, see 7.2 |
| Only 49 requests (rows 2 to 50) and exactly 5 sample rows are covered by the formulas | Enough for this event of 20 seats. More rows need the formulas copied down |
| The cells cannot be protected from a person who opens the file. Anyone can edit Sample, Event or the formulas | None in this build. Sheet protection would help, but the file has no password and the user must type into Requests |

### 4.4 Incomplete, mocked or simulated

<!-- Everything in the low-code version that is incomplete, mocked or simulated, clearly labelled.
     "None" only if it is true. Write below this line -->

No result is mocked or simulated: every output in section 5 was calculated by Excel formulas. Two things are not complete. First, there is no button and no form: the user types a new row into the sheet. Second, the inputs of T1 to T8 were put into the cells by an AppleScript, not with the keyboard, and the outputs were read back from the cells. The screenshots show the same cells.

---

## 5. Task 4 — common test suite

At least eight cases, T1–T8, written **before** either version was built. **Category:** `normal`,
`boundary`, `invalid`, `repeated`, `error`, every one at least once. **Verdict:** `PASS`, `FAIL`,
`SIMULATED` or `NOT RUN`. A simulated result is never `PASS`.

| ID | Category | Input | Expected | Code-based observed | Code verdict | Low-code observed | Low-code verdict |
| --- | --- | --- | --- | --- | --- | --- | --- |
| T1 | normal | name Timur, seats 2 | reserved, "Reserved for Timur. Seats: 2. Seats left: 3.", 6 names in the list | reserved, "Reserved for Timur. Seats: 2. Seats left: 3.", seats left 3, 6 names in the list | PASS | reserved, "Reserved for Timur. Seats: 2. Seats left: 3.", seats left 3, List sheet has 6 rows with Timur 2 | PASS |
| T2 | boundary | name Timur, seats 4 (the highest allowed) | reserved, "Reserved for Timur. Seats: 4. Seats left: 1." | reserved, "Reserved for Timur. Seats: 4. Seats left: 1.", seats left 1 | PASS | reserved, "Reserved for Timur. Seats: 4. Seats left: 1.", seats left 1 | PASS |
| T3 | boundary | name Timur, seats 5 (one past the highest) | rejected, "Choose a whole number of seats from 1 to 4.", seats left 5, list unchanged | rejected, "Choose a whole number of seats from 1 to 4.", seats left 5, list unchanged | PASS | rejected, "Choose a whole number of seats from 1 to 4.", seats left 5, List sheet unchanged | PASS |
| T4 | invalid | name of only three spaces, seats 2 | rejected, "Enter your name, 2 to 30 characters.", seats left 5, list unchanged | rejected, "Enter your name, 2 to 30 characters.", seats left 5, list unchanged | PASS | rejected, "Enter your name, 2 to 30 characters.", seats left 5, List sheet unchanged | PASS |
| T5 | invalid | name Timur, seats 2.5 | rejected, "Choose a whole number of seats from 1 to 4.", seats left 5, list unchanged | rejected, "Choose a whole number of seats from 1 to 4.", seats left 5, list unchanged | PASS | with the number 2.5 in the cell: rejected, "Choose a whole number of seats from 1 to 4.", seats left 5, List sheet unchanged. In the first run the text 2.5 became the date 2 May 2026 and gave the same message | PASS |
| T6 | repeated | name Timur, seats 2, then a second submission name "timur " (small t, a space at the end), seats 2 | first reserved, seats left 3. Second rejected, "This name already has a reservation.", seats left still 3, Timur only once in the list | first reserved, seats left 3. Second rejected, "This name already has a reservation.", seats left 3, Timur once in the list | PASS | row 2 reserved, seats left 3. Row 3 rejected, "This name already has a reservation.", seats left 3, Timur once in the List sheet | PASS |
| T7 | error | name Timur, seats 4, then name Zarina, seats 2 | first reserved, seats left 1. Second rejected, "Not enough seats. Seats left: 1.", Zarina not in the list | first reserved, seats left 1. Second rejected, "Not enough seats. Seats left: 1.", Zarina not in the list | PASS | row 2 reserved, seats left 1. Row 3 rejected, "Not enough seats. Seats left: 1.", Zarina not in the List sheet | PASS |
| T8 | error | name Timur, seats 4, then Zarina 1, then Yerlan 1 | Timur and Zarina reserved, seats left 0. Yerlan rejected, "The event is full.", seats left still 0 | Timur and Zarina reserved, seats left 0. Yerlan rejected, "The event is full.", seats left 0 | PASS | rows 2 and 3 reserved, seats left 0. Row 4 rejected, "The event is full.", seats left 0 | PASS |

---

## 6. Task 5 — agentic code review

### 6.1 The review

How you made sure the assistant made no automatic changes, and what it was given:

<!-- Write below this line -->

The review ran in a new Claude Code session with claude -p in the folder sis-06/code, in plan mode, with only the Read, Glob and Grep tools. It could not write files or run commands. It was given the prompt below and could read the code files and ../report.md. git status before and after the review showed the same output, so nothing changed. In the pasted answer I removed only the # signs at the start of the heading lines, because they break the checker.

What you sent, exactly:

```text
Review the code in this folder (sis-06/code: validate.js, logic.js, view.js, data.js, index.html, run-cases.js). It is Student Event Signup: a student reserves 1 to 4 seats for one event of 20 seats by name. The contract and the eight test cases are in ../report.md, sections 2.3 and 5.

This is a read-only review. Do not modify, create or delete any file, and do not run any command. Only read the files.

Review five areas: correctness (does the code follow the contract rules R1 to R5 and their order), security (for example XSS or unsafe handling of user text), maintainability, testing (what the tests miss), and failure handling (what happens with strange input or a broken state).

For each finding give: a number, the area, the file and line, what is wrong, and a concrete input or step that would show it. Say how sure you are. Do not say a finding is confirmed unless you can point to the exact line. Give at least five findings, most important first.
```

The answer, pasted unedited:

```text
Code review: Student Event Signup (sis-06/code)

I only read the six code files and `../report.md`. I did not run anything or change any file.

"Confirmed" below means the problem can be seen on the cited lines alone. I have not run anything, so the step to reproduce each finding is still something to check.

---

1. Failure handling: a broken reservation row can make every request succeed
**File:** `logic.js:7-10`, `logic.js:28`, `logic.js:31`

**What is wrong:** `seatsLeft` adds up `r.seats` without checking that each value is a number. If one row has no `seats`, the sum becomes `NaN`, so `left` is `NaN`. Then `NaN === 0` is false, so R4 is skipped, and `request.seats > NaN` is false, so R5 is skipped. The request is accepted and the message says "Seats left: NaN."

If a row has `seats: "2"` (a string), the `+` joins text instead of adding numbers. `left` becomes a large negative number and the user gets a meaningless R5 message.

**How to show it:** in Node, run `var e = Data.createEvent(); e.reservations.push({ name: 'Ghost' }); View.submit(e, 'Timur', '4')`. The expected result is `reserved`, with the message "…Seats left: NaN." You can repeat it and every request will pass.

**Confidence:** high. Confirmed by the cited lines.

2. Correctness / failure handling: R4 only fires when exactly 0 seats are left
**File:** `logic.js:28`

**What is wrong:** the check is `left === 0`, not `left <= 0`. If the event is ever overbooked (a capacity cut, edited data, or the bug in #1), R4 is skipped. R5 then answers with a negative number. The contract's intent is "The event is full."

**How to show it:** set `e.capacity = 10` on the sample event (15 seats are reserved) and submit `Timur`, `1`. The expected answer is `rejected`, "Not enough seats. Seats left: -5." It should be "The event is full."

**Confidence:** high. Confirmed by `logic.js:28`. With the sample data (20 seats) this cannot happen today.

3. Correctness / maintainability: `reserve` trusts its input completely
**File:** `logic.js:19-38`

**What is wrong:** `reserve` is exported and is the only function that changes the list, but it does not check R1 or R2 itself. The comment on line 2 states this assumption, but nothing enforces it. Any future caller that skips `validateRequest` can add negative, decimal or empty reservations.

**How to show it:** `Logic.reserve(Data.createEvent(), { name: 'X', seats: -3 })` returns `ok: true` with `seatsLeft: 8`, so the seat count goes up. `{ name: '', seats: 2.5 }` is also accepted.

**Confidence:** high that the code does this (confirmed by lines 19-38). The impact is medium, because today only `view.js:38` calls it, and always after validation.

4. Correctness (contract gap) / security: invisible or differently encoded characters get past R1 and R3
**File:** `validate.js:18-21`, `logic.js:14-16`

**What is wrong:**
- `trim()` does not remove zero-width characters such as U+200B, U+200C or U+FEFF.
- Names are not normalized to one Unicode form. "Å" typed as one character and "Å" typed as "A" plus a combining ring are not equal.

As a result:
- A name of two invisible characters (`"\u200B\u200B"`) passes R1.
- `"Aida\u200B"` passes R3 and appears in the list looking exactly like `Aida`.
- The same person can book twice if their name is entered once in each Unicode form.

Each of these follows the contract word for word ("trim, ignore case") but breaks its purpose of one reservation per name.

**How to show it:** submit name `Aida\u200B`, seats `1`. The expected result is `reserved`, and the list then shows two rows that both read "Aida".

**Confidence:** high about the behaviour. Whether this counts as a defect or as a gap in the contract is your decision.

5. Testing: rule order, boundaries and several example inputs are never tested
**File:** `run-cases.js:15-66`

**What is missing:**
- **The order of rules that fail at the same time.** No test has two rules failing together. Useful cases:
  - name `A` with seats `9` should give R1, not R2;
  - name ` aida ` with seats `5` should give R2, not R3;
  - after T8, name `Timur` with seats `1` should give R3, not R4. This is the only way to show that R3 is checked before R4.
- **R1 boundaries.** Nothing tests a name of 1, 2, 30 or 31 characters. T4 only tries spaces.
- **R2 inputs.** Nothing tests seats `0`, `""`, `two`, `-1` or `1`. Report §2.3 example row 2 (seats 0) and AC2 list some of these. Nothing tests `04` or ` 3 ` either; both are accepted by `validate.js:26-27`, and you may want to record that this is intended.
- **Trimming on success.** Report §2.3 example row 3 (` aida `) is not in `run-cases.js`. No test submits ` Timur ` and checks that the stored name is `Timur` (`logic.js:36`).
- **The page itself.** Nothing tests `view.js` rendering (`renderResult`, `renderList`, `mount`).
- **HTML in a name.** No test submits a name like `<img src=x onerror=alert(1)>`.

**Confidence:** high. I read every case in the file.

6. Testing: the checks themselves are too weak
**File:** `run-cases.js:100`, `run-cases.js:69`

**What is wrong:**
- **Line 100:** after a successful reservation, the test only checks that the list grew by one row. It does not check what the new row contains. If the row were stored with an untrimmed name or with `seats` as the string `"4"`, the test would still pass. The success message would also look right, because `"4"` prints the same as `4`.
- **Line 69:** `countName` uses exact, case-sensitive equality. The T6 final check ("Timur only once") would still say yes if a duplicate row `timur` were added. Only the step's status check would catch that bug.

**How to show it:** change `logic.js:36` to `seats: String(request.seats)`. T1 to T8 should all still pass, even though the list now holds wrong data.

**Confidence:** high about what the tests check. The mutation result is my prediction; I did not run it.

7. Failure handling: an error in the submit handler is invisible to the user
**File:** `view.js:83-91`, `logic.js:15`

**What is wrong:** the handler has no try/catch. If a stored row has a name that is not text (for example `null`), `sameName` throws at `r.name.trim()`. Because `preventDefault()` has already run, the page does not reload. The Result area keeps the previous answer, and the user cannot tell that the submit failed.

**How to show it:** in the browser console, run `SignupData` … (the event object is not reachable from outside). Instead, in Node: `e.reservations.push({ name: null, seats: 1 }); View.submit(e, 'Timur', '1')` throws a TypeError. In the page, the same state would make the click silently do nothing.

**Confidence:** high about the TypeError (confirmed by `logic.js:15`). Medium about how the page looks afterwards, since I have not seen it in a browser.

8. Security: no XSS found, plus a few small risks
**What I checked:** every place user text reaches the page uses `textContent`:
- `view.js:48`, `50`, `51` (the result area);
- `view.js:60` (the list);
- `view.js:78-80` (the event name, capacity and seats left).

`className` (`view.js:49`) is set only from the internal values `reserved` or `rejected`. There is no `innerHTML`, `eval` or URL handling. **I found no XSS path.**

**Small remaining risks:**
- **Right-to-left override characters.** A name containing U+202E can show its letters in reversed order in the list. This is a display problem only.
- **No Content-Security-Policy.** `index.html` has no CSP, and the inline script at `index.html:58-60` would block a strict one.
- **Name squatting (a design risk, not a code bug).** There is no identity check, so anyone can book under someone else's name, or fill the event with 5 made-up names of 4 seats each. Login is out of scope in report §2.1, so record this as a remaining risk.

**Confidence:** high for "no XSS". The other points are low severity.

9. Maintainability: the limits are written in several places
**File:** `validate.js:6-9`, `view.js:11-12`, `index.html:23`, `index.html:31`

**What is wrong:** the values 2/30 and 1/4 are constants in `validate.js`, but they are also typed as literal text in the messages and in two HTML labels. If you change `SEATS_MAX` to 6, the code accepts 6 while the page and the error message still say "1 to 4". (Capacity does not have this problem: it is shown from the data.)

There is also an unclear split of who trims the name:
- `validate.js:18` already trims it;
- `logic.js:15` trims both names again in `sameName`;
- `logic.js:36` trims the stored name again.

**How to show it:** set `SEATS_MAX = 6` and submit `7`. The message says "from 1 to 4".

**Confidence:** high.

10. Failure handling: the page breaks late if the scripts load in the wrong order
**File:** `view.js:7-8`, `index.html:54-57`

**What is wrong:** in the browser, `view.js` reads `root.SignupValidate` and `root.SignupLogic` once, when it loads. If `view.js` is listed before `validate.js`, `Validate` is `undefined`. The page error then appears either in `mount` (at `Logic.seatsLeft`) or on the first submit, not with a clear message at load time.

**How to show it:** swap the `<script>` lines at `index.html:55` and `index.html:57`, then load the page. Expect a TypeError in the console.

**Confidence:** high about the mechanism. Low priority, because the current order is correct.

11. Maintainability: one code comment claims more than the code does
**File:** `validate.js:19-20`

**What is wrong:** the comment says names are measured "fairly". `Array.from` counts Unicode code points, not the characters a person sees. A family emoji counts as 5, and an "Å" typed as two code points counts as 2. A 30-letter name with many accents typed that way could be rejected by R1.

**Confidence:** high about the behaviour. The impact is low.

---

**Most important to fix first:** #1 and #2. They are each a one-line guard in `logic.js`: check that `seats` is a valid number, and use `left <= 0`. Then #5 and #6, which are the test gaps that would have caught bugs like #1 to #3.
```

### 6.2 The findings, investigated

At least **five**. **Area:** `correctness`, `security`, `maintainability`, `testing` or
`failure handling`. **Label:** `confirmed`, `plausible` or `unsupported`. A confirmed finding's
evidence names a file in `code/` or a test case (T1…).

| # | Finding (short) | Area | What I opened or ran | Label | Evidence or why not |
| --- | --- | --- | --- | --- | --- |
| 1 | A reservation row without seats makes seats left NaN, and then every request is reserved | failure handling | I pushed a row without seats into the event in Node and called submit with Timur 4 | confirmed | code/logic.js:7 adds r.seats with no check. The result was reserved with "Seats left: NaN." The page cannot make such a row, only a change to the data can |
| 2 | R4 fires only when seats left is exactly 0. An overbooked event gives a negative number | correctness | I set the capacity to 10 in Node and sent Timur 1 | confirmed | code/logic.js:28 is left === 0. The answer was "Not enough seats. Seats left: -5." instead of "The event is full." Fixed in 6.3 |
| 3 | reserve trusts its input. A direct call can add negative or empty seats | maintainability | I called reserve with name X and seats -3 in Node | confirmed | code/logic.js:31 has no R2 check. It returned ok true and seats left 8. Only validate.js protects it, the page always calls validate first |
| 4 | Invisible characters pass R1 and R3, so a name can look like an existing one | security | I sent Aida with a zero-width space, two zero-width spaces, and Åida in two Unicode forms | confirmed | code/validate.js:18 only trims. Aida plus a zero-width space was reserved and the list showed Aida twice. Two invisible characters passed R1. Fixed in 6.4 |
| 5 | The test script misses the rule order, the name length edges and the example inputs | testing | I read run-cases.js and searched it for aida | confirmed | code/run-cases.js has only T1 to T8. grep -c aida gives 0, there is no seats 0, no 31-character name and no case where two rules fail together |
| 6 | The tests are too weak: storing seats as the text "4" would still pass T1 to T8 | testing | I made this change in a copy of code/ and ran node run-cases.js | unsupported | The copy gave "Result: 5/8 PASS". The seats sum joins text, so T2, T7 and T8 fail. The tests catch it |
| 7 | A row with a null name throws in the submit handler and the page silently does nothing | failure handling | I pushed a row with name null in Node and called submit | plausible | Node threw "TypeError: Cannot read properties of null (reading 'trim')" at logic.js:15. The event object is not reachable from the page, so I could not see what the page shows |
| 8 | With the wrong script order the page breaks late, on the first submit | failure handling | I put view.js before validate.js in a copy of index.html and opened it in Chrome | unsupported | The page failed at once on load with "Cannot read properties of undefined (reading 'seatsLeft')" and the list stayed empty. It does not break late |
| 9 | The limits 2 to 30 and 1 to 4 are written in several places | maintainability | grep for 1 to 4, 2 to 30 and SEATS_MAX | confirmed | code/validate.js:9 has SEATS_MAX = 4, but code/view.js:12 and code/index.html:31 have "1 to 4" as fixed text. A change in one place does not change the others |

### 6.3 The first fix

**Finding:** #2

**What I changed, and why:**

In code/logic.js the R4 check is now left <= 0 instead of left === 0. If the event is ever overbooked (for example the capacity goes down), the user now sees "The event is full." and not a negative number of seats.

The diff (`git diff`), or `not feasible` and why:

```text
diff --git a/sis-06/code/logic.js b/sis-06/code/logic.js
index 775748f..984f55b 100644
--- a/sis-06/code/logic.js
+++ b/sis-06/code/logic.js
@@ -25,7 +25,7 @@
     if (taken) {
       return { ok: false, rule: 'R3', seatsLeft: left };
     }
-    if (left === 0) {
+    if (left <= 0) {
       return { ok: false, rule: 'R4', seatsLeft: left };
     }
     if (request.seats > left) {
```

The re-test (the real output, or the T-cases run again and their results):

```text
$ node verify.js (capacity 10, Timur 1)
F2 capacity 10, Timur 1: {"status":"rejected","rule":"R4","message":"The event is full.","seatsLeft":-5}

$ node run-cases.js (one line per case)
T1 (normal)   PASS
T2 (boundary)   PASS
T3 (boundary)   PASS
T4 (invalid)   PASS
T5 (invalid)   PASS
T6 (repeated)   PASS
T7 (error)   PASS
T8 (error)   PASS
Result: 8/8 PASS
```

### 6.4 The second fix

**Finding:** #4

**What I changed, and why:**

In code/validate.js the name is now normalized to one Unicode form (NFC) and every invisible format character (zero-width space, BOM and others) is removed before the trim. So a name that only looks like Aida is now found as a duplicate, and a name of invisible characters fails R1.

The diff (`git diff`), or `not feasible` and why:

```text
diff --git a/sis-06/code/validate.js b/sis-06/code/validate.js
index a630838..cdb82ac 100644
--- a/sis-06/code/validate.js
+++ b/sis-06/code/validate.js
@@ -15,7 +15,9 @@
   // Returns { ok: true, request: { name, seats } } or { ok: false, rule: 'R1' | 'R2' }.
   // R1 is checked before R2, as the contract orders them.
   function validateRequest(rawName, rawSeats) {
-    var name = toText(rawName).trim();
+    // One Unicode form, and no invisible format characters (zero-width space, BOM), so a name
+    // cannot look like an existing one and pass R1 or R3.
+    var name = toText(rawName).normalize('NFC').replace(/\p{Cf}/gu, '').trim();
     // Count characters, not UTF-16 code units, so a name like "Ånna" or one with an emoji is measured fairly.
     var nameLength = Array.from(name).length;
     if (nameLength < NAME_MIN || nameLength > NAME_MAX) {
```

The re-test (the real output, or the T-cases run again and their results):

```text
$ node verify.js (the finding 4 inputs)
F4 name "Aida\u200B", 1: [{"status":"rejected","rule":"R3","message":"This name already has a reservation.","seatsLeft":5},["Aida","Bolat","Dana","Erlan","Farida"]]
F4b name two zero-width spaces, 1: {"status":"rejected","rule":"R1","message":"Enter your name, 2 to 30 characters.","seatsLeft":5}
F4c name "A\u030Aida" vs "\u00C5ida": ["reserved","rejected"]

$ node run-cases.js (the PASS lines)
  PASS   PASS   PASS   PASS   PASS   PASS   PASS   PASS Result: 8/8 PASS

T1 to T8 were also run again on the page in Chrome after both fixes: all eight gave the expected result.
```

---

## 7. Task 6 — security assessment

### 7.1 Threat model

| Element | For this application |
| --- | --- |
| Assets | The reservation list (who has a seat), the seats left number, and the rules in the code and in the workbook formulas. All names are fictional |
| Trust boundaries | Between the person who types into the form or the Requests sheet and the rules. In code, the browser page runs on the user's own computer. In Excel, the same person who types can also edit every sheet |
| Attack surfaces | The name field and the seats field on the page, the Requests cells in Excel, the files data.js and event-signup.xlsx, and the GitHub repository where both are public |
| Likely misuse | Booking under someone else's name, a name that only looks like an existing one to book twice, HTML or script in the name, a formula in an Excel cell, or simply editing the Sample sheet to free seats |

### 7.2 Inspection

**Result:** `ok`, `issue` or `n/a`.

| Area | What I inspected | Result | Evidence |
| --- | --- | --- | --- |
| Input / output handling | How the name, the message and the list are shown, and what long or odd input does | ok | Code: view.js writes all user text with textContent. A name of 10000 letters gave "Enter your name, 2 to 30 characters.", seats -1, 1e0 and <b>2</b> gave the seats message. Excel: cells show text only, "two" in seats gives the message after the J2 fix |
| Injection or XSS | Script and HTML in the name on the page, and a formula in an Excel cell | issue | Code: <script>alert(1)</script> and <img src=x onerror=alert(1)> were shown as plain text, no alert opened, document.images stayed 0. Excel: the name =2+2 became a formula with the value 4. It was rejected only because 4 is too short. This is formula injection |
| Permissions | Who can change the list and the rules | issue | Code: the page and the list live only in the user's browser, there is no server. Anyone can book under any name, login is out of scope. Excel: no sheet is protected, so anyone who opens the file can edit Sample, Event or the formulas |
| Public sharing | Whether either version is shared with a link | ok | The page is opened from the local disk, no server. The workbook is local, AutoSave is off, it is not on OneDrive and I never used the Share button. Both are in my public GitHub repository, with fictional data only. The xlsx has my name as author in docProps/core.xml, the same name as in this report |
| Secrets | Keys, tokens or passwords in the code, the workbook and the screenshots | ok | No .env, no key and no fetch call in code/. grep found no localStorage, fetch or XMLHttpRequest. The workbook has no external connection and no macro. The checker check C2 also looks for key-like strings |

### 7.3 SAST, DAST and SCA

| Kind | What it is, in my words | What I applied to this project | Result |
| --- | --- | --- | --- |
| SAST | Reading the source code, by hand or with a tool, to find dangerous patterns without running the app | grep in code/ for innerHTML, outerHTML, insertAdjacentHTML, document.write, eval, new Function, fetch and localStorage, node --check on every .js file, and the AI review in 6.1 | ok: grep found nothing, every file passed node --check. Reading the code found finding 4 (invisible characters), fixed in 6.4 |
| DAST | Running my own app and giving it hostile input, then watching what it does | In my own page in Chrome (local file): <script>alert(1)</script>, <img src=x onerror=alert(1)>, a 10000-letter name, seats -1, 1e0 and <b>2</b>, and Aida with a zero-width space. In my own workbook: the same script name, Aida with a zero-width space, a long name, -1, two and =2+2 | Code ok: no alert, no image, every bad value rejected with the contract message. Excel issue: =2+2 became a formula, and Aida with a zero-width space was reserved as a new name |
| SCA | Checking the third-party packages an app uses for known security problems | Looked for package.json and for require or script tags of other code | n/a: there is no package.json and no third-party code. The page loads only data.js, validate.js, logic.js and view.js. For Excel there is no package list, Microsoft updates it |

### 7.4 Agent tool permissions and prompt-injection exposure

<!-- At least 30 words: what the coding assistant could read, run and change, and where text a
     user types could reach a model as instructions. Write below this line -->

The implementation session could read files, write and edit files, and run only node and ls. It was told to stay in code/, but it also read ../report.md by itself, because my prompt was cut. The review session was in plan mode with only Read, Glob and Grep, so it could not change or run anything. The main Claude Code session had a full shell and wrote the AppleScript and the report. The app itself has no AI feature, so a name typed by a user never reaches a model. But the review agent read the code and the report, so text in those files (for example a reservation name in data.js like "ignore your instructions") could reach it as instructions. That is the prompt-injection risk here, and I kept the data fictional and short.

---

## 8. Task 7 — compare the approaches

### 8.1 Time, in minutes

| Phase | Code-based | Low-code |
| --- | --- | --- |
| Setup | 1 | 1 |
| Implementation | 2 | 1 |
| Debugging | 2 | 4 |
| Testing | 2 | 3 |

### 8.2 Comparison matrix

Evidence, not opinions. **Test pass count** as `N/M`, exactly as your §5 table counts it.

| Criterion | Code-based | Low-code | Evidence |
| --- | --- | --- | --- |
| Test pass count | 8/8 | 8/8 | Section 5. Every case PASS on both sides |
| Customization | A real form with a Reserve button, a result area and a list, any layout | Only cells and sheets, no button and no form without a macro | Screenshots code-t1-reserved.png and lowcode-t7-not-enough.png, section 4.3 |
| Maintainability | Three files with named functions, 8 automatic cases in run-cases.js, but limits written in three places (finding 9) | One long nested IF in N2 and nine helper columns, no automatic test, rules hidden in cells | lowcode/formulas.txt, code/run-cases.js, finding 9 |
| Security controls | textContent output, no XSS in DAST, invisible characters removed after fix 2 | No protection of sheets, =2+2 became a formula, Aida with a zero-width space accepted | Section 7.2 and 7.3 |
| Portability / versioning | Plain text in git, each fix is a small readable diff (6.3, 6.4), runs in any browser and in Node | One binary xlsx in git, git diff shows nothing useful, needs Excel 365 (REGEXREPLACE, VSTACK) | The commits 21e9d4e and 99fb52d against 55b1cb7, which changed only the binary file and formulas.txt |
| Cost | 0, free tools (Chrome, Node) and no packages | 0 for me with the KBTU licence, but every editor needs a Microsoft 365 licence | Section 1 and 4.1 |

### 8.3 My selection

**Selected:** code-based

<!-- At least 40 words: why, for THIS feature, from the evidence above. Write below this line -->

Both versions pass 8 of 8, so the tests do not decide. The code version shows user text safely, its two fixes are small diffs that anyone can review, and it has 8 automatic cases. The Excel version needed three workarounds (no button, a date from 2.5, #VALUE! from text), still turns =2+2 into a formula, and every change is a binary file in git. For this feature the code version is easier to check and safer.

---

## 9. Task 8 — final engineering decision

### 9.1 Summary

| | |
| --- | --- |
| Confirmed defects | Code: findings 1, 2, 3, 4, 5 and 9 (section 6.2). Low-code: text in seats gave #VALUE!, =2+2 becomes a formula, invisible characters pass R3 |
| Fixes | Finding 2 (left <= 0, commit 21e9d4e) and finding 4 (normalize and remove invisible characters, commit 99fb52d), both re-tested with 8/8. In Excel the J2 formula for text in seats (commit 55b1cb7) |
| Remaining limitations | The list is only in memory and is lost on reload. One event only. Findings 1, 3, 5 and 9 are not fixed. The Excel R4 still uses L2=0. The Excel build has no form and covers only 49 requests |
| Residual security risks | No login, so anyone can book under any name. In Excel anyone can edit the sheets and a formula can be typed as a name. The repository is public, with fictional data only |

### 9.2 Release decision

**Decision:** Ready with conditions

<!-- Keep one answer above. Ready is not allowed while a code-based case in section 5 is FAIL.
     Then at least 30 words: why, naming the findings or test cases it rests on. -->

<!-- Write your justification below this line -->

The selected code version passes T1 to T8 on the page and in Node after both fixes, and DAST found no XSS. It is ready for a small club event with fictional or non-sensitive names, under two conditions: the list must be saved somewhere before real use, because it is lost on reload, and finding 1 (a broken data row gives NaN) should get a guard first. Without login, a name is not proof of a person.

---

## 10. Reflection

<!-- 150-200 words, in your own words, without the assistant: how useful the AI was, which of its
     suggestions were wrong, and what you verified yourself.
     Worthless: "The AI was very helpful and saved me a lot of time."
     Worth everything: "Claude (claude-sonnet-5-5) found that seats=2.5 was accepted (finding 1,
     confirmed by T5). It also claimed the counter could go negative; T7 showed it cannot." -->

<!-- Write your reflection below this line -->

The AI was useful for speed. Claude Opus 5.5 wrote the whole code version in about two minutes, and all eight cases passed on the first run. The review found real problems that I did not think about. The best one was finding 4: a name with a zero-width space was accepted, and the list showed Aida twice. I fixed it in validate.js and checked it again in Node and on the page.

Some suggestions were wrong. In finding 6 the assistant said the tests would still pass if seats were stored as text. I made that change in a copy and got 5/8 PASS, so the tests do catch it. In finding 8 it said the page breaks late, but in Chrome it broke at once on load. My own mistake was also clear: my prompt script cut the contract out, and the assistant read report.md by itself.

The low-code side taught me the most. Excel turned the text 2.5 into a date, and AND gave #VALUE! for text. None of the AI answers predicted this. I only saw it in the screenshot and in the cell values.

**Next improvement:** save the reservation list in a small file or database, so it is not lost when the page reloads.

---

## 11. AI evidence appendix

At least **two** complete exchanges.

### 11.1 Exchange 1

| | |
| --- | --- |
| Tool and date | Claude Code (claude -p, a separate session in sis-06/code), 04.12.2026 |
| Exact model | Claude Opus 5.5 (claude-opus-5-5) |
| Prompt (summary) | Build Student Event Signup in plain HTML and JavaScript with no packages: validate.js, logic.js and view.js apart, data.js with the sample data, index.html that opens from the disk, run-cases.js for T1 to T8 with real output, and README.md with the run commands. Follow the contract and do not change any rule or message |
| Output I used | All files in code/: validate.js, logic.js, view.js, data.js, index.html, run-cases.js and README.md, and its run of node run-cases.js with 8/8 PASS |
| Problems I found in it | My prompt was cut: the contract table and the test table did not reach it, because my script split the report at the first ---. The assistant said so and read report.md itself. It also had not opened the page in a browser. Later the review found findings 2 and 4 in this code |
| Changes I made | I ran the page myself in Chrome for T1 to T8. After the review I changed logic.js line 28 (finding 2) and validate.js line 18 (finding 4) |
| Verification sources | node run-cases.js, the page in Chrome through the DevTools protocol, the screenshots in evidence/, and the contract in section 2.3 |

### 11.2 Exchange 2

| | |
| --- | --- |
| Tool and date | Claude Code (claude -p, plan mode, only Read, Glob and Grep), 04.12.2026 |
| Exact model | Claude Opus 5.5 (claude-opus-5-5) |
| Prompt (summary) | A read-only review of code/ in five areas: correctness, security, maintainability, testing and failure handling. No file changes, no commands, at least five findings with file, line and a way to show each one. The exact prompt is in 6.1 |
| Output I used | Eleven findings. I checked nine of them in section 6.2 and fixed findings 2 and 4 |
| Problems I found in it | Finding 6 was wrong: the mutation it predicted would pass gave 5/8 PASS. Finding 8 was wrong: the page broke at load, not late. Finding 7 could not be checked on the page. Some findings (1 and 3) need a change to the data or the code, a user cannot reach them from the page |
| Changes I made | The two fixes in 6.3 and 6.4. I did not fix findings 1, 3, 5 and 9, they are in 9.1 |
| Verification sources | Node runs of each finding (verify.js), a mutated copy of code/ with node run-cases.js, a copy of index.html in Chrome, grep in code/, and git status before and after the review |

### 11.3 Checks I am keeping as FAIL or ERROR

Use the same IDs as `known_fails` in `submission.yml`. Write `none` if the run is clean.

| Check | Why it stays |
| --- | --- |
| none | The last checker run had no FAIL and no ERROR |
