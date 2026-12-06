# TSIS #01 — AI Evidence

At least **six** meaningful exchanges, together covering **planning, implementation, testing,
debugging, refactoring and review**. For each: the exact prompt and the **complete** response, pasted
unedited (a very long response may be cut only where you write `[... N lines of code omitted: the
file site/… as committed in <hash>]`), and your own evaluation.

Copy the block below for every further exchange: `## Exchange 7`, `## Exchange 8`, …

---

## Exchange 1

| | |
| --- | --- |
| Phase (planning / implementation / testing / debugging / refactoring / review) | planning |
| Tool and model | Claude Code (claude -p, a new chat with no project files), Claude Opus 5.5 |
| Date | 2026-12-06 |
| Context given (files, requirements, constraints) | req.md: a copy of report sections 2.2 and 2.3 (FR, NFR, user stories, acceptance criteria), plus the hosting and language constraints in the prompt |

### Prompt

```text
I am planning a personal blog website for a university project. The file req.md in this folder has my functional requirements (FR), non-functional requirements (NFR), user stories (US) and acceptance criteria (AC). Constraints: free InfinityFree hosting (PHP 8 and MySQL only, no build step), three languages (Kazakh, Russian, English), only the owner can log in and write posts with basic HTML and a live preview, visitors can read posts and send a contact message. Please review req.md before I start the design. List: 1) requirements that are not testable or not measurable, 2) missing requirements or acceptance criteria that a blog like this needs, 3) risks on InfinityFree free hosting that affect the requirements. Keep the answer short, as a numbered list, and say which ID each point is about.
```

### Response

