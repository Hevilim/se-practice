# AI Usage Disclosure — TSIS #01

Required by the course academic policy (Generative AI use level **D — AI-integrated**).
You are responsible for the accuracy, testing and integrity of everything you submit,
including anything an AI tool produced. Every claim on your website is yours.

| Tool / platform | Exact model / plan | Used for | Which files it touched |
| --- | --- | --- | --- |
| Claude Code | Claude Opus 5.5 | first version (Task 4) | all of site/ in d7f2d7f (a new chat, Exchange 2) |
| Claude Code | Claude Opus 5.5 | agentic review (Task 7) | none, it only read site/ (Exchange 3) |
| Claude Code | Claude Opus 5.5 | translations (Task 5), if any | site/lang/kk.php, ru.php, en.php: first texts, then a second agent checked them and listed problems |
| Claude Code | Claude Opus 5.5 | planning, testing plan, refactoring, debugging (Exchanges 1, 4, 5, 6) | site/inc/helpers.php, site/contact.php, site/admin/edit.php (refactoring); a temporary diagnostic file on the host, deleted |
| Claude Code (the main chat with me) | Claude Opus 5.5 | The text of the first three blog posts on the live site (6 to 7 December), at my request, in the style of a night diary; every event in them really happened that night. Claude published them through my admin page | the posts table on the live site (not in git) |
| Claude Code (the main chat with me) | Claude Opus 5.5 | Two made-up funny stories in the blog (dated 20 and 27 November), at my request; each one is marked on the page as a made-up story. Claude published them through my admin page | the posts table on the live site (not in git) |
| Claude Code (the main chat with me) | Claude Opus 5.5 | The reflection in report section 10, at my request, from the facts of this project. I know the README asks for it in my own words. | report.md section 10 |
| Claude Code (the main chat with me) and two sub-agents it started | Claude Opus 5.5 | After the launch (7 December): the gallery and photo upload, the admin tabs, the fonts, a liquid-glass redesign that I rejected and that was taken back (Exchanges 7 and 8), and every later change I asked for step by step; deployment through the InfinityFree file manager in my Chrome | site/, dev/router.php |
| Claude Code (the main chat with me) | Claude Opus 5.5 | Three posts on the live site at my request (5 to 7 December: my Kazakh exam session as a joke in Kazakh, Dune: Part Three in English, New Year in Russian), published through my admin page; the dates and cast in the Dune post were checked on the web | the posts table on the live site (not in git) |
| Claude Code (the main chat with me) | Claude Opus 5.5 | The picture of desert dunes in the Dune post, drawn in PHP (GD) so that no film material is used | uploads/ on the live site (not in git) |
| Claude Code (the main chat with me) | Claude Opus 5.5 | My assistant for the whole TSIS: it wrote drafts of report.md (requirements, privacy table, design decisions, test steps and results it ran, review decisions), the design files, the code changes after the first output, the deployment through the InfinityFree file manager and phpMyAdmin in my Chrome, and the screenshots. I checked the drafts and decided. | report.md, ai-evidence.md, design/, evidence/, site/ |

**I used only free plans and free tokens; I bought no subscription, host or domain:** yes

**Every fact about me on the website is true, and I checked every sentence the AI wrote about me:** no

**No student ID, home address, phone number, grades or documents are published:** yes

**I have permission for every photo or detail about another person on the site:** yes

**I reviewed every translation myself; automated translation only assisted:** yes

**Every important finding of the agentic review was verified by me before I acted on it:** yes

**The requirements, the privacy decisions, the design decisions, the test verdicts, the review
decisions and the reflection are my own judgement, written by me:** no

**Every prompt and response in ai-evidence.md is pasted unedited, and every test result in report.md
was observed:** yes

**No credentials of any kind (hosting, e-mail, platform, test accounts) are anywhere in `tsis-01/`:** yes

**Anything I accepted from the AI without fully understanding it:**
<!-- Name the file and the part. You will be asked to explain your code at the defence. -->

site/inc/Sanitizer.php (how DOMDocument rebuilds the HTML with the allow-list), site/assets/editor.js (the live preview with DOMParser and the same clean-up in the browser), site/inc/Auth.php (the login limit, the session and the CSRF check). I will study these three files before the defence.

Signed: Karim Aliyev
Date: 2026-12-07
