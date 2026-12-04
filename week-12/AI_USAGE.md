# AI Usage Disclosure — Week 12

Required by the course academic policy (Generative AI use level **D — AI-integrated**).
You are responsible for the accuracy, testing and integrity of everything you submit,
including anything an AI tool produced.

| Tool | Exact model / plan | Used for | Which files it touched |
| --- | --- | --- | --- |
| Claude Code (claude -p, a separate session) | Claude Opus 5.5 | the code-based build, with the deck's implementation prompt (Task 3) | app/src/booking.ts, app/src/validation.ts, app/src/availability.ts, app/src/room.ts, app/src/App.tsx, app/src/contract.test.ts |
| none (Copilot in Excel was not used) | - | the low-code build: the builder's own AI, if you used it (Task 4) | none |
| Claude Code (no tools, a new empty folder) | Claude Opus 5.5 | the comparison, with the deck's comparison prompt (Part 8) | none — a chat |
| Claude Code (main session) | Claude Opus 5.5 | I asked it to do the whole lab: run the commands, write the AppleScript that typed the Excel formulas, run T1-T8 and the hostile inputs on both builds, take the screenshots, export lowcode/, check the claims and draft lab-report.md, this file and submission.yml | lowcode/*, evidence/*.png, lab-report.md, AI_USAGE.md, submission.yml |

**Every file the assistant changed in Task 3 was reviewed by me before I accepted it (§4.4):** no
<!-- Name anything you accepted without reading. -->
The main Claude Code session read every changed file and wrote the decisions in lab-report 4.4. It asked the builder to change App.tsx (the isAvailable label).

**The contract and T1–T8's expected results were committed before either build:** yes
Commit 278f274 comes before 22e2930 (code build) and 592da2c (low-code build).

**No booking rule was changed to make one build pass:** yes

**No simulated, mocked or hand-typed result is counted as a PASS in §6:** yes
Every result was calculated by the build. The inputs were typed by scripts (Chrome for the page, AppleScript for Excel), and the outputs were read back from the page and the cells.

**I tested only my own builds and my own account in §8:** yes

**I labelled every claim in §9.3 after checking it myself:** no
The main Claude Code session checked the claims with a test, npm ls and unzip, and wrote the labels.

**I used another assistant as well (to explain an error, to draft text in lab-report.md, …):** yes
<!-- If "yes": which one, the exact model, and for which section. -->
Yes: the main Claude Code session (Claude Opus 5.5). It drafted every section of lab-report.md and this file. Section 10 (the reflection) was also written by Claude at my request, not in my own words. The recommendation low-code in 9.4 is my choice.

**Every terminal output in lab-report.md was pasted from a real run, unedited:** yes
In lab-report 4.3 the lines with three backticks were removed from the pasted prompt and answers, and the README section 3 that I pasted into the prompt is replaced by a note. In 9.2 the # signs at the start of the heading lines were removed. Each place says so.

**Anything I accepted from the AI without fully understanding it:**
<!-- Name the file and the part. An honest entry here costs far less than a blank one that turns out to be untrue. -->
All code in app/src and the formulas in lowcode/smart-campus-checker.xlsx were written and checked by Claude Code. I did not read them line by line myself.

Signed: Karim Aliyev
Date: 04.12.2026
