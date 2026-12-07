# Karim's blog

A personal blog for Karim Aliyev in three languages (Kazakh, Russian, English).
Plain PHP 8 and MySQL for free InfinityFree hosting, with no framework, Composer, npm, build step or CDN. Two self-hosted fonts (Unbounded and Onest).

- **Public pages:** a blog feed (newest first, every post starts with a date line such as
  `Sunday, December 6th, 2026, 8:13pm`), a page for each post, About me, Contact (form), Privacy and 404.
- **Gallery:** `/gallery.php` shows all photos, newest first. A photo page shows the publication date and the
  place (or "Place unknown"), with ‹ › links, the ← → keys and swiping on phones.
- **Admin area** (`/admin/`, owner only), three tabs:
  - *Post*: the editor with a live preview next to it and an HTML help pop-up; under it all posts (a click
    opens a post, tick boxes delete several at once).
  - *Photos*: a drop zone for JPEG, PNG or WebP up to 10 MB, a publication date and a place that is filled
    from the photo's GPS through OpenStreetMap (it can be changed); the list of photos with a copy button for
    the image tag, *Choose the avatar*, and tick boxes to delete.
  - *Messages*: the contact messages as plain text, with tick boxes to delete.
  Success messages appear as small notices at the bottom right.
- **Security:** the password is stored only as a `password_hash()`, every form that changes data has a CSRF
  token, all SQL uses PDO prepared statements, and post HTML goes through a server-side allow-list.
  After 5 wrong passwords an IP is blocked for 15 minutes. The session cookie is HttpOnly, SameSite=Lax and
  Secure (on HTTPS) and ends after 30 minutes without activity.

The requirements and design are in `../report.md` (sections 2 and 4) and `../design/` (UML and wireframes).

## Folder structure

```text
site/
├── index.php  post.php  about.php  contact.php  privacy.php  404.php
├── admin/       login.php  index.php  edit.php  photos.php  logout.php
├── inc/         bootstrap.php, helpers.php, i18n.php, header.php, footer.php,
│                Auth.php, Csrf.php, Sanitizer.php, PostRepository.php,
│                MessageRepository.php, PhotoRepository.php, ImageStore.php, DateFormatter.php
├── lang/        kk.php  ru.php  en.php   (every UI text, title and meta description)
├── assets/      style.css  nav.js  editor.js  gallery.js  favicon.svg
├── sql/         schema.mysql.sql  schema.sqlite.sql
├── gallery.php  photo.php   public gallery and one photo
├── uploads/     gallery photos (only .htaccess is in git; photos live on the host)
├── data/        local SQLite file only (not uploaded, not in git)
├── config.example.php   copy to config.php (config.php is in .gitignore)
├── router.php   only for the local PHP built-in server
└── .htaccess    (+ inc/.htaccess, lang/.htaccess, sql/.htaccess, data/.htaccess)
```

## Run locally

You need PHP 8.0 or newer with the `pdo_sqlite`, `dom` and `gd` extensions (`exif` is optional: it turns
phone photos the right way up). To upload photos bigger than 2 MB locally, start the server with
`php -d upload_max_filesize=10M -d post_max_size=12M -S localhost:8000 router.php`.

```sh
cd site
cp config.example.php config.php

# 1. Create the SQLite database from the schema
php -r '$db = new PDO("sqlite:data/blog.sqlite"); $db->exec(file_get_contents("sql/schema.sqlite.sql")); echo "ok\n";'

# 2. Make the admin password hash: type the password, press Enter, copy the line it prints
php -r 'echo password_hash(trim(fgets(STDIN)), PASSWORD_DEFAULT), PHP_EOL;'
#    Paste it into config.php inside SINGLE quotes: 'admin_password_hash' => '$2y$10$...',
#    Optional: set 'debug' => true while developing.

# 3. Start the built-in server (router.php does what .htaccess does on Apache)
php -S localhost:8000 router.php
```

Then open <http://localhost:8000/> for the blog and <http://localhost:8000/admin/> for the admin area.

To look at the admin area on your own computer without typing the password, start the server with the
local-only router in `tsis-01/dev/` instead (it lives outside `site/`, so it is never uploaded; it logs in
only requests from 127.0.0.1 and only under `php -S`):

```sh
php -S localhost:8000 ../dev/router.php
```

Locally the site runs over plain HTTP, so the session cookie does not get the `Secure` flag.
On the host, `force_https => true` adds it every time.

### Quick checks

- `http://localhost:8000/inc/helpers.php`, `/lang/en.php`, `/sql/schema.mysql.sql`, `/config.php` give 404.
- `http://localhost:8000/post.php?id=999` gives the 404 page in the current language.
- Lint all PHP files: `find . -name '*.php' -print0 | xargs -0 -n1 php -l`

## Deploy to InfinityFree

1. **Create an account and a site.** Sign up at infinityfree.com, then create a hosting account with a free
   subdomain, for example `karim.lovestoblog.com`.
