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
| Input validation | | |
| Core logic | | |
| User-facing output | | |

### 3.2 Build and run

The commands, exactly as in `code/README.md`:

```text
(paste here)
```

### 3.3 Demonstration

<!-- Name the screenshot(s) in evidence/ (code-....png) and say what each shows. Write below this line -->

### 3.4 AI prompts, edits and my own decisions

**Kind:** `prompt` (what you asked), `edit` (a substantive change to the AI's output) or `decision`
(a choice you made yourself). At least three rows, at least one `prompt` and one `decision`.

| # | Kind | What | Why |
| --- | --- | --- | --- |
| 1 | | | |
| 2 | | | |
| 3 | | | |

---

## 4. Task 3 — low-code implementation

### 4.1 Platform

| | |
| --- | --- |
| Platform | |
| Plan (`free` and its name) | |
| Built-in AI used? (`no` / `yes`: what it generated) | |
| Export in `lowcode/` (the file names, or `none`: see `lowcode/README.md`) | |

### 4.2 Configuration

How each part of the contract (§2.3) is configured in the builder.

| Part | How I configured it |
| --- | --- |
| Inputs | |
| Rules | |
| Outputs | |
| Sample data | |
| Expressions | |

### 4.3 Restrictions and workarounds

| Restriction | Workaround |
| --- | --- |
| | |

### 4.4 Incomplete, mocked or simulated

<!-- Everything in the low-code version that is incomplete, mocked or simulated, clearly labelled.
     "None" only if it is true. Write below this line -->

---

## 5. Task 4 — common test suite

At least eight cases, T1–T8, written **before** either version was built. **Category:** `normal`,
`boundary`, `invalid`, `repeated`, `error`, every one at least once. **Verdict:** `PASS`, `FAIL`,
`SIMULATED` or `NOT RUN`. A simulated result is never `PASS`.

| ID | Category | Input | Expected | Code-based observed | Code verdict | Low-code observed | Low-code verdict |
| --- | --- | --- | --- | --- | --- | --- | --- |
| T1 | normal | name Timur, seats 2 | reserved, "Reserved for Timur. Seats: 2. Seats left: 3.", 6 names in the list | | | | |
| T2 | boundary | name Timur, seats 4 (the highest allowed) | reserved, "Reserved for Timur. Seats: 4. Seats left: 1." | | | | |
| T3 | boundary | name Timur, seats 5 (one past the highest) | rejected, "Choose a whole number of seats from 1 to 4.", seats left 5, list unchanged | | | | |
| T4 | invalid | name of only three spaces, seats 2 | rejected, "Enter your name, 2 to 30 characters.", seats left 5, list unchanged | | | | |
| T5 | invalid | name Timur, seats 2.5 | rejected, "Choose a whole number of seats from 1 to 4.", seats left 5, list unchanged | | | | |
| T6 | repeated | name Timur, seats 2, then a second submission name "timur " (small t, a space at the end), seats 2 | first reserved, seats left 3. Second rejected, "This name already has a reservation.", seats left still 3, Timur only once in the list | | | | |
| T7 | error | name Timur, seats 4, then name Zarina, seats 2 | first reserved, seats left 1. Second rejected, "Not enough seats. Seats left: 1.", Zarina not in the list | | | | |
| T8 | error | name Timur, seats 4, then Zarina 1, then Yerlan 1 | Timur and Zarina reserved, seats left 0. Yerlan rejected, "The event is full.", seats left still 0 | | | | |

---

## 6. Task 5 — agentic code review

### 6.1 The review

How you made sure the assistant made no automatic changes, and what it was given:

<!-- Write below this line -->

What you sent, exactly:

```text
(paste here)
```

The answer, pasted unedited:

```text
(paste here)
```

### 6.2 The findings, investigated

At least **five**. **Area:** `correctness`, `security`, `maintainability`, `testing` or
`failure handling`. **Label:** `confirmed`, `plausible` or `unsupported`. A confirmed finding's
evidence names a file in `code/` or a test case (T1…).

| # | Finding (short) | Area | What I opened or ran | Label | Evidence or why not |
| --- | --- | --- | --- | --- | --- |
| 1 | | | | | |
| 2 | | | | | |
| 3 | | | | | |
| 4 | | | | | |
| 5 | | | | | |

### 6.3 The first fix

**Finding:** #?

**What I changed, and why:**

The diff (`git diff`), or `not feasible` and why:

```text
(paste here)
```

The re-test (the real output, or the T-cases run again and their results):

```text
(paste here)
```

### 6.4 The second fix

**Finding:** #?

**What I changed, and why:**

The diff (`git diff`), or `not feasible` and why:

```text
(paste here)
```

The re-test (the real output, or the T-cases run again and their results):

```text
(paste here)
```

---

## 7. Task 6 — security assessment

### 7.1 Threat model

| Element | For this application |
| --- | --- |
| Assets | |
| Trust boundaries | |
| Attack surfaces | |
| Likely misuse | |

### 7.2 Inspection

**Result:** `ok`, `issue` or `n/a`.

| Area | What I inspected | Result | Evidence |
| --- | --- | --- | --- |
| Input / output handling | | | |
| Injection or XSS | | | |
| Permissions | | | |
| Public sharing | | | |
| Secrets | | | |

### 7.3 SAST, DAST and SCA

| Kind | What it is, in my words | What I applied to this project | Result |
| --- | --- | --- | --- |
| SAST | | | |
| DAST | | | |
| SCA | | | |

### 7.4 Agent tool permissions and prompt-injection exposure

<!-- At least 30 words: what the coding assistant could read, run and change, and where text a
     user types could reach a model as instructions. Write below this line -->

---

## 8. Task 7 — compare the approaches

### 8.1 Time, in minutes

| Phase | Code-based | Low-code |
| --- | --- | --- |
| Setup | | |
| Implementation | | |
| Debugging | | |
| Testing | | |

### 8.2 Comparison matrix

Evidence, not opinions. **Test pass count** as `N/M`, exactly as your §5 table counts it.

| Criterion | Code-based | Low-code | Evidence |
| --- | --- | --- | --- |
| Test pass count | | | |
| Customization | | | |
| Maintainability | | | |
| Security controls | | | |
| Portability / versioning | | | |
| Cost | | | |

### 8.3 My selection

**Selected:** code-based / low-code

<!-- At least 40 words: why, for THIS feature, from the evidence above. Write below this line -->

---

## 9. Task 8 — final engineering decision

### 9.1 Summary

| | |
| --- | --- |
| Confirmed defects | |
| Fixes | |
| Remaining limitations | |
| Residual security risks | |

### 9.2 Release decision

**Decision:** Ready / Ready with conditions / Not ready

<!-- Keep one answer above. Ready is not allowed while a code-based case in section 5 is FAIL.
     Then at least 30 words: why, naming the findings or test cases it rests on. -->

<!-- Write your justification below this line -->

---

## 10. Reflection

<!-- 150-200 words, in your own words, without the assistant: how useful the AI was, which of its
     suggestions were wrong, and what you verified yourself.
     Worthless: "The AI was very helpful and saved me a lot of time."
     Worth everything: "Claude (claude-sonnet-5-5) found that seats=2.5 was accepted (finding 1,
     confirmed by T5). It also claimed the counter could go negative; T7 showed it cannot." -->

<!-- Write your reflection below this line -->

**Next improvement:**

---

## 11. AI evidence appendix

At least **two** complete exchanges.

### 11.1 Exchange 1

| | |
| --- | --- |
| Tool and date | |
| Exact model | |
| Prompt (summary) | |
| Output I used | |
| Problems I found in it | |
| Changes I made | |
| Verification sources | |

### 11.2 Exchange 2

| | |
| --- | --- |
| Tool and date | |
| Exact model | |
| Prompt (summary) | |
| Output I used | |
| Problems I found in it | |
| Changes I made | |
| Verification sources | |

### 11.3 Checks I am keeping as FAIL or ERROR

Use the same IDs as `known_fails` in `submission.yml`. Write `none` if the run is clean.

| Check | Why it stays |
| --- | --- |
| | |