```text
I reviewed `req.md`. Here are the issues, with the ID each point is about.

## 1) Requirements that are not testable or not measurable

1. **FR-01**: "short about me block" doesn't say what it contains or how long it is. Name the fields or set a character limit.
2. **FR-02 / AC-02**: "6th" and "8:13pm" are English formats. Russian and Kazakh need their own written formats (for example "воскресенье, 6 декабря 2026 · 20:13"). It also doesn't say which time is shown (created or published) or which timezone.
3. **FR-04 / AC-01**: the interests are listed only in AC-01. Put them in the FR as well.
4. **FR-05**: "remembers the choice" needs a mechanism and a duration, for example a cookie for 1 year or a `/kk/...` URL prefix.
5. **FR-08**: "for example b, i, a…" is not a fixed list. Write the exact allowlist of tags and attributes, and say that `javascript:` URLs in `href` are removed.
6. **FR-09**: "another version" needs a fallback order (for example en → ru → kk) and the exact wording of the note.
7. **FR-10 / AC-08**: "checks the input" needs rules: required fields, maximum lengths and the e-mail format.
8. **NFR-02 vs AC-04**: "at once" and "less than 1 s" should be one value. Also say whether the preview is client-side and whether it uses the same allowlist as the server.
9. **NFR-03**: "works with the keyboard" should be specific, for example every control can be reached with Tab, focus is visible, and the menu opens with Enter and closes with Esc.
10. **NFR-06**: say whether 200 KB is the transferred or uncompressed size. Fix the Lighthouse conditions (mode, number of runs, median), because scores change between runs.
11. **NFR-07**: "AGENTS.md explains the rules" can't be checked. List the sections it must have.
12. **AC-07**: say whether the 5 tries are counted per IP or for everyone. If the count is global, anyone can lock you out. Also say that the counter resets after a successful login.

## 2) Missing requirements or acceptance criteria

13. **No AC for:** FR-03, FR-05 (choice remembered), FR-06 (logout), FR-07 (edit and delete), FR-09, FR-11, FR-12, NFR-01 (360 px), NFR-05 (HTTPS redirect, CSRF rejection, password stored as a hash) and NFR-06.
14. **FR-07**: drafts. An unpublished post must not appear in the feed and its URL must return 404. Delete should also ask for confirmation.
15. **FR-07 / FR-09**: there is no post title or URL scheme (id or slug), and no title per language.
16. **FR-10**: the owner can't delete messages. Messages must be escaped when shown in the admin area, otherwise they can carry stored XSS.
17. **FR-10 / NFR-04**: there is no spam protection. A honeypot field or a rate limit would work without third-party services.
18. **FR-11 / NFR-04**: there is no retention period for messages.
19. **NFR-05**: session rules are missing: HttpOnly, Secure and SameSite cookies, a new session ID on login, and an idle timeout. There is also no way for the owner to change the password.
20. **NFR-03 vs FR-08**: the requirements mention alt text, but the allowlist has no `img` and no FR covers images. Either add images or drop that part.
21. **General**: there is no UTF-8 requirement. The database needs `utf8mb4` so the Kazakh letters (ә ғ қ ң ө ұ ү һ і) are stored correctly.
22. **FR-01**: pagination of the feed, or a maximum number of posts per page.
23. **General**: there is no backup or export requirement for the database.

## 3) Risks on InfinityFree free hosting

24. **FR-10**: PHP `mail()` doesn't work there, so you can't get e-mail notifications. Messages can only be read in the admin area, so write that into the requirement.
25. **AC-06, testing**: InfinityFree uses a JavaScript anti-bot cookie check (`__test`). Requests from curl, Postman or scripts get a challenge page instead of your site. You will have to test AC-06 "send a save request" from a browser, or plan for this.
26. **NFR-06**: the shared server can be slow to respond, and that alone can push the Lighthouse score below 90. Measure early and keep a fallback target ready.
27. **FR-02**: the server timezone and the PHP `intl` extension may not be what you expect. Set the timezone in code. Kazakhstan has used UTC+5 since 2024, and older timezone data on the server may still say UTC+6. Put the day and month names in the `lang/*.php` files instead of relying on `intl`.
28. **AC-07**: there is no cron, so the 15-minute block has to be checked by timestamp on each request. Make sure the IP address you count by is really the visitor's.
29. **NFR-05**: deployment is by FTP only. Keep the DB config file out of git and protect it with `.htaccess` or put it outside `htdocs`. HTTPS needs SSL turned on in the control panel plus a forced redirect. On a custom domain, check that the certificate renews.
30. **General**: free accounts have limits on processes and hits and can be suspended. The host doesn't promise backups, so take your own backups (see point 23).
```

### My evaluation

<!-- Write below this line -->

Most points were right and useful. I used them to make the requirements clearer before the design, without changing any ID. I added the Kazakh and Russian date form and Almaty time to FR-02, the cookie time to FR-05, the exact tag list to FR-08, the fallback order to FR-09, the input rules and the spam trap to FR-10, drafts to FR-07, the per-IP limit and session rules to NFR-05, and NFR-08 for UTF-8. I added AC-10, AC-11 and AC-12. Point 24 (no PHP mail on InfinityFree) and point 25 (the anti-bot check) I will check on the real host. I did not add pagination now (point 22), I put it in the backlog as could. The answer did not see my baseline, so some points repeat things that are already in 2.1.

---

## Exchange 2

| | |
| --- | --- |
| Phase (planning / implementation / testing / debugging / refactoring / review) | implementation |
| Tool and model | Claude Code (claude -p, a new chat), Claude Opus 5.5 |
| Date | 2026-12-06 |
| Context given (files, requirements, constraints) | A folder with context/requirements.md (report section 2), context/design.md (report section 4), the three diagrams and the two wireframes from design/, my facts, the stack and the constraints in the prompt. The chat could only read and write files, it had no shell. |

### Prompt

```text
Build the first version of my personal blog website into the folder site/ in this directory. Read context/requirements.md (my FR, NFR, user stories and acceptance criteria), context/design.md (sitemap, architecture, design decisions) and the diagrams and wireframes in context/ before you write code, and follow them.

Facts about me (use only these, do not invent anything else about me): Karim Aliyev; KBTU (Kazakh-British Technical University), Information Systems, 3rd year; school: Lyceum No. 71 with a physics and maths focus; interests: chess, films, music, reading (articles and books); contact e-mail karimaliyev@proton.me. No photo, no phone, no address, no student ID, no grades.

Stack and constraints: PHP 8 and MySQL on free InfinityFree hosting, plain HTML, CSS and JavaScript, no framework, no Composer, no npm, no build step, no CDN, system fonts only. Use PDO with prepared statements. The database DSN comes from config.php so that I can use SQLite locally and MySQL on the host; write SQL that works on both, and give a schema file for MySQL (utf8mb4) and one for SQLite. Put config.example.php in the repo and add config.php to .gitignore. Admin password only as a password_hash() in config.php. Time zone Asia/Almaty.

Structure: one PHP file per page (index.php, post.php, about.php, contact.php, privacy.php, 404.php, admin/login.php, admin/index.php, admin/edit.php, admin/logout.php), shared code in inc/ (bootstrap.php, header.php, footer.php, i18n, Auth, Csrf, Sanitizer, PostRepository, MessageRepository, DateFormatter), texts in lang/kk.php, lang/ru.php, lang/en.php, assets in assets/ (style.css, editor.js, nav.js). Every UI string, validation message, button and the page titles and meta descriptions in all three languages. The post date line in the style "Sunday, December 6th, 2026 · 8:13pm" for English and the native forms for Kazakh and Russian, with month and day names in the language files (do not depend on the intl extension). The admin editor has a live preview that updates while typing, using the same tag allow-list as the server. Protect inc/, lang/, sql/ and config.php from direct web access with .htaccess.

Also write site/README.md (what it is, how to run locally with php -S, how to deploy to InfinityFree, licences) and site/AGENTS.md (scope, commands, conventions, acceptance criteria). When you finish, list the files you made and anything you could not do.
```

### Response

```text
I've written the whole first version into `site/`, but none of it has been run. This session had no shell, so PHP never executed: no `php -l`, no `php -S`, no browser checks and no Lighthouse. Please run these first:

cd site && find . -name '*.php' -print0 | xargs -0 -n1 php -l
php -S localhost:8000 router.php

Then go through the acceptance-criteria table in `site/AGENTS.md` (AC-01 to AC-12).

## Files I made

**Pages:** `index.php`, `post.php`, `about.php`, `contact.php`, `privacy.php`, `404.php`, `admin/login.php`, `admin/index.php`, `admin/edit.php`, `admin/logout.php`

**inc/:** `bootstrap.php`, `helpers.php`, `i18n.php`, `header.php`, `footer.php`, `Auth.php`, `Csrf.php`, `Sanitizer.php`, `PostRepository.php`, `MessageRepository.php`, `DateFormatter.php`

**lang/:** `kk.php`, `ru.php`, `en.php`. All three have the same 166 keys, and I checked that every text key used in the code exists. They hold every UI string, title and meta description, plus the month and weekday names and the date pattern for each language.

**assets/:** `style.css`, `nav.js`, `editor.js`, `favicon.svg`

**sql/:** `schema.mysql.sql` (utf8mb4) and `schema.sqlite.sql`

**Config and protection:** `config.example.php`, `.gitignore` (lists `config.php` and the SQLite files), `.htaccess`, plus `inc/.htaccess`, `lang/.htaccess`, `sql/.htaccess` and `data/.htaccess`

**Docs:** `README.md`, `AGENTS.md`

## Things I added that you didn't list
- **`inc/helpers.php`:** shared helpers (escaping, URLs, database connection, session, layout functions), so `bootstrap.php` stays short.
- **`router.php`:** only for `php -S`. It blocks `inc/`, `lang/`, `sql/`, `data/` and `config.php` locally the same way `.htaccess` does on the host.
- **`data/`:** where the local SQLite file goes. It is protected, kept out of git and should not be uploaded.
- **Live preview:** the server prints the tag allow-list from `Sanitizer` into the editor page, so the preview and the server use the same list.
- **Pagination:** the feed shows 10 posts per page.
- **Deleting a post** goes through a confirmation page, so it works without JavaScript. Deleting a message uses a browser confirm dialog.
- **Times** are stored in UTC and always shown in Asia/Almaty time.

## What I couldn't do or you should check
1. **Nothing was executed** (see the top), including the live hosting setup.
2. **The Cyrillic spelling of your name.** I used "Карим Алиев" in both the Kazakh and Russian files. Change it if you spell it differently.
3. **Translations.** A native speaker should proofread the Kazakh and Russian texts. Your requirements list wrong translations as a risk.
4. **HTTPS detection on InfinityFree.** It checks `HTTPS`, port 443 and `X-Forwarded-Proto`, but I haven't confirmed which one InfinityFree sends. If `force_https => true` causes a redirect loop, the README says how to check.
5. **Time zone data.** Almaty has been UTC+5 since March 2024, and PHP needs time-zone data from 2024 or later to show that. The README has a one-line command to check.
6. **No e-mail alerts.** As your FR-10 says, InfinityFree blocks PHP `mail()`, so messages are only saved in the database.
7. **No sample posts.** Writing them would have meant inventing content about you.
8. **No code licence.** I didn't choose one. The README says all rights are reserved until you add a `LICENSE` file, and that there is no third-party code.
```

### My evaluation

<!-- Write below this line -->

The response is the summary the chat printed at the end; the code it wrote is the commit d7f2d7f (40 files in site/), committed unchanged. I removed only the two lines with three backticks around the shell commands, because they break this file; the text is not changed. What was right: all pages, the language files with the same keys, the sanitizer, CSRF, the login limit, the protected folders and the live preview worked on the first run with php -S, and php -l found no syntax errors. It did not invent any facts about me and said so (point 7). What was wrong or missing: the title was required for every post, but I want diary posts with only a date on top, so I made the title optional. It did not write that I started in 2024. The Kazakh date order and some Kazakh words were not natural (see section 6.2). It added pagination, which was only a could item, I kept it. I verified it by running the site locally in Chrome, by curl on every page and by a post with a script tag.

---

## Exchange 3

| | |
| --- | --- |
| Phase (planning / implementation / testing / debugging / refactoring / review) | |
| Tool and model | |
| Date | |
| Context given (files, requirements, constraints) | |

### Prompt

```text
(paste here)
```

### Response

```text
(paste here)
```

### My evaluation

<!-- Write below this line -->

---

## Exchange 4

| | |
| --- | --- |
| Phase (planning / implementation / testing / debugging / refactoring / review) | |
| Tool and model | |
| Date | |
| Context given (files, requirements, constraints) | |

### Prompt

```text
(paste here)
```

### Response

```text
(paste here)
```

### My evaluation

<!-- Write below this line -->

---

## Exchange 5

| | |
| --- | --- |
| Phase (planning / implementation / testing / debugging / refactoring / review) | |
| Tool and model | |
| Date | |
| Context given (files, requirements, constraints) | |

### Prompt

```text
(paste here)
```

### Response

```text
(paste here)
```

### My evaluation

<!-- Write below this line -->

---

## Exchange 6

| | |
| --- | --- |
| Phase (planning / implementation / testing / debugging / refactoring / review) | |
| Tool and model | |
| Date | |
| Context given (files, requirements, constraints) | |

### Prompt

```text
(paste here)
```

### Response

```text
(paste here)
```

### My evaluation

<!-- Write below this line -->
