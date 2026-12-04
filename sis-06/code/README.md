# Student Event Signup — code-based version

A student reserves 1 to 4 seats for Board Game Night (capacity 20) by name. Plain HTML and
JavaScript, no framework, no packages, no build step. All sample data is fictional.

## Files

| File | Part |
| --- | --- |
| `validate.js` | Input validation: `validateRequest(rawName, rawSeats)` turns the raw form text into a clean request or an R1 / R2 error |
| `logic.js` | Core logic: `reserve(event, request)` applies R3 to R5 and adds the reservation; `seatsLeft(event)` |
| `view.js` | User-facing output: the messages, `submit(event, rawName, rawSeats)` and the page output (`mount`) |
| `data.js` | The fictional sample data: Aida 4, Bolat 3, Dana 4, Erlan 2, Farida 2 (5 seats left) |
| `index.html` | The page: the form, the result and the reservation list |
| `run-cases.js` | Runs the test cases T1 to T8 in Node against the same functions the page uses |

## Run

Needs only Google Chrome for the page, and Node.js (any recent version) for the test cases.
From inside `sis-06/code/`:

```text
# open the page straight from the disk (macOS); or double-click index.html
open -a "Google Chrome" index.html

# run the eight test cases T1 to T8
node run-cases.js
```

`node run-cases.js` prints each case, the expected and observed result, and PASS or FAIL, then a
total line. It exits with code 0 when every case passes and 1 otherwise.

The page keeps the reservations in memory only: reloading it starts again from the sample data.
