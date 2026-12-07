# AGENTS.md: Karim's blog

Instructions for people and AI agents who change this code. Read `../report.md` sections 2 and 4
and the diagrams in `../design/` first. They are the source of truth for FR, NFR and acceptance criteria.

## Scope

- A personal blog for Karim Aliyev on InfinityFree with PHP 8 and MySQL. It has a feed, post pages, a photo
  gallery (photo pages with ‹ › and the ← → keys), About, Contact, Privacy and 404 pages, plus an admin area
  (login; Post: editor with live preview and the post list; Photos: upload, GPS place, avatar;
  Messages; logout).
  Every page is in three languages: kk, ru and en. A post is one HTML text with no title and a date and time
  field (now for a new post, editable), shown as written in every language (not translated).
- **In scope:** the files in this folder.
- **Out of scope / never add:** visitor comments, likes or accounts; analytics, trackers, third-party
  cookies, CDNs, other web fonts, frameworks, other external services (the one exception: the admin photo
  upload asks OpenStreetMap Nominatim for a place name; CSP connect-src allows it only on /admin/), Composer, npm or any build step; sending e-mail (`mail()` does not work
  on InfinityFree).
- **Personal data:** only these facts about the owner may appear: the name Karim Aliyev; KBTU, Information
  Systems, 3rd year; Lyceum No. 71 (physics and maths); interests chess, films, music and reading (articles
  and books); e-mail karimaliyev@proton.me. Never add a photo, phone number, address, student ID, grades or
  documents, and never invent other facts. Photos: only the ones the owner uploads in `/admin/photos.php`;
  the avatar is the photo the owner chose there. A photo has a publication date and a place ('' = unknown).

## Commands

```sh
cd site
cp config.example.php config.php                       # then fill it in, never commit it
php -r '$db = new PDO("sqlite:data/blog.sqlite"); $db->exec(file_get_contents("sql/schema.sqlite.sql"));'
php -r 'echo password_hash(trim(fgets(STDIN)), PASSWORD_DEFAULT), PHP_EOL;'   # admin hash for config.php
php -S localhost:8000 router.php                       # run locally
find . -name '*.php' -print0 | xargs -0 -n1 php -l     # syntax check all PHP files
```

Deployment: upload the contents of `site/` (without `data/`) to `htdocs/` and import `sql/schema.mysql.sql`
in phpMyAdmin (see README.md).

## Conventions

- **One PHP file per page.** Each page starts with `declare(strict_types=1);` and
  `require_once __DIR__ . '/inc/bootstrap.php';` (in `admin/`, `dirname(__DIR__)`).
  Use `page_header([...])` and `page_footer()` for the layout. Do not copy header or footer markup.
- **Admin pages** call `Auth::fromConfig()->requireLogin()` before anything else, including POST handling.
- **Texts:** every string the user sees, including page titles, meta descriptions, validation messages and
  button labels, goes in `lang/kk.php`, `lang/ru.php` and `lang/en.php` with **the same key in all three**.
  Read texts with `t('key', ['param' => ...])` or `t_list('key')`. Never hard-code UI text in PHP or JS.
  Kazakh text must keep its letters (ә ғ қ ң ө ұ ү һ і), and all files are UTF-8 without a BOM.
- **Dates:** the database stores UTC (`Y-m-d H:i:s`, made in PHP, never `NOW()`). Show dates only through
  `DateFormatter` (Almaty time, fixed UTC+5 as `Etc/GMT-5`). Month and weekday names and the pattern live in the language files. Do not
  use the intl extension. `assets/editor.js` mirrors the same tokens.
- **SQL:** only in `PostRepository`, `MessageRepository`, `PhotoRepository` and `Auth`, always as PDO prepared statements with
  bound values. Write portable SQL that runs on both MySQL and SQLite. If you change the schema, update
  **both** `sql/schema.mysql.sql` (utf8mb4) and `sql/schema.sqlite.sql`.
- **Output:** escape every value with `e()`. The only raw HTML is post bodies that have just gone through
  `Sanitizer::clean()`. It runs on save **and** on display.