2. **Turn on HTTPS.** In the control panel open *SSL Certificates*, get the free certificate for the
   subdomain and wait until it is active.
3. **Create the database.** Open *MySQL Databases* and create a database. Write down the host
   (`sqlXXX.infinityfree.com`), the database name (`if0_XXXXXXXX_blog`), the user (`if0_XXXXXXXX`) and the
   password (shown in the account details).
4. **Import the schema.** Open phpMyAdmin for that database, go to *Import* and upload
   `sql/schema.mysql.sql`. This creates the utf8mb4 tables `posts`, `photos`, `settings`, `messages` and
   `login_attempts`. Importing it again later is safe (`CREATE TABLE IF NOT EXISTS`): do that after an update
   that adds tables.
5. **Write config.php on your computer** from `config.example.php`:
   ```php
   'db_dsn'  => 'mysql:host=sqlXXX.infinityfree.com;dbname=if0_XXXXXXXX_blog;charset=utf8mb4',
   'db_user' => 'if0_XXXXXXXX',
   'db_pass' => '...',
   'admin_password_hash' => '$2y$10$...',   // single quotes
   'base_path' => '',
   'force_https' => true,
   'debug' => false,
   ```
6. **Upload.** Use the online File Manager or FTP (FileZilla, with the details from *FTP Details*). Upload
   everything inside `site/` into `htdocs/`, including the `.htaccess` files (also `uploads/.htaccess`), `config.php` and `sql/`
   (sql/ is protected by its own .htaccess). **Do not** upload `data/` or any `.sqlite` file. You do not need
   to upload `README.md`, `AGENTS.md` or `router.php`, but they are blocked anyway if you do.
7. **Check.** Open `https://<your-subdomain>/`, log in at `/admin/`, publish a test post, and check that
   `/inc/helpers.php`, `/config.php` and `/sql/schema.mysql.sql` are not reachable.

If you ever put the site in a sub-folder instead of `htdocs/`, set `base_path` (for example `'/blog'`) and
change `ErrorDocument` and the `RedirectMatch` line in `.htaccess` to match.

### InfinityFree notes

- PHP `mail()` does not work there, so contact messages are saved in the database and read in `/admin/`.
- InfinityFree puts a short JavaScript check in front of sites to stop bots. Real browsers pass it.
  Scripts such as curl and some checkers may not.
- Upload `.htaccess` files in **text/ASCII** mode. `php_value` lines are not allowed in `.htaccess` there,
  so all PHP settings are made in code instead.
- Time zone: Almaty is UTC+5 since 1 March 2024. The site uses the fixed zone `Etc/GMT-5` (that is UTC+5),
  so it does not depend on how new the host's time-zone data is.
- The login limit uses `REMOTE_ADDR` only, because forwarded headers can be faked.
- HTTPS is detected from `$_SERVER['HTTPS']`, port 443 or `X-Forwarded-Proto`. If the site ever ends up in
  a redirect loop after you set `force_https => true`, set it back to `false` and use `phpinfo()` to see which
  of those the host sends.

## Writing posts

Log in at `/admin/` and choose *New post*. Every language tab has its own title and HTML text.
Leave a language empty if you do not write that version. Visitors then see the first version that exists,
in the order English, Russian, Kazakh, with a note.
Allowed HTML: `b strong i em u s p br h3 blockquote code pre ul ol li a img`.
Only `href` on `a` (http, https, mailto) and `src` (https, or a gallery photo `/uploads/<name>`) and `alt` on
`img` are kept. In *Photos* every photo has a *Copy* button for its ready image tag.
Everything else is removed on save and again on display. *Save draft* keeps a post hidden (its address gives
404); *Publish* shows it in the feed.

## Licences

- **Third-party code:** no libraries, frameworks, icon sets or CDNs. The only third-party assets are two fonts
  under the SIL Open Font License 1.1, served from this site and cut to Latin and Cyrillic: Unbounded for the
  logo, headings, menu and dates (`assets/fonts/Unbounded-OFL.txt`) and Onest for the text
  (`assets/fonts/Onest-OFL.txt`). Unbounded has no Kazakh letters, so those come from Onest. The favicon is a
  hand-written SVG.
- **External service:** only in the admin area. When a photo is chosen for upload, the browser reads its GPS
  point from EXIF and asks OpenStreetMap Nominatim (`nominatim.openstreetmap.org`) for the place name. The
  public pages make no requests to other sites.
- **Runtime software (not shipped with the site):** PHP (PHP License v3.01), MySQL/MariaDB on the host
  (GPL v2) and SQLite locally (public domain). The host provides them; this repository does not include them.
- **This site's own code:** no licence file has been chosen yet, so by default all rights are reserved by
  the author. Add a `LICENSE` file (for example MIT) if you want others to reuse the code.
- **Content:** the post texts and personal information are © Karim Aliyev.
