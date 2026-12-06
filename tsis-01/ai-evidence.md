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
| Phase (planning / implementation / testing / debugging / refactoring / review) | review |
| Tool and model | Claude Code (claude -p, a new chat, read-only tools), Claude Opus 5.5 |
| Date | 2026-12-07 |
| Context given (files, requirements, constraints) | A copy of site/ at the first output (commit d7f2d7f) and requirements.md (report section 2: FR, NFR, stories, AC). The prompt has the repository map and the four review areas. The chat could only read files. |

### Prompt

```text
You are reviewing the code of my personal blog website in the folder site/ (PHP 8 + MySQL/SQLite through PDO, plain HTML, CSS and JS, hosted on free InfinityFree). My requirements are in requirements.md (FR-01..FR-12, NFR-01..NFR-08, user stories US-01..US-07 and acceptance criteria AC-01..AC-12). Repository map: pages in site/*.php and site/admin/*.php, shared code in site/inc/ (Auth, Csrf, Sanitizer, PostRepository, MessageRepository, DateFormatter, i18n, helpers, header, footer), texts in site/lang/kk.php, ru.php, en.php, assets in site/assets/, schemas in site/sql/.

Review the code against: 1) my requirements and acceptance criteria (say which FR, NFR or AC is not met), 2) security (XSS, the HTML sanitizer, CSRF, SQL injection, session and login handling, the login attempt limit, secrets, .htaccess protection), 3) accessibility (labels, alt, contrast, keyboard, lang attributes), 4) maintainability (duplication, dead code, structure). Do not change any files. Give a numbered list of findings, most important first. For each finding give the file and line, what is wrong, why it matters, and a concrete fix. Mark each one as high, medium or low.
```

### Response

