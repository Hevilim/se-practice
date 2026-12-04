# AI Usage Disclosure — SIS #06

Required by the course academic policy (Generative AI use level **D — AI-integrated**).
You are responsible for the accuracy, testing and integrity of everything you submit,
including anything an AI tool produced.

| Tool | Exact model / plan | Used for | Which files it touched |
| --- | --- | --- | --- |
| Claude Code (claude -p, a separate session) | Claude Opus 5.5 | code-based implementation (Task 2) | code/validate.js, code/logic.js, code/view.js, code/data.js, code/index.html, code/run-cases.js, code/README.md |
| Claude Code (claude -p, plan mode, only Read, Glob and Grep) | Claude Opus 5.5 | read-only code review (Task 5) | none — "do not modify files" |
| Claude Code (main session) | Claude Opus 5.5 | I asked it to do the whole SIS: write the requirements and the test cases, run the implementation and review sessions, write the AppleScript that built the Excel workbook, run T1 to T8 on both versions, take the screenshots, check every finding, make the two fixes and the Excel fix, run SAST and DAST, and write report.md (all sections, including the acceptance criteria, labels, verdicts, threat model, selection, decision and reflection), this file and submission.yml | report.md, lowcode/*, evidence/*.png, code/logic.js and code/validate.js (the two fixes), AI_USAGE.md, submission.yml |

**The low-code platform's built-in AI:** not used
<!-- Say what it generated, and what you changed afterwards. -->
Copilot in Excel was not used. The workbook was typed into Excel by an AppleScript that Claude Code wrote.

**The code review ran in a mode where the assistant could not modify files, and `git status`
showed no change afterwards:** yes
It ran with claude -p in plan mode with only Read, Glob and Grep. git status was the same before and after.

**Every finding in report.md §6.2 was labelled after I opened the file or ran the case myself:** no
The main Claude Code session opened the files, ran every finding in Node or Chrome and wrote the labels.

**The eight test cases in report.md §5 were written before I built either version:** yes
Commit 892be6e comes before ef6d940 (code) and 3f3f687 (low-code).

**No simulated or mocked result is counted as PASS:** yes
Every result was calculated by the build. The inputs were put in by scripts (Chrome DevTools for the page, AppleScript for Excel), and the outputs were read back.

**I tested only my own application, on my own machine or my own free account:** yes

**The acceptance criteria, the labels, the verdicts, the threat model, the selection, the decision
and the reflection are my own judgement, written by me:** no
I asked Claude Code to do the whole SIS, so the main session wrote these parts, including section 10. README section 17 says such parts score Not met; I accepted that.

**Every output in report.md was pasted from a real run, unedited:** yes
In 6.1 the # signs at the start of the heading lines of the review answer were removed, because they break the checker. In 6.3 the run-cases output is shortened to one line per case, and 6.3 and 6.4 say so.

**No real credentials, payment details, student records or personal data are anywhere in `sis-06/`:** yes
All names in the app are fictional. Only my own name is in report.md and as the author of the xlsx file.

**Anything I accepted from the AI without fully understanding it:**
<!-- Name the file and the part. An honest entry here costs far less than a blank one that turns out to be untrue. -->
I understand the code in code/, but I do not fully understand some Excel formulas in lowcode/event-signup.xlsx (VSTACK with FILTER in List!A2, and the SUMPRODUCT in Requests!M2) and the Unicode part of the fix in code/validate.js (normalize NFC and \p{Cf}).

Signed: Karim Aliyev
Date: 04.12.2026