- **HTML allow-list:** it is defined only in `Sanitizer` (`TAGS`, `ATTRIBUTES` and the rest). The editor
  preview reads it from `Sanitizer::rules()` as JSON. If you change the PHP rules, keep `cleanUrl()` and
  `cleanChildren()` in `assets/editor.js` working the same way.
- **Forms that change data** include `Csrf::field()` and check `Csrf::verifyRequest()`. Use POST, then
  redirect (PRG).
- **JS and CSS:** use plain ES5-style JavaScript with no inline scripts or `style=""` attributes (the CSP
  forbids them). All styles go in `assets/style.css`. The only fonts are the self-hosted Unbounded (logo, headings, menu,
  dates) and Onest (all other text, and the Kazakh letters Unbounded lacks) in `assets/fonts/` (SIL OFL);
  never load fonts from a CDN. Pages must work from 360 to 1920 px
  without horizontal scroll and with the keyboard only.
- **Secrets:** `config.php` and `data/*.sqlite` stay out of git. The password exists only as a
  `password_hash()`.
- **Protected paths:** `inc/`, `lang/`, `sql/`, `data/` and `config.php` are denied in `.htaccess` (and in
  `router.php` locally). New private folders need the same.
- **Uploads:** only `ImageStore` writes to `uploads/`. It re-encodes every photo with GD (no EXIF or GPS is kept)
  and uses random names; `uploads/.htaccess` and `router.php` serve only those names. Posts may use a gallery
  photo as `<img src="/uploads/<name>" alt="...">` (Sanitizer `local`). Never upload `uploads/` from git: the
  photos exist only on the host.

## Acceptance criteria

Check these by hand before every release. IDs match `../report.md` section 2.3.

| ID | How to check |
| --- | --- |
| AC-01 | `/about.php` shows Karim Aliyev, Information Systems, KBTU, 3rd year, Lyceum No. 71 and chess, films, music, reading. |
| AC-02 | With 3 published posts on different dates, `/` lists them newest first, and each starts with a date line like `Sunday, December 6th, 2026, 8:13pm` (kk: `2026 жылғы 6 желтоқсан, жексенбі, 20:13`, ru: `воскресенье, 6 декабря 2026, 20:13`). |
| AC-03 | On `/post.php?id=N` in English, clicking ҚАЗ opens the same post with `<html lang="kk">`, and the next page is still Kazakh (cookie `lang`, 1 year). |
| AC-04 | In `/admin/edit.php`, typing `<b>Hi everybody</b>` shows bold text in the preview at once. After *Publish* the post is on `/`. |
| AC-05 | A post saved with `<script>alert(1)</script><p onclick="x()">t</p><a href="javascript:x()">l</a>` has no script, no onclick and no javascript: link in the page source. |
| AC-06 | When logged out, `GET /admin/` and a `POST /admin/edit.php` redirect to `/admin/login.php`, and nothing is saved. |
| AC-07 | After 5 wrong passwords from one IP, the 6th try (even with the right password) shows the "blocked" message for 15 minutes. |
| AC-08 | Contact form with an empty message or a bad e-mail shows the error in the current language and saves nothing. Valid data shows the thank-you message and the message appears in `/admin/messages.php`. |
| AC-09 | At 375 px width no public page scrolls sideways, and the menu button opens Home / Gallery / About / Contact. |
| AC-10 | A draft is not in the feed and `/post.php?id=<draft>` shows the 404 page. |
| AC-11 | A message containing `<b>hi</b>` is shown in `/admin/messages.php` as the literal text `<b>hi</b>`. |
| AC-12 | After *Log out*, opening `/admin/` shows the login page. |
| AC-13 | A JPEG uploaded in `/admin/photos.php` with a date and an empty place is in `/gallery.php`; its page shows the date line and "Place unknown", and ‹ › and the ← → keys open the newer and older photo. The saved file has no EXIF. |
| AC-14 | *Choose the avatar* (or *Make it the avatar* on a photo's page) shows the photo in the About card on `/` and on `/about.php`; deleting that photo removes the avatar. A file that is not an image is refused. |

Also check NFR-03 and NFR-06 with Lighthouse (accessibility ≥ 90 on home, post and contact; performance ≥ 90 on
desktop home) and NFR-08 by saving and reading a post with `ә ғ қ ң ө ұ ү һ і`.
