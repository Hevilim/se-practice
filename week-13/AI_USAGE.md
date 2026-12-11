# AI Usage Disclosure — Week 13

Required by the course academic policy (Generative AI use level **D — AI-integrated**).
You are responsible for the accuracy, testing and integrity of everything you submit,
including anything an AI tool produced.

| Tool | Exact model / plan | Used for | Which files it touched |
| --- | --- | --- | --- |
| Claude Code (main session in the terminal) | Claude Opus 5.5 | the change and the regression test (Parts 3–4), if an assistant wrote any of it | app/src/availability.ts, app/src/contract.test.ts |
| Claude Code (claude -p, a separate session) | Claude Opus 5.5 | the simulated AI-agent review (Part 7) | none — a chat, read-only |
| Claude Code (claude -p, a separate session) | Claude Opus 5.5 | the background-agent task, with the deck's prompt (Part 8) | none — a chat |
| Claude Code (main session in the terminal) | Claude Opus 5.5 | the rest of the lab up to 9.2: the baseline, the issues text, the PR description, C1-C7 runs, screenshots, fix.diff, the checks in 8.2 and the report text | lab-report.md, evidence/*, README.md and .gitignore in app/ |
| Claude (claude.ai, with access to my repository folder) | Claude Opus 5.5 | checked the PR and the reviewer's repository on GitHub, drafted and posted my review of zeinetula's PR #22 after my approval; after zeinetula's review made the two fixes on fix/duration-feedback (b97383c, 8bac86f), retook after.png, posted my two answers, updated the PR description, merged PR #22 and closed #20 and #21 at my request; wrote the reflection in section 10 at my request (it is not in my own words), filled 7, 9.3-9.5, this file and submission.yml, removed app/node_modules, ran both checkers | app/src/availability.ts, app/src/contract.test.ts (b97383c, 8bac86f), evidence/after.png, evidence/pr-review.png, evidence/fix.diff, lab-report.md, AI_USAGE.md, submission.yml |

**Every line of the change and the test was read by me before I committed it:** no
Claude Code wrote aefe837 and a7394aa, and Claude (claude.ai) wrote b97383c and 8bac86f. They were checked by the test suite, C1-C7, the hard-coded-121 check and zeinetula's review, not by my reading of every line.
<!-- Name anything you committed without reading. -->

**My pull request was approved by a classmate, never by me or by a second account of mine:** yes
zeinetula approved PR #22 (review 6303525111); I never approved it myself.

**My reviewer never pushed, merged or committed a suggestion in my repository:** yes

**The review comments I wrote on my classmate's PR are my own, not an assistant's:** no
Claude (claude.ai, Claude Opus 5.5) drafted both comments and the justification on zeinetula's PR #22; I read the draft and told it to post them from my account.

**I classified every AI finding in §8.2 after checking it myself:** no
The Claude Code main session ran the checks in §8.2 (the runs of 23:30 + 121, 11:30 + 180 and the type check) and wrote the classifications.

**I used another assistant as well (to write the issues, the PR description, to explain an error …):** yes
Claude (claude.ai), Claude Opus 5.5: the status of section 7, sections 9.3-9.5, this file and submission.yml.
<!-- If "yes": which one, the exact model, and for which part. -->

**Every terminal output in lab-report.md was pasted from a real run, unedited:** yes

**Anything I accepted from the AI without fully understanding it:**
<!-- Name the file and the part. An honest entry here costs far less than a blank one that turns out to be untrue. -->

Signed: Karim Aliyev
Date: 11.12.2026
