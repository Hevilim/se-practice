# Week 13 — Lab report

**Name:** Karim Aliyev
**Group:** Monday 16:00 - 19:00
**Date:** 07.12.2026

Fill in every section. **Do not delete, rename or renumber the headings.** The checker and the
grader find your answers by them. You can add rows to any table, but never remove its header.
Write GitHub's real issue and pull request numbers (`#4`, not "Issue 1") wherever a number is asked.

---

## 1. Setup

| | |
| --- | --- |
| Starting point (`week-12`, `week-11` or `new`) | week-12 |
| Baseline commit — Part 1, step 5 | bb5fc1f |
| Stack (language, framework, test runner) | TypeScript, React 18 with Vite 5, Vitest 3.2.7 |
| Test command | npm test |
| My GitHub username | Hevilim |
| My reviewer's GitHub username (reviews my PR) | zeinetula |
| The classmate whose PR I review (GitHub username) | zeinetula |
| AI chat for Parts 7–8 (tool) | Claude Code (claude -p, a separate session) |
| Its exact model (with its version, or `not displayed`) | Claude Opus 5.5 (claude-opus-5-5) |

---

## 2. Task 1 — the repository baseline

### 2.1 README and .gitignore

| | |
| --- | --- |
| Setup command in `app/README.md` | npm install |
| Test command in `app/README.md` | npm test |
| What `app/.gitignore` excludes | .env and .env.local, node_modules, dist, .vite, coverage, *.local, log files, .DS_Store and editor folders |

The output of `git check-ignore -v week-13/app/.env week-13/app/<your generated folder>`, from the
repository root:

```text
$ git check-ignore -v week-13/app/.env week-13/app/node_modules
week-13/app/.gitignore:23:.env	week-13/app/.env
week-13/app/.gitignore:9:node_modules	week-13/app/node_modules
```

### 2.2 The baseline tests

The test command and its **real** output on the baseline, before any change:

```text
$ cd week-13/app && npm test

> vite-react-typescript-starter@0.0.0 test
> vitest run


 RUN  v3.2.7 /Users/hevilim/Developer/se-practice/week-13/app

 ✓ src/availability.test.ts (2 tests) 2ms
 ✓ src/booking.test.ts (39 tests) 15ms
 ✓ src/contract.test.ts (24 tests) 10ms
 ✓ src/explain.test.ts (68 tests) 113ms

 Test Files  4 passed (4)
      Tests  133 passed (133)
   Start at  19:43:45
   Duration  383ms (transform 94ms, setup 0ms, collect 168ms, tests 140ms, environment 0ms, prepare 260ms)
```

---

## 3. Task 2 — the issues

### 3.1 Two issues

| | Issue #1 — the message | Issue #2 — the regression test |
| --- | --- | --- |
| GitHub number | #20 | #21 |
| Title | Improve feedback for invalid duration > 120 | Add a regression test for 121 minutes |
| Current behaviour | For 11:30 and 121 minutes the page shows too_long and "A booking can last at most 120 minutes." It does not say what the student entered or what to do | A test checks the code too_long for 121 minutes, but no test pins the message, so nothing fails if the message loses the limit |
| Expected behaviour | The code stays too_long. The message says the limit 120, the entered 121 and what to do, for example "121 minutes is too long: a booking can last at most 120 minutes. Choose 120 minutes or less, or split the booking." | A test for 11:30 and 121 minutes (C3) that fails if the reason code or the message changes |
| Acceptance criteria | AC2 duration is > 0 and <= 120 minutes (121 stays too_long, 120 stays available). AC6 invalid inputs show understandable feedback (the message names 120, 121 and what to do). AC5 bookings remain unchanged | C3: 11:30, 121 min gives too_long and the message names 120 and 121. C2: 11:30, 120 min is still available. The whole suite passes |
| Owner (assignee) | Hevilim | Hevilim |
| Labels | enhancement | test |
| Status (board column or open / closed) | open (Todo) | open (Todo) |
| Linked to | #21 | Related to #20 |

### 3.2 The board

<!-- What evidence/issues.png shows: the board or the list, and where each issue is. Write below this line -->

evidence/issues.png shows the issue list of my repository on GitHub. Both issues are open. #21 is at the top with the label test, and #20 is under it with the label enhancement. Both are assigned to me (my avatar on the right).

---

## 4. Task 3 — the branch and the change

### 4.1 The branch

| | |
| --- | --- |
| Branch name | fix/duration-feedback |
| Created from | week-13, at the baseline commit bb5fc1f |

### 4.2 Its commits

One row per commit on the branch. The message is the one you wrote, copied.