```text
I found no high-risk XSS or SQL injection problem. The most serious issue is that the 5-tries login limit can be bypassed with parallel requests. This was a read-only review and I changed no files. I also did not run the site, Lighthouse or the acceptance tests, so the accessibility and performance points are judged from the code only.

## Findings, most important first

**1. High: the login limit can be bypassed with parallel requests (NFR-05, AC-07)**
`site/inc/Auth.php:46-65`. `attempt()` first checks the counter (`secondsBlocked`, line 48), then runs `password_verify` (line 56, which takes about 50–100 ms), and only then saves the failure (line 65). If an attacker sends 50 requests at the same time, each from its own session and CSRF token, all 50 read "fewer than 5 failures" before any of them is saved. They get 50 guesses instead of 5. This defeats the control for your top risk, "someone could break the admin login".
**Fix:** save the try first, then count, then check the password:
$attemptId = $this->recordFailure($ip);                    // reserve this try first
if ($this->countRecent($ip, $now) > LOGIN_MAX_FAILURES) {  // > 5, so the 5th try can still succeed
    $this->deleteAttempt($attemptId);                      // blocked tries don't extend the block
    return ['status' => self::BLOCKED, ...];
}
if (password_verify(...)) { $this->clearFailures($ip); ... }

**2. Medium: the block can last much less than 15 minutes (AC-07)**
`site/inc/Auth.php:103`. `end($rows)` is the *oldest* of the last 5 failures, so the block ends 15 minutes after the first failure, not the fifth. Failures at 0:00, 0:03, 0:06, 0:09 and 0:14 block the IP for only about 1 minute. AC-07 says 15 minutes.
**Fix:** use the newest failure instead: `$newest = strtotime(reset($rows) . ' UTC'); return max(0, $newest + LOGIN_BLOCK_SECONDS - $now);`. After that time, all 5 rows have left the window, so the counter starts again from zero.

**3. Medium: HTTPS-only and the Secure cookie depend on one setting (NFR-05)**
`site/config.example.php:28`, `site/inc/helpers.php:66-69` and `77-88`, `site/.htaccess`.
- The redirect to HTTPS and the Secure flag on the session cookie only happen when `force_https` is true, or when HTTPS is detected. The example config has it set to false.
- The redirect is done in PHP, so CSS, JS and the favicon are still served over plain HTTP.
- `is_https()` trusts `X-Forwarded-Proto`, which the client can set itself.

If you forget the setting, you could log in with a cookie that has no Secure flag.
**Fix:**
- Add a server-level redirect to `.htaccess`, then test it on InfinityFree:
  RewriteEngine On
  RewriteCond %{HTTPS} !=on
  RewriteCond %{HTTP:X-Forwarded-Proto} !=https
  RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
- In `Auth::attempt()`, refuse to log in when `!cookie_secure() && !config('debug')`.

**4. Medium: the date line depends on the host's time-zone data (FR-02)**
`site/inc/bootstrap.php:13`, used in `DateFormatter.php:89,108,114` and `footer.php:9`. Almaty moved to UTC+5 on 1 March 2024. A host with tzdata older than 2024a still uses +6, so every post would show the wrong hour. Your README warns about this, but nothing in the code guarantees it.
**Fix:** use `const APP_TIMEZONE = 'Etc/GMT-5';`. This is a fixed UTC+5 zone in every tzdata version (the minus sign is the POSIX convention). `date_default_timezone_set` accepts it and `DATE_ATOM` prints `+05:00`. Kazakhstan has no daylight saving time, so nothing is lost.

**5. Medium: images get empty alt text automatically (NFR-03 "every image has alt text")**
`site/inc/Sanitizer.php:38` (`DEFAULTS` adds `alt=""`) and `site/admin/edit.php:84-100` (no check). An image without alt is saved with `alt=""`, which marks it as decorative. Screen readers then skip it. Lighthouse passes this, but the requirement is not met.
**Fix:** in `edit.php` after `Sanitizer::clean()`, add `if (str_contains($cleanBody, ' alt=""')) $errors['body_'.$code] = t('validation.img_alt_missing', ...)`. The sanitizer always writes attributes in the same form, so this check is reliable. Add the new key to all three language files.

**6. Medium: images from other sites conflict with "no third-party cookies" (NFR-04)**
`site/inc/Sanitizer.php:33` and the CSP `img-src https:` in `helpers.php:98`. Any https image host can set or read cookies and see the reader's IP and the page they came from. Chrome still sends third-party cookies by default. The privacy page (`lang/en.php:134`) mentions the IP but not cookies.
**Fix:**
- Preferred: host the images yourself and only allow your own host in `cleanUrl()` for `img`. Then tighten the CSP to `img-src 'self'`.
- At minimum: have the sanitizer add `referrerpolicy="no-referrer"` to every `<img>`. These are server-made attributes, not user input, so FR-08 still holds. Also update the privacy text.

**7. Low: the contact form has no rate limit, and the admin list stops at 500 messages (FR-10)**
`site/contact.php:28-31`, `site/inc/MessageRepository.php:28`. The trap field only stops very simple bots. A script that fills in the CSRF token can store thousands of messages on a free host with a small database quota. Messages after the first 500 do not appear in the admin area, so you cannot read or delete them there.
**Fix:**
- Limit messages per IP, for example 5 per hour, with the same table pattern as `login_attempts`.
- Show the total count in the admin area and add paging, or "delete all older than…".

**8. Low: the heading order jumps on post pages (NFR-03, Lighthouse "heading-order")**
`site/inc/helpers.php:264` together with `Sanitizer::TAGS`. On `post.php` the title is an `h1`, and the post's `<h3>` subheadings come right after it, skipping `h2`. Lighthouse may lower the post-page score.
**Fix:** on single post pages, write `h3` from the body as `h2` (add a "single" flag to `clean()` or do it in `render_post`). Or make the single-page title `h1` and the feed titles `h2`, and allow `h2` in posts.

**9. Low: the Blog link is marked as the current page on post pages**
`site/post.php:21` with `header.php:15`. `aria-current="page"` tells screen readers that the Blog link *is* this page, which is not true on a post.
**Fix:** let `header.php` output `aria-current="true"` (or `location`) when `$page['active_parent']` is set, and pass that from `post.php`.

**10. Low: language-dependent pages have no `Vary` or `Cache-Control` header**
`site/inc/helpers.php:90-103`. The same URL gives kk, ru or en depending on the cookie or `Accept-Language`. A cache in between could serve the wrong language, which breaks AC-03.
**Fix:** in `send_security_headers()`, add `header('Vary: Cookie, Accept-Language');` and `Cache-Control: private, no-cache` for HTML pages.

**11. Low: older posts can be more than 2 clicks from home (NFR-02)**
`site/index.php:8`. Once there are more than 20 posts, a post on page 3 needs 3 clicks.
**Fix:** add page-number links (1 2 3 …) instead of only Newer/Older, or an archive page linked from the header.

**12. Low: logout ignores a failed CSRF check without telling you**
`site/admin/logout.php:12`. An expired token just shows the form again with no message. You might think you logged out when you did not (AC-12).
**Fix:** on a POST with a bad token, show `t('error.csrf')` in a `role="alert"` box.

**13. Low: language names are in two places, one of them outside the language files (NFR-07)**
`site/inc/i18n.php:16-20` (`LABELS`) and `lang/*.php` (`lang.name.*`). `edit.php` uses both: line 73 gives the error "title missing for: Kazakh", while line 214 labels the field "Қазақша". NFR-07 and AGENTS.md say all UI text belongs in the language files.
**Fix:** move the short and full names into the language files, or say in AGENTS.md that these native names are an intended exception. Use one source in `edit.php`.

**14. Low: your personal facts are stored twice**
`site/index.php:61-69` uses `person.*` and `interest.*`, while `about.php:26` uses `about.interests` and `about.study_text`. If you change one, the home page and the About page will disagree (AC-01).
**Fix:** use `t_list('about.interests')` (or one shared key) on both pages.

**15. Low: validation limits are repeated in several places**
- `contact.php:81,90,100` hard-codes `100`, `254`, `10` and `2000`, which also exist as constants in `MessageRepository.php:10-13`.
- `edit.php:16` has `TITLE_MAX = 200`, which matches `VARCHAR(200)` in the schema.
- The language files repeat the numbers too (`en.php:89,101,105,110`).

Changing one limit means editing up to six files.
**Fix:** print the constants into the form markup, and pass the numbers into the texts as `{max}` placeholders.

**16. Low: dead and duplicated layout code**
- `admin/index.php:25`: the `'saved' => 'dash.saved'` message is never used, because no redirect sends `done=saved`. Its key also sits in all three language files.
- `edit.php:141`: `'scripts'` is passed to `page_header()`, which ignores it. The scripts are passed again to `page_footer()` (lines 162 and 259).
- `privacy.php:41`: `active` has to be passed to both the header and the footer.

**Fix:** remove the unused message. Make `page_header()` store `$page` in a static variable so that `page_footer()` reuses it.

**17. Low: the error-display code is copied between contact.php and edit.php**
`contact.php:36-39,60-74` and `edit.php:124-131,175-188` each build the error summary, the field errors and the `aria-describedby` markup in a slightly different way.
**Fix:** move them into helpers (`field_error()`, `field_aria()`, `error_summary()`) in `inc/` and use them in both pages.

**18. Low: HTML template inside helpers.php, and the post is sanitized twice per request**
`helpers.php:260-283`. `render_post()` is a template stored among helper functions. `post.php:16` and `helpers.php:266` both run `Sanitizer::clean()` on the same body.
**Fix:** move the template to `inc/post-card.php`, and sanitize once in `post.php` and pass the result in.

**19. Low: references to a `context/` folder that does not exist here**
`AGENTS.md:3`, `README.md:15` and `admin/edit.php:3` point to `../context/requirements.md`, `design.md` and `sequence-publish.puml`. In this repository, `requirements.md` is in the root and there is no `context/` folder.
**Fix:** correct the paths, or add the folder.

**20. Low: post images have no size, lazy loading or async decoding (NFR-06)**
`Sanitizer.php:145-146`. Images without a size make the page jump while loading, and images further down the feed load right away.
**Fix:** have the sanitizer add `loading="lazy" decoding="async"` as fixed attributes made by the server.

**21. Low: the owner e-mail is a constant in code**
`bootstrap.php:17`. It is not a secret, but it is content mixed with code.
**Fix:** move it to the config file or to one language key.

**22. Low: editor backup files are not blocked**
`.htaccess:22` blocks `.bak` and `.swp`, but not `config.php~`, `config.php.save` or `config.php.orig`. An editor could leave one of these on the host, and the database password would be readable.
**Fix:** extend the pattern with `|~$|\.(orig|save|old|tmp)$`.

**23. Low: the per-IP limit needs a check on the real host**
`helpers.php:111-116`.
- If InfinityFree's front proxy appears as `REMOTE_ADDR`, all visitors share one counter. Five wrong tries by anyone would then lock you out.
- With IPv6, an attacker can change address easily, so the limit per IP is weak.

**Fix:** log `REMOTE_ADDR` once on the host to confirm it is the visitor's IP. Also add a global cap, for example 50 failures per hour across all IPs.

## Checked and OK
- **Output escaping:** the code consistently uses `e()`, and `json_for_html` is safe.
- **Sanitizer:** it rebuilds the HTML from scratch, so it covers AC-05. The `javascript:` and control-character tricks are handled in both PHP and JS.
- **SQL:** every query is a prepared statement.
- **CSRF:** every form that changes data has a token.
- **Session:** the session id changes at login, there is strict mode and a 30-minute idle timeout, and `requireLogin` runs before any POST handling (AC-06, AC-12).
- **Messages:** they are shown as plain text (AC-11).
- **Drafts:** they give a 404 (AC-10).
- **Character set:** utf8mb4 is set (NFR-08).
- **AGENTS.md:** it has all four sections required by NFR-07.
- **Colour contrast:** it looks fine in both light and dark mode.
- **Labels and keyboard:** form labels, the skip link and the keyboard handling of the menu and the editor tabs are correct.
```

### My evaluation

<!-- Write below this line -->

I removed only the lines with three backticks around the code examples, the text is the same. The review was useful and did not invent problems: I checked each important finding in the code before I acted. Finding 1 (parallel requests pass the login limit) is real: the failure was saved only after password_verify. Finding 2 is real: end() on a list sorted newest first gives the oldest try. I accepted 1, 2, 4, 10, 16, 19 and 22, accepted 5 with my own message text, and took only a part of 6 (no-referrer and lazy loading, not only my own images, because I cannot upload images from the admin area). I rejected 11 and 13. I checked 1 and 2 with curl: 5 wrong passwords block the login, and the right password on the 6th try is blocked too. Finding 3 (HTTPS redirect in .htaccess) I tested on the real host first. The details are in report section 8.3.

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