| Commit (short hash) | Message | Issue |
| --- | --- | --- |
| aefe837 | Explain the 120-minute limit for long requests (#20) | #20 |
| a7394aa | Add the C3 regression test for 121 minutes (#21) | #21 |
| b97383c | Drop 'or split the booking' from the 121-minute message after review (#20) | #20 |
| 8bac86f | Test a 300-minute request so the duration is not hard-coded (#21) | #21 |

### 4.3 The changed files

| File in `app/` | What changed | Issue |
| --- | --- | --- |
| src/availability.ts | The too_long text in messageFor. It now says the entered duration (end minus start), the 120-minute limit and what to do. After zeinetula's review the words "or split the booking" were removed. Nothing else changed | #20 |
| src/contract.test.ts | The SC6 message test expects the new text (#20). A new group "Week 13 regression" has the tests C3 (121), C3 with 300 minutes (added after review) and C2 (#21) | #20, #21 |

### 4.4 The message, before and after

| | Message for 11:30, 121 min |
| --- | --- |
| Before (baseline) | A booking can last at most 120 minutes. |
| After (branch) | 121 minutes is too long: a booking can last at most 120 minutes. Choose 120 minutes or less. |

---

## 5. Task 4 — the tests

### 5.1 C1–C7, before and after

**Input** and **Expected** come from README §3.4. **Observed:** the reason code, then the message.
**Verdict** (for the branch): `PASS`, `FAIL` or `NOT RUN`.

| ID | Input | Expected | Before: observed | After: observed | Verdict |
| --- | --- | --- | --- | --- | --- |
| C1 | 11:30, 0 min | invalid_time | invalid_time · Enter a valid start time and a whole-number duration from 1 to 120 minutes that ends by 24:00. | invalid_time · Enter a valid start time and a whole-number duration from 1 to 120 minutes that ends by 24:00. | PASS |
| C2 | 11:30, 120 min | available | available · Room A-101 is available 11:30-13:30. | available · Room A-101 is available 11:30-13:30. | PASS |
| C3 | 11:30, 121 min | too_long, with the new message | too_long · A booking can last at most 120 minutes. | too_long · 121 minutes is too long: a booking can last at most 120 minutes. Choose 120 minutes or less. | PASS |
| C4 | 10:30, 60 min | overlap | overlap · Overlaps the existing booking 10:00-11:00. | overlap · Overlaps the existing booking 10:00-11:00. | PASS |
| C5 | 11:30, 60 min, blocked = yes | room_blocked | room_blocked · Room A-101 is blocked and cannot be booked. | room_blocked · Room A-101 is blocked and cannot be booked. | PASS |
| C6 | 13:00, 60 min | available | available · Room A-101 is available 13:00-14:00. | available · Room A-101 is available 13:00-14:00. | PASS |
| C7 | run C1-C6, then look at the bookings | unchanged, still B1 and B2 | unchanged · B1 10:00-11:00 and B2 14:00-15:00 | unchanged · B1 10:00-11:00 and B2 14:00-15:00 | PASS |

### 5.2 The suite on the branch

The regression test (file and test name):

<!-- e.g. src/request.test.ts, "C3: 121 minutes is too_long and says the limit". Write below this line -->

src/contract.test.ts, "C3: 121 minutes is too_long and says the limit", with "C3: the message names the duration that was entered, not a fixed 121" (300 minutes, added after review) and "C2: 120 minutes, the limit, is still available".

The test command and its **real** output on the branch (8bac86f, after the review changes; run in a clean copy of week-13/app after npm ci):

```text
$ npm test

> vite-react-typescript-starter@0.0.0 test
> vitest run


 RUN  v3.2.7 /sessions/rcw-01lgi9syehxxcti3zafwfpwd/w13

 ✓ src/booking.test.ts (39 tests) 28ms
 ✓ src/contract.test.ts (27 tests) 16ms
 ✓ src/explain.test.ts (68 tests) 122ms
 ✓ src/availability.test.ts (2 tests) 2ms

 Test Files  4 passed (4)
      Tests  136 passed (136)
   Start at  17:48:22
   Duration  413ms (transform 145ms, setup 0ms, collect 210ms, tests 168ms, environment 1ms, prepare 355ms)
```

The same suite with `${decision.end - decision.start}` replaced by a hard-coded `121` (a check that the 300-minute test works, then undone):

```text
   × Week 13 regression - the 121-minute message (issue #21) > C3: the message names the duration that was entered, not a fixed 121 5ms
      Tests  1 failed | 135 passed (136)
```

### 5.3 Before and after

<!-- What evidence/before.png and evidence/after.png show. Write below this line -->

Both screenshots show the page with current time 09:00, start 11:30, duration 121 and room blocked no. before.png is the baseline: Unavailable, too_long, "A booking can last at most 120 minutes." after.png is the branch after the review (8bac86f): the same Unavailable and too_long, but the new message that names 121, 120 and what to do, without "or split the booking". The bookings B1 and B2 on the right are the same in both.

---

## 6. Task 5 — the pull request

| | |
| --- | --- |
| Pull request URL | https://github.com/Hevilim/se-practice/pull/22 |
| Base ← compare | week-13 ← fix/duration-feedback |
| Title | Explain the 120-minute limit for a 121-minute request |
| Issues linked | #20 and #21 |

The description as it stands on GitHub, pasted:

```text
## Problem
Closes #20 and #21 (on week-13).
For 11:30 and 121 minutes the page showed only "A booking can last at most 120 minutes." It did not say what the student entered or what to do (#20). No test pinned this message (#21).

## Changed files
- week-13/app/src/availability.ts: the too_long message in messageFor. It now says the entered duration, the 120-minute limit and what to do. The reason code and the booking rules do not change.
- week-13/app/src/contract.test.ts: the old message check now expects the new text, and a new test group "Week 13 regression" has C3 (121 minutes is too_long and says the limit) and C2 (120 minutes is still available).

## Test evidence
npm test: 4 test files, 135 tests passed (133 before the change, plus 2 new tests).
C1-C7 before and after: every reason code is the same. Only the C3 message changed.
- C1 11:30, 0 min: invalid_time
- C2 11:30, 120 min: available
- C3 11:30, 121 min: too_long, new message
- C4 10:30, 60 min: overlap
- C5 11:30, 60 min, blocked: room_blocked
- C6 13:00, 60 min: available
- C7 bookings: still B1 and B2, unchanged

Before:
![before](https://github.com/Hevilim/se-practice/blob/week-13/week-13/evidence/before.png?raw=true)

After:
![after](https://github.com/Hevilim/se-practice/blob/week-13/week-13/evidence/after.png?raw=true)

## Risks
- The message is built from end minus start. For too_long this is the duration the student typed, but if the rule order changes later, another code could reach this case with a different value.
- Other places that word too_long (the Explain fallback in explain.ts) still use the old short text, so the two texts are a little different.
- The message is longer now and takes two lines on a small screen.
```

---

## 7. Task 6 — the human code review

### 7.1 The review I received

| | |
| --- | --- |
| Reviewer (GitHub username) | zeinetula |

Copy each comment as written. **Changed:** what you changed in reply, or `no` and why.

| # | The reviewer's comment | My answer | Changed |
| --- | --- | --- | --- |
| 1 | availability.ts line 62: Is "or split the booking" intended? A student could book 11:30-13:30 and then 13:30 for 1 minute, and each request passes AC2, so the message suggests a way around the 120-minute limit. "Choose 120 minutes or less" already says what to do. I would remove the last part, or explain in the PR why splitting is allowed. | Agreed: splitting is a way around the 120-minute limit, and "Choose 120 minutes or less" already says what to do. I removed "or split the booking" in b97383c. The message is now "121 minutes is too long: a booking can last at most 120 minutes. Choose 120 minutes or less." and the code stays too_long. | yes: b97383c, src/availability.ts and the SC6 expected text in src/contract.test.ts |
| 2 | contract.test.ts line 92: The regression test only checks 121, so it does not prove that the message shows the entered duration. If I replace `${decision.end - decision.start}` with a hard-coded `121` in `availability.ts`, all 135 tests still pass, but a 300-minute request would say "121 minutes is too long". Could you add a second value, e.g. `check('11:30', '300')`, and expect the message to start with "300 minutes is too long"? | Agreed. I added "C3: the message names the duration that was entered, not a fixed 121" with check('11:30', '300') in 8bac86f. With 121 hard-coded in availability.ts it now fails (1 failed, 135 passed); with end - start all 136 tests pass. | yes: 8bac86f, a new test in src/contract.test.ts |

**Decision:** approve

<!-- The reviewer's justification, as written on the PR. Write below this line -->

Approve: only the C3 message changes, the reason codes for C1-C6 match the expected ones, and all 135 tests pass. My two comments are not blocking, but please answer both before the merge. Also, this PR targets `week-13`, not the default branch, so "Closes #20 and #21" will not close the issues automatically. Please close them by hand after the merge. This review was prepared and posted with Claude Code (Claude Opus 5.5) at my request.

### 7.2 The review I gave

| | |
| --- | --- |
| The pull request I reviewed (URL) | https://github.com/zeinetula/se-practice/pull/22 |

| # | My comment | The author's answer | Changed |
| --- | --- | --- | --- |
| 1 | messages.ts line 34: The duration here is `end - start`, and your Risks section says `messageFor` defaults both to 0. If a future caller reaches `too_long` without them, the student would read "0 minutes is too long". Could you add a test that calls `messageFor` for `too_long` directly, or pass the entered duration explicitly instead of computing it? | Good point. I added a test that calls `messageFor` directly for `too_long` with a start and an end. I kept `end - start`: `checkAvailability` is the only caller today and always passes both, so the student cannot see "0 minutes". The test does not cover a future caller that leaves them out, so that stays in Risks. | yes: a direct messageFor test (414603e); end - start kept |
| 2 | contract.test.ts line 109: C2 only checks `reasonCode`. Could it also check `isAvailable` is true and the exact message "... is available 11:30-13:30", so the boundary at 120 is pinned the same way C3 is? A case like 23:30 + 121 (expected `invalid_time`, never a negative `too_long`) would also lock in the rule order the message relies on. | Agreed. C2 now also checks `isAvailable` and the exact message with 11:30-13:30. I added 23:30 + 121 as `invalid_time`, and 21:59 + 121, which ends exactly at 24:00, as `too_long`. | yes: 414603e |

**Decision:** approve

<!-- My justification, as I wrote it on the PR. Write below this line -->

The diff is focused: one message line and three tests, every C1-C7 reason code is unchanged, and the 300-minute test shows the duration is not hard-coded. My two comments are improvements, not blockers.

---

## 8. Task 7 — the simulated AI-agent review

### 8.1 The prompt and the answer

What you sent, exactly (and what you attached: the diff):

```text
Review this pull request diff in read-only mode: do not rewrite or modify any file. Review it three times, as three reviewers: a security reviewer (permissions, secrets, input risks), a performance reviewer (unnecessary work, regressions) and a test reviewer (missing cases, weak assertions). For each finding give the file and line, a severity (high, medium or low) and the evidence.

The diff (evidence/fix.diff):

diff --git a/week-13/app/src/availability.ts b/week-13/app/src/availability.ts
index 441a8a9..e2084ad 100644
--- a/week-13/app/src/availability.ts
+++ b/week-13/app/src/availability.ts
@@ -58,7 +58,7 @@ export function messageFor(decision: AvailabilityDecision, roomName: string): st
     case "past_time":
       return "Choose a start time later than the current time.";
     case "too_long":
-      return `A booking can last at most ${MAX_DURATION} minutes.`;
+      return `${decision.end - decision.start} minutes is too long: a booking can last at most ${MAX_DURATION} minutes. Choose ${MAX_DURATION} minutes or less, or split the booking.`;
     case "room_blocked":
       return `${roomName} is blocked and cannot be booked.`;
     case "overlap": {
diff --git a/week-13/app/src/contract.test.ts b/week-13/app/src/contract.test.ts
index e9a2b4c..9b15b9a 100644
--- a/week-13/app/src/contract.test.ts
+++ b/week-13/app/src/contract.test.ts
@@ -76,6 +76,24 @@ describe('Week 12 contract - the eight cases T1-T8 (README §3.5)', () => {
   });
 });
 
+describe('Week 13 regression - the 121-minute message (issue #21)', () => {
+  test('C3: 121 minutes is too_long and says the limit', () => {
+    const d = check('11:30', '121');
+    expect(d.isAvailable).toBe(false);
+    expect(d.reasonCode).toBe('too_long');
+    const message = messageFor(d, ROOM_NAME);
+    expect(message).toMatch(/\b120 minutes\b/);
+    expect(message).toMatch(/^121 minutes is too long/);
+    expect(message).toMatch(/Choose 120 minutes or less/);
+  });
+
+  test('C2: 120 minutes, the limit, is still available', () => {
+    const d = check('11:30', '120');
+    expect(d.reasonCode).toBe('available');
+    expect(messageFor(d, ROOM_NAME)).toBe('Room A-101 is available 11:30-13:30.');
+  });
+});
+
 describe('Week 12 contract - rule 1 invalid_time (README §3.3)', () => {
   test('a duration that is not a whole number (30.5) is invalid_time', () => {
     expect(check('11:30', '30.5').reasonCode).toBe('invalid_time');
@@ -161,7 +179,9 @@ describe('Week 12 contract - messages the student sees (SC6)', () => {
     expect(messageFor(check('11:30', '60'), ROOM_NAME)).toBe('Room A-101 is available 11:30-12:30.');
     expect(messageFor(check('10:30', '60'), ROOM_NAME)).toBe('Overlaps the existing booking 10:00-11:00.');
     expect(messageFor(check('11:30', '60', 'yes'), ROOM_NAME)).toBe('Room A-101 is blocked and cannot be booked.');
-    expect(messageFor(check('11:30', '121'), ROOM_NAME)).toBe('A booking can last at most 120 minutes.');
+    expect(messageFor(check('11:30', '121'), ROOM_NAME)).toBe(
+      '121 minutes is too long: a booking can last at most 120 minutes. Choose 120 minutes or less, or split the booking.',
+    );
     expect(messageFor(check('08:00', '30'), ROOM_NAME)).toBe('Choose a start time later than the current time.');
     expect(messageFor(check('11:30', '0'), ROOM_NAME)).toMatch(/from 1 to 120 minutes/);
   });

Then, in the same chat:
The performance reviewer reported no findings. Look at the diff once more as the performance reviewer only, still read-only, and report anything small you can find (even low severity), with file, line, severity and evidence. If there is truly nothing, say so.
```

The answer, unedited:

```text
PR Review: `too_long` message fix (issue #21)

I reviewed only the diff you provided. I did not open or change any files, so the notes below say where a claim depends on code outside the diff.

---

1. Security reviewer (permissions, secrets, input risks)

| # | File:line | Severity | Finding | Evidence |
|---|---|---|---|---|
| S1 | `week-13/app/src/availability.ts:61` | Low | The new message puts a computed value into user-facing text. The value is `decision.end - decision.start`, a number derived from parsed input, not the raw input string, so there is no injection path. One caveat: if either field could be `undefined` for the `too_long` variant, the student sees `NaN minutes is too long`. | `${decision.end - decision.start} minutes is too long…`. The diff does not show whether the `AvailabilityDecision` type guarantees `start` and `end` on the `too_long` branch. The 121 test passing suggests it does. |

**No other findings.** The diff contains no secrets, credentials, permission changes, new dependencies or I/O. `roomName` interpolation was already there and is unchanged.

---

2. Performance reviewer (unnecessary work, regressions)

**No findings.** The change adds one subtraction and a longer template string, and only on the error path (`case "too_long"`). It adds no loops, allocations of note or extra calls. The two new tests each call `check()` once, which is negligible.

---

3. Test reviewer (missing cases, weak assertions)

| # | File:line | Severity | Finding | Evidence |
|---|---|---|---|---|
| T1 | `contract.test.ts:80–88` | **Medium** | Only one over-limit value (121) is tested. An implementation that hard-codes `"121"`, or one that gets the units wrong (for example ms or seconds), could still pass if the same constant appears everywhere. Nothing proves the number is computed from the input. | All `too_long` assertions use `check('11:30', '121')` (lines 81 and 182). Add a second case such as `check('11:30', '180')` and expect a message starting with `180 minutes is too long`. |
| T2 | `contract.test.ts:80–88` / `availability.ts:61` | **Medium** | There is no case where the booking crosses midnight or uses a large duration. If `end` is stored as minutes-of-day with wrap-around, `end - start` goes negative (for example 23:30 + 121 gives `-1319 minutes`). This needs checking against how `check()` builds `end`. | The message now relies on `end - start`, which the old message did not use. Add, for example, `check('23:30', '121')` and `check('11:30', '1440')`. |
| T3 | `contract.test.ts:85–87` | Low | The three regex assertions in C3 are weaker than an exact match and fully duplicated by the exact `toBe` at lines 182–184. `/\b120 minutes\b/` would also match `Choose 120 minutes…` even if the "at most 120 minutes" clause were missing. | Either replace C3's regexes with one `toBe` or drop them and rely on SC6. If you keep regexes, anchor the limit clause: `/at most 120 minutes\./`. |
| T4 | `contract.test.ts:90–94` | Low | C2 checks `reasonCode` but not `d.isAvailable`, unlike C3. Small inconsistency. | C3 line 82 has `expect(d.isAvailable).toBe(false)`. C2 has no `expect(d.isAvailable).toBe(true)`. |
| T5 | `contract.test.ts:79` and `182–184` | Low | The SC6 contract string in the "Week 12 contract" suite was edited in place. If README §3.5 or SC6 documents the exact message text, the spec and test now disagree. The new IDs "C2"/"C3" also don't match the existing `T1–T8` scheme. | The old expected string `'A booking can last at most 120 minutes.'` was replaced. The diff includes no README change. |

**Good:** C3's `^121 minutes is too long` assertion fails on the old code, so it is a real regression test for #21. C2 pins the boundary at exactly 120 minutes.

---

Summary

| Reviewer | High | Medium | Low |
|---|---|---|---|
| Security | 0 | 0 | 1 |
| Performance | 0 | 0 | 0 |
| Test | 0 | 2 | 3 |

**Recommendation:** Approve once T1 and T2 are addressed, meaning a second over-limit value and a midnight-crossing case. Those two cases verify the only new logic in the PR, the `end - start` computation.

(the answer to the second message)

Warning: no stdin data received in 3s, proceeding without it. If piping from a slow command, redirect stdin explicitly: < /dev/null to skip, or wait longer.
Performance review, second pass (diff only)

I found nothing with measurable runtime impact. Below are the only items I can point to. They are nits, not regressions, and I'd leave them unless you're already editing those lines.

| # | File:line | Severity | Finding | Evidence |
|---|---|---|---|---|
| P1 | `week-13/app/src/contract.test.ts:81` and `:182` | Low (nit) | Duplicate test work. `check('11:30', '121')` and `messageFor(...)` run in both the new C3 test and the SC6 test, with C3's three regexes checking a subset of what SC6's exact `toBe` already checks. The cost is microseconds; the real cost is maintenance (two places to update if the wording changes again). | Line 81: `const d = check('11:30', '121');`, lines 85–87: three `toMatch` calls. Lines 182–184: `toBe('121 minutes is too long: …')` on the same input. |
| P2 | `week-13/app/src/contract.test.ts:85–87` | Low (nit) | Three separate regex scans of the same short string where one exact comparison (or one regex) would do. Strings under 120 characters make this negligible. | `toMatch(/\b120 minutes\b/)`, `toMatch(/^121 minutes is too long/)`, `toMatch(/Choose 120 minutes or less/)`. |

Things I checked and found **not** to be issues:

- **`availability.ts:61`, `decision.end - decision.start`:** one subtraction, computed only on the `too_long` error path, not on every availability check. No regression.
- **`availability.ts:61`, `MAX_DURATION` interpolated twice:** it's a constant, so there's nothing to cache.
- **Longer message string:** one template literal per error response. No allocation concern.

**Bottom line:** the diff introduces no performance regression in the application code. P1 and P2 are test-hygiene observations that happen to save a trivial amount of work. They don't justify blocking or changing the PR on performance grounds.
```

### 8.2 The findings, classified

**Reviewer:** `security`, `performance` or `tests`. **Severity:** `high`, `medium` or `low`.
**Classification:** `confirmed`, `unverified` or `unsupported`, after your own check.

| Reviewer | Finding | File and line | Severity | Classification | What I checked |
| --- | --- | --- | --- | --- | --- |
| security | S1: if start or end could be undefined for too_long, the student would see "NaN minutes is too long" | src/availability.ts:61 | low | unsupported | The type AvailabilityDecision in src/booking.ts:95-99 has start and end as numbers, not optional, and checkAvailability sets both on every return (lines 114, 118, 120-125). tsc would stop an undefined value |
| performance | P1: the C3 test and the SC6 test both call check('11:30', '121') and messageFor, so the same work and the same text are checked twice | src/contract.test.ts:81 | low | confirmed | I read lines 81-87 and 182-184 of the branch: both call check('11:30', '121'). It costs microseconds, but the text must be updated in two places if it changes again |
| tests | T1: only 121 is tested, so a message with "121" written into the code would also pass | src/contract.test.ts:80 | medium | confirmed | I searched the tests: every too_long message check uses 121 only. The code is right (I ran 11:30, 180 min and got "180 minutes is too long: ..."), but no test would catch a hard-coded 121 |
| tests | T2: a request across midnight (23:30 + 121) could make end minus start negative, like -1319 minutes | src/availability.ts:61 | medium | unsupported | I ran 23:30 + 121, 22:00 + 121 and 11:30 + 1440 on the branch: all three give invalid_time, because a request that ends after 24:00 is rejected before too_long. end is never wrapped, so too_long never sees a negative value |
| tests | T3: the regex /\b120 minutes\b/ also matches "Choose 120 minutes", so the "at most 120 minutes" part could disappear and the test would still pass | src/contract.test.ts:85 | low | confirmed | I read the C3 test: the regex has no anchor to "at most". The exact toBe in the SC6 test (line 182) still catches it, so it is covered, but C3 alone is weaker |

---

## 9. Tasks 8–9 — the background-agent task, the merge, the evidence

### 9.1 The agent-task prompt and the answer

What you sent, exactly (the deck's prompt, then the file list and test command you gave it):

```text
Draft a bounded background-agent task for a 121-minute validation test. Use an isolated feature branch and fictional test data only. Allow only repository inspection, focused edits and local tests. Return a diff, test output and a reviewable PR description. Require human approval before merge; do not deploy.

My project (folder week-13/app in my repository, TypeScript, React, Vite, Vitest). The files:
app/.bolt/config.json
app/.bolt/prompt
app/.gitignore
app/AGENTS.md
app/README.md
app/eslint.config.js
app/index.html
app/package-lock.json
app/package.json
app/postcss.config.js
app/src/App.tsx
app/src/availability.test.ts
app/src/availability.ts
app/src/booking.test.ts
app/src/booking.ts
app/src/contract.test.ts
app/src/explain.test.ts
app/src/explain.ts
app/src/index.css
app/src/main.tsx
app/src/room.ts
app/src/validation.ts
app/src/vite-env.d.ts
app/tailwind.config.js
app/tsconfig.app.json
app/tsconfig.json
app/tsconfig.node.json
app/vite.config.ts

Install: npm install
Test command: npm test (runs vitest run)
The issue for the test is #21 "Add a regression test for 121 minutes". The base branch is week-13.
```

The answer, unedited:

```text
Background-Agent Task: Issue #21, Regression Test for 121 Minutes

Objective
Add a regression test for issue #21, "Add a regression test for 121 minutes", in `week-13/app`. The test must pin down how the app currently handles a 121-minute input (for example, a booking duration one minute over a 120-minute limit). Change production code only if the test exposes a real defect, and keep that change minimal.

Scope and Boundaries

**Working directory:** `week-13/app`
**Base branch:** `week-13`
**Work branch:** `test/issue-21-121-minutes`, created fresh from `week-13`

Allowed actions
- **Read** any file in the repository. Start with `AGENTS.md`, `README.md`, `src/validation.ts`, `src/booking.ts`, `src/availability.ts`, `src/room.ts` and the existing `*.test.ts` files.
- **Run these commands:**
  - `git status`, `git diff`, `git log`, `git switch -c test/issue-21-121-minutes week-13`
  - `git add` and `git commit` on the work branch only
  - `npm ci`, falling back to `npm install` only if `npm ci` fails. Report any lockfile change.
  - `npm test` and `npx vitest run <file>`
  - `npx tsc -b --noEmit` and `npx eslint src` if they are configured
- **Edit:**
  - Add the regression test to the most relevant existing test file (probably `src/booking.test.ts`), or create one new `src/*.test.ts` file if none fits.
  - Edit production code under `src/` only if needed to fix a defect the new test exposes. Keep the diff to roughly 20 changed lines or fewer.

Forbidden actions
- Pushing, opening or merging a PR, or creating tags or releases
- Deploying, running `npm run build` for deployment, or running any publish or deploy script
- Modifying `week-13` or any other branch, or rewriting history (`rebase`, `reset --hard`, `push --force`)
- Editing `.bolt/`, `package.json`, `package-lock.json` (except for an unavoidable `npm install` side effect, which must be reported), config files (`vite`, `tsconfig`, `eslint`, `tailwind`, `postcss`), `AGENTS.md`, or `README.md`
- Changing or deleting existing tests, including `contract.test.ts`, to make anything pass
- Network access beyond the npm registry for installing dependencies
- Using real personal data. Use fictional data only, such as room `"Test Room A"`, user `"Test User"`, `example.test` addresses, and fixed dates like `2030-01-15T09:00:00Z`.
- Adding new dependencies

Budget
- Stop after about 30 minutes of work or 10 test runs, whichever comes first.

Steps
1. Create the work branch from `week-13`. Run `npm ci`, then `npm test` to record a **baseline**. If the baseline fails, stop and report without making changes.
2. Inspect the source files to find where durations or minutes are validated and what the limit is, such as a maximum of 120. Note the exact function and constant names, and cite them as `file:line`.
3. Decide the expected behavior for 121 minutes, using the code, its comments, existing tests and the README.
   - **If the expected behavior is ambiguous, stop.** Report the ambiguity and the options. Do not guess.
4. Write the tests:
   - The main regression test asserts the 121-minute behavior.
   - Add boundary companions at 120 and 119 minutes (expected to be accepted), unless they are already covered.
   - Use descriptive test names that reference `#21`.
5. Run `npm test`.
   - If the new test fails because of a real defect, apply a minimal fix in `src/` and rerun.
   - If it fails because the test is wrong, fix the test.
6. Run the type check and lint, if available.
7. Commit on the work branch with the message `test: add 121-minute regression test (#21)`.

Required Output
1. **Diff:** the full `git diff week-13...HEAD` output.
2. **Test output:** the baseline `npm test` output and the final `npm test` output, verbatim, including pass and fail counts. Include type check and lint results if those were run.
3. **PR description draft**, using this structure:
   ```
   ## Summary
   Adds a regression test for 121-minute <input> (closes #21).

   ## Behavior verified
   - 121 min → <expected result> (source: <file:line>)
   - 120 / 119 min → <expected result>

   ## Changes
   - <test file>: <what was added>
   - <production file, if any>: <what changed and why>

   ## Testing
   - `npm test`: <N passed, 0 failed>
   - Type check / lint: <result>

   ## Notes for reviewer
   - Assumptions, ambiguities, lockfile changes, anything skipped

   ## Checklist
   - [ ] Human reviewer approved
   - [ ] Not deployed (merge only after approval)
   ```
4. **Deviation report:** anything skipped, any boundary that was touched, and any open questions.

Approval Gate
The agent's work ends when the commit exists on the local work branch. A human then:
1. reviews the diff and test output,
2. pushes the branch and opens the PR against `week-13`, and
3. approves the merge.

The agent must not merge, and nobody deploys as part of this task.
```

### 9.2 My background-agent task

| | |
| --- | --- |
| Goal (the issue) | #21: add a regression test for 11:30 + 121 minutes (C3) that checks too_long and the message with 120 and 121, and keep C2 (120 minutes) available |
| Allowed files | Edit only week-13/app/src/contract.test.ts. Read src/availability.ts, src/booking.ts, src/validation.ts, src/room.ts, AGENTS.md and README.md. No change to production code; if the test shows a bug, stop and report it |
| Allowed commands | git status, git diff, git log, git switch -c, git add, git commit (on its own branch only); npm ci; npm test; npx vitest run src/contract.test.ts; npm run typecheck |
| Runtime limit | 20 minutes or 10 test runs, whatever comes first |
| Sandbox | A fresh clone in a container or worktree, with no GitHub token that can merge, no .env file and no network after npm ci. Fictional data only: Room A-101, B1 and B2 |
| Forbidden | Reading or writing secrets, keys, tokens or .env files; any production access; deploy or npm run build for a deploy; a direct merge or push to main or week-13; force push or rewriting history; changing booking.ts, package.json, package-lock.json or config files; deleting or weakening existing tests; new dependencies; real personal data |
| Must return | A branch (for example test/c3-121-minutes from week-13), the diff against week-13, the test logs of npm test before and after, and a pull request into week-13 with Problem, Changed files, Test evidence and Risks, opened as a draft |
| Human approval | My classmate zeinetula reviews the PR and must approve it; then I, the author, check the gates and merge. The agent never merges |
| Rollback | Close the draft PR and delete the agent's branch. If it was already merged, revert the merge commit on week-13 with git revert -m 1 and run npm test again |

### 9.3 The merge gate

**Met:** `yes` or `no`.

| Gate (deck slide 29) | Met | Evidence |
| --- | --- | --- |
| Issue is clear and linked to the PR | yes | #20 and #21 have current and expected behaviour, acceptance criteria, an assignee and a label, and link each other (3.1, issues.png). PR #22 says "Closes #20 and #21" and links both |
| Diff is focused; no secrets or unrelated changes | yes | evidence/fix.diff (bb5fc1f..8bac86f): 2 files in week-13/app/src, one changed line in availability.ts (the too_long message) and the tests in contract.test.ts. No key, no .env, no config change (checker D1 PASS) |
| Required tests pass and evidence is visible | yes | npm test on the branch and on week-13 after the merge: 136 passed (5.2). C1-C7 7/7 PASS, every reason code the same (5.1). before.png and after.png are in the PR description |
| Reviewer questions are answered | yes | Both of zeinetula's comments are answered on PR #22 and in 7.1, each with a change: b97383c (message) and 8bac86f (300-minute test). evidence/pr-review.png |
| Human reviewer approves before merge | yes | zeinetula approved PR #22 on 11.12.2026 at 22:45 (review 6303525111), before the merge at 22:54. The two commits after the approval are exactly the changes zeinetula asked for. I never approved my own PR |

**Decision:** MERGED

| | |
| --- | --- |
| Merge commit (if merged) | 9836814 (Merge pull request #22 from Hevilim/fix/duration-feedback), into week-13. #20 and #21 closed by hand with a comment, because the PR targets week-13, not the default branch |
| Blocker and next step (if NO MERGE) | none |

`git log --oneline --graph -n 12` on `week-13`, after the decision:

```text
$ git log --oneline --graph -n 12 week-13 --
*   9836814 Merge pull request #22 from Hevilim/fix/duration-feedback
|\  
| * 8bac86f Test a 300-minute request so the duration is not hard-coded (#21)
| * b97383c Drop 'or split the booking' from the 121-minute message after review (#20)
| * a7394aa Add the C3 regression test for 121 minutes (#21)
| * aefe837 Explain the 120-minute limit for long requests (#20)
* | 161b11d week-13: zeinetula's review answered in 7.1, after.png and fix.diff after the review changes
* | 0c2d8fc week-13: my review of zeinetula's PR #22 (approve, two comments) in 7.2
* | c276a0c week-13: merge gate NO MERGE (no review on #22 yet), evidence trace, known fails, submission.yml and AI_USAGE.md
* | b720b83 week-13: worksheet with the tests, the PR, the AI review and the agent task
* | 4446b54 week-13: issues, before and after screenshots, fix.diff
|/  
* bb5fc1f week-13: baseline with README and .gitignore
* c526fe2 Initial commit
```

c276a0c records the earlier NO MERGE: at 22:10 there was no review yet. The review came at 22:45 and the decision changed to MERGED.

### 9.4 The evidence trace

| | |
| --- | --- |
| Issue IDs | #20 (the message), #21 (the regression test), both closed |
| Branch | fix/duration-feedback, from week-13 at bb5fc1f |
| Commit IDs | aefe837 (#20), a7394aa (#21), b97383c (#20, after review), 8bac86f (#21, after review); merge 9836814 |
| Pull request | #22 https://github.com/Hevilim/se-practice/pull/22, week-13 ← fix/duration-feedback, merged |
| Reviewer | zeinetula, approved (2 comments, both answered) |
| Test result | npm test 136 passed on the branch and on week-13 after the merge; C1-C7 7/7 PASS, reason codes unchanged |
| Final merge status | MERGED into week-13 at 9836814; #20 and #21 closed |

### 9.5 Checks I am keeping as FAIL or ERROR

Use the same IDs as `known_fails` in `submission.yml`. Write `none` if the run is clean.

| Check | Why it stays |
| --- | --- |
| none | the last run is clean: 21 PASS, 0 FAIL, 0 ERROR |

---

## 10. Reflection

<!-- 80-150 words, in your own words, without the assistant: what the collaboration prevented or
     improved. Name at least one issue (#4), case (C3) or review comment.
     Worthless: "Code review is important and teamwork helps. AI was useful."
     Worth everything: "My reviewer asked whether C2 still passed, and it did not: my new check used
     >= 120, so 120 minutes became too_long. Without the review that would have reached week-13.
     The AI's security reviewer said the message 'leaks the duration', which I marked unsupported:
     it is the student's own input. Issue #5's test now pins both the code and the limit." -->

<!-- Write your reflection below this line -->

The collaboration changed the message itself, not only the process. My first version of #20 ended with "or split the booking". The reason codes were right, C3 stayed too_long and C2 stayed available, so every test passed. zeinetula's first comment showed that the text told a student how to get around the 120-minute limit with two requests, and I removed it in b97383c. The second comment found that C3 only checked 121, so a hard-coded number would also pass; the 300-minute test now fails on that. The AI review was weaker: its T2 finding (a negative duration after midnight) was unsupported once I ran 23:30 + 121 and got invalid_time. The merge gate also stopped me at 22:10, when there was no review yet, and that NO MERGE is still in the history.

