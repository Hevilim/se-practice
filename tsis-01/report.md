# TSIS #01 — Report: Vibe-Coded Personal Website

**Name:** Karim Aliyev
**Group:** Mon 16:00 - 18:00
**Date:** 2026-12-07

Fill in every section. **Do not delete, rename or renumber the headings.** The checker and the
grader find your answers by them. You can add rows to any table, but never remove its header.

---

## 1. Setup

| | |
| --- | --- |
| Vibe-coding platform and plan (`free` and its name) | free Claude Code |
| Assistant (tool) | Claude Code |
| Exact model (with its version, or `not displayed`) | Claude Opus 5.5 |
| Stack (HTML/CSS/JS, PHP, React…, and any CSS framework) | PHP 8 and MySQL, plain HTML, CSS and JavaScript. No CSS framework. |
| Languages of the site (Kazakh, Russian, English; a mother tongue in place of one: say which) | Kazakh, Russian, English |
| Hosting (InfinityFree, the subdomain) | InfinityFree, karim.lovestoblog.com |

---

## 2. Task 1 — requirements baseline and Agile plan

### 2.1 Baseline

| | |
| --- | --- |
| Target audience | Classmates, teachers at KBTU, and people who want to know me and read my posts. They read Kazakh, Russian or English. |
| User goals | Visitors want to know who I am and read my blog posts. I want to write new posts on the site with simple HTML and not change the code each time. |
| Scope | A personal blog: a feed of posts with the date and time on top of each post, a post page, an about me page, a photo gallery, a contact form, a privacy page, and a small admin area where only I can log in, write posts with HTML and see a live preview, upload photos and read messages. Three languages. |
| Constraints | Free InfinityFree hosting with PHP and MySQL only. No paid host or domain. HTTPS. No frameworks that need a build step. Deadline 11 December 2026. |
| Risks | Someone could break the admin login. Bad HTML in a post could run scripts. The free host can be slow or stop for a while. Translations can be wrong. I could publish too much about myself. |
| Exclusions | No comments from visitors, no likes, no user accounts for visitors, no translation of posts, no photos of other people, no student ID, phone, address or grades. |

### 2.2 Requirements

At least 8 functional requirements:

| ID | Functional requirement |
| --- | --- |
| FR-01 | The home page shows the blog feed, newest post first, and a short about me block. |
| FR-02 | Every post in the feed and on its own page starts with a date and time line, like Sunday, December 6th, 2026, 8:13pm, written in the current language. In Kazakh and Russian the date uses their own form, for example 2026 жылғы 6 желтоқсан, жексенбі, 20:13 and воскресенье, 6 декабря 2026, 20:13 (the dot before the time became a comma after the launch). The time is the publish time in Almaty time (UTC+5). |
| FR-03 | Every post has its own page with a link back to the blog. The feed shows the whole post, so the date in the feed is not a link (my decision at CP4); I open a post page from the admin area. |
| FR-04 | The about me page shows my name, my study (Information Systems, 3rd year, KBTU), my school (Lyceum No. 71, physics and maths) and my interests. |
| FR-05 | Every page has a language switch (a drop-down list) for Kazakh, Russian and English. It opens the same page in the new language and remembers the choice in a cookie for one year. |
| FR-06 | The owner can log in to the admin area with a password and log out. |
| FR-07 | The owner can create, edit, publish and delete posts. A post is only one text in basic HTML with no title, and a date and time field. For a new post the field is filled with the current time, and I can change it. A post can be a draft: a draft is not in the feed and its address gives 404. Delete asks for a confirmation; under the editor all posts are listed, a click opens one, and tick boxes delete several at once. The post text is basic HTML, and a live preview shows the result while typing. |
| FR-08 | The server keeps only these HTML tags in a post: b, strong, i, em, u, s, p, br, h3, blockquote, code, pre, ul, ol, li, a and img. The only attributes kept are href on a (http, https or mailto only) and src and alt on img (https only). Everything else, for example script tags, onclick and javascript: links, is removed. |
| FR-09 | A post is written once, in the language I choose (usually English or Russian), and is shown exactly as written in every interface language. Posts are not translated. Only the interface (menu, buttons, messages, page titles and the date line) changes with the language. |
| FR-10 | The contact page has a form (name, e-mail, message). It checks the input: all fields are needed, the name is at most 100 characters, the e-mail must look like an e-mail, the message is 10 to 2000 characters. A hidden trap field stops simple spam bots. The message is saved, and the owner reads and deletes messages (tick boxes) in the Messages tab of the admin area. E-mail alerts are not possible because InfinityFree does not allow PHP mail. |
| FR-11 | The privacy page says what the site stores and what it does not. |
| FR-12 | A missing page or post shows a 404 page in the current language with a link home. |
| FR-13 | The gallery page shows all photos newest first, each whole in a square cell. A photo page shows the photo, its date line and its place (or Place unknown), with arrows, the ← → keys and a swipe on phones to the newer and older photo. |
| FR-14 | The owner uploads a JPEG, PNG or WebP photo (up to 10 MB) in the admin area with a publication date and a place. The server saves a new copy without EXIF data. The place is filled from the photo's GPS through OpenStreetMap and can be changed. The owner chooses one photo as the avatar in the About card, copies an img tag to use a photo in a post, and deletes photos with tick boxes. |

At least 6 non-functional requirements. **Quality:** responsiveness, usability, accessibility,
privacy, security, performance, maintainability: all seven covered between them.

| ID | Quality | Non-functional requirement (measurable) |
| --- | --- | --- |
| NFR-01 | Responsiveness | Every page works from 360 px to 1920 px wide with no horizontal scroll. On a phone the menu is a button. |
| NFR-02 | Usability | Every public page is at most 2 clicks from the home page. The live preview updates in less than 1 second after typing. |
| NFR-03 | Accessibility | Lighthouse accessibility score is 90 or more on the home, post and contact pages. Every image has alt text, every form field has a label, and the site works with the keyboard. |
| NFR-04 | Privacy | No student ID, phone, address, grades or documents on the site. The contact form stores only name, e-mail and message. No analytics and no third-party cookies. Uploaded photos lose their EXIF data (GPS, phone model, time). Only the admin photo upload talks to another site: it sends the GPS point of the chosen photo to OpenStreetMap Nominatim to get a place name; no public page sends anything to other sites. |
| NFR-05 | Security | HTTPS only. The admin password is stored only as a hash. Every form that changes data has a CSRF token. All SQL uses prepared statements. After 5 wrong passwords from one IP address the login is blocked for 15 minutes for that address. The session cookie is HttpOnly, Secure and SameSite=Lax, the session id changes at login, and the session ends after 30 minutes without activity. No secrets in git. |
| NFR-06 | Performance | Lighthouse performance score is 90 or more on desktop for the home page. A page without images is less than 200 KB. |
| NFR-07 | Maintainability | All interface texts are in one file per language (lang/kk.php, lang/ru.php, lang/en.php). Header and footer are one shared template. site/AGENTS.md has the sections scope, commands, conventions and acceptance criteria. |
| NFR-08 | Usability | All pages and the database use UTF-8 (utf8mb4 in MySQL), so the Kazakh letters ә ғ қ ң ө ұ ү һ і are shown and saved correctly. |

### 2.3 User stories and acceptance criteria

At least 6 stories:

| ID | As a … I want … so that … |
| --- | --- |
| US-01 | As a visitor (a classmate or a teacher), I want to read short facts about Karim, so that I know what he studies and likes. |
| US-02 | As a visitor, I want to read the posts newest first with the date and time on top, so that I can follow the blog like a diary. |
| US-03 | As a visitor who reads Kazakh, Russian or English, I want to switch the language and stay on the same page, so that I do not get lost. |
| US-04 | As the owner, I want to write a post with simple HTML and see a live preview, so that I can publish without changing the code of the site. |
| US-05 | As the owner, I want only me to be able to log in and publish, so that nobody else can change my blog. |
| US-06 | As a visitor, I want to send Karim a message through a form, so that I can contact him without his phone number. |
| US-07 | As a visitor on a phone, I want the pages to fit my screen, so that I can read without zooming. |
| US-08 | As the owner, I want to upload photos and show them in a gallery and in posts, so that I can share pictures without changing the code. |

At least one criterion per story, in Given / When / Then:

| ID | Story | Given | When | Then |
| --- | --- | --- | --- | --- |
| AC-01 | US-01 | a visitor opens the about me page | the page loads | they see my name, Information Systems at KBTU, 3rd year, Lyceum No. 71 and my interests (chess, films, music, reading) |
| AC-02 | US-02 | three published posts with different dates | a visitor opens the home page | the posts are newest first and each one starts with a date line like Sunday, December 6th, 2026 · 8:13pm |
| AC-03 | US-03 | a visitor is on a post page in English | they click ҚАЗ in the language switch | the same post page opens in Kazakh, the html tag has lang=kk, and the choice stays on the next page |
| AC-04 | US-04 | the owner is logged in and opens the editor | they type <b>Hi everybody</b> in the text field | the preview shows Hi everybody in bold at once, and after Publish the post is on the home page |
| AC-05 | US-04 | the owner saves a post with a script tag and an onclick attribute | anyone opens that post | no script runs and the script tag and the onclick attribute are not in the page |
| AC-06 | US-05 | a visitor who is not logged in | they open /admin/ or send a save request | they are sent to the login page and nothing is saved |
| AC-07 | US-05 | 5 wrong passwords in a row from one IP address | someone tries a 6th time, even with the right password | the login is blocked for 15 minutes with a message |
| AC-08 | US-06 | the contact form with an empty message or a wrong e-mail | the visitor presses Send | an error message in the current language is shown and nothing is saved; with correct data a thank-you message is shown and the message is saved |
| AC-10 | US-04 | the owner saved a post as a draft | a visitor opens the home page or the address of that post | the draft is not in the feed and its address shows the 404 page |
| AC-11 | US-06 | a visitor sent a message with <b>hi</b> in it | the owner opens the messages in the admin area | the message is shown as plain text <b>hi</b>, not as bold text |
| AC-12 | US-05 | the owner is logged in | they press Log out and then open /admin/ | they see the login page, not the admin area |
| AC-09 | US-07 | a phone screen 375 px wide | the visitor opens any public page | there is no horizontal scroll and the menu button opens the menu |
| AC-13 | US-08 | the owner is logged in on the Photos page | they upload a JPEG with a date and an empty place | the photo is in the gallery, its page shows the date line and Place unknown, the arrows and the ← → keys open the newer and older photo, and the saved file has no EXIF |
| AC-14 | US-08 | the owner is logged in on the Photos page | they press Choose the avatar and click a photo, or delete that photo, or upload a file that is not an image | the photo is shown in the About card; after its deletion there is no avatar; the other file is refused with a message |

### 2.4 Backlog

**Priority:** `must`, `should` or `could`. **Iteration:** 1, 2, … (at least two).

| Item | Stories / requirements | Priority | Iteration | Status |
| --- | --- | --- | --- | --- |
| Page layout, shared header and footer, language files and switch | US-03, FR-05, NFR-07 | must | 1 | done |
| Blog feed and post page with the date line | US-02, FR-01, FR-02, FR-03 | must | 1 | done |
| About me page | US-01, FR-04 | must | 1 | done |
| Admin login with limit on wrong passwords, logout | US-05, FR-06, NFR-05 | must | 1 | done |
| Post editor with live preview, publish, edit, delete | US-04, FR-07 | must | 1 | done |
| HTML sanitizer for posts | US-04, FR-08, NFR-05 | must | 1 | done |
| Mobile layout and menu button | US-07, NFR-01 | must | 1 | done |
| Contact form with validation and messages in admin | US-06, FR-10 | should | 2 | done |
| Privacy page and 404 page | FR-11, FR-12, NFR-04 | should | 2 | done |
| Post as one text in any language, no title, editable date and time | US-04, FR-07, FR-09 | should | 2 | done |
| Deploy to InfinityFree with HTTPS, tests on the live site | NFR-05, NFR-06 | must | 2 | done |
| Dark theme | NFR-02 | could | 3 | done (follows the system setting) |
| Pages in the feed (10 posts per page) | US-02, FR-01 | could | 3 | done |
| Photo upload without EXIF, gallery, photo pages, avatar | US-08, FR-13, FR-14 | should | 4 | done |
| Admin tabs Post, Photos and Messages; delete with tick boxes; notices | US-04, US-06, FR-07, FR-10 | could | 4 | done |
| Place from the photo's GPS, fonts Unbounded and Onest, language drop-down | US-08, FR-05, FR-14 | could | 4 | done |

### 2.5 Checkpoints

The commit you pushed for each checkpoint, and what changed since the previous one. *Questions asked*
is optional: a question you asked me, and the answer, if any.

| Checkpoint | Date | Commit | Questions asked | What changed |
| --- | --- | --- | --- | --- |
| CP1 Requirements | 2026-12-06 | 6879d56 | none | The first baseline: 12 FR, 7 NFR, 7 user stories, 9 acceptance criteria, the backlog in 3 iterations, the content inventory, the privacy decisions, the risks and the contact method. |
| CP2 Design | 2026-12-06 | 7be26ec | none | Added the sitemap, desktop and mobile wireframes, a use-case, a sequence and a component diagram, the architecture and 4 design decisions. After the AI review of the requirements (Exchange 1) I made FR-02, FR-05, FR-07 to FR-10 and NFR-05 clearer, added NFR-08 and AC-10 to AC-12. No ID was renumbered. |
| CP3 Prototype | 2026-12-07 | 5da95f0 | none | The first AI output (d7f2d7f) ran locally with php -S. I cleaned it up, made the post title optional, fixed 19 translations after a second AI check, added the year 2024 to my study text, and changed the Kazakh date order in FR-02. The site was uploaded to InfinityFree and the MySQL tables were created. Risks I saw: the login limit, the host time zone and the InfinityFree bot check. |
| CP4 Quality | 2026-12-07 | 7df9312 | none | Agentic review with 23 findings and my decisions, fixes for the login limit and the time zone, a refactoring of the form errors, posts changed to one text with no title and an editable date and time (the time field was removed and brought back), About me above the posts on phones, visual fixes after 40 screenshots, Lighthouse and W3C checks, 14 tests on the local and the live site, six AI exchanges. |
| CP5 Launch | 2026-12-07 | 5c1a81c | none | The date of a post is no longer a link. Five posts are on the live site (three about the launch night and two made-up stories, all drafted by Claude at my request and disclosed). New screenshots, the launch record, the reflection, the release tag tsis-01-release. A friend tested the site on a phone (7.4). |
| After the launch | 2026-12-07 | 9489807 | none | Iteration 4: the gallery and photo upload (FR-13, FR-14, US-08, AC-13, AC-14), the admin tabs Post, Photos and Messages, the fonts Unbounded and Onest, the language drop-down. A glass redesign was tried and taken back. The five posts disappeared from the live database (7.5); three new posts were written. The release tag moved to this commit. A second friend's feedback (7.4). |

---

## 3. Task 2 — content, privacy and ethics

### 3.1 Content inventory

Every page section, photograph, icon, certificate or external item. **kk / ru / en:** `yes` when that
language version exists (`n/a` for an image without text).

| Item | kk | ru | en | Source and owner | Licence or permission |
| --- | --- | --- | --- | --- | --- |
| About me text | yes | yes | yes | Written by me (Karim Aliyev) | My own text |
| Blog posts | yes | yes | yes | Written in one language each, not translated (decision 5 in 4.4). The three posts on the site now (5 to 7 December: a joke about my Kazakh exam session in Kazakh, the release of Dune: Part Three in English, a New Year post in Russian) were drafted by Claude Code at my request and published through my admin page; I shortened the New Year post myself. The first five posts (three about the launch night) disappeared from the database on 7 December (see 7.5) | My own text and Claude drafts I accepted |
| Two made-up funny stories (20 and 27 November: chess openings as breakfasts, a film rating algorithm) | no | no | yes | Written by Claude Code at my request, in the style of a night diary. Each ended with the line A made-up story, written for fun. They were among the five posts that disappeared on 7 December and are not on the site now | Claude drafts I accepted, marked as fiction on the page |
| Interface texts (menu, buttons, messages) | yes | yes | yes | Drafted with Claude Code, checked and owned by me | My own text |
| Contact e-mail karimaliyev@proton.me | yes | yes | yes | My own e-mail for contact | My decision to publish it |
| Privacy statement | yes | yes | yes | Written by me | My own text |
| Site icon (favicon, simple letter K in SVG) | n/a | n/a | n/a | Made in this project | My own |
| Fonts Unbounded (logo, headings, menu, dates) and Onest (text) | n/a | n/a | n/a | Google Fonts repository on GitHub, cut to Latin and Cyrillic and served from my site (assets/fonts/) | SIL Open Font License 1.1, the licence files are next to the fonts |
| Photo of me (avatar in the About card and in the gallery) | n/a | n/a | n/a | My own photo, uploaded by me | My own |
| Picture of desert dunes at sunset in the Dune post | n/a | n/a | n/a | Drawn by Claude Code in PHP (GD) for this post, no film material | Made in this project |
| Winter landscape photo in the gallery | n/a | n/a | n/a | My own photo, uploaded by me | My own |
| Place names of photos | n/a | n/a | n/a | OpenStreetMap Nominatim, asked from the admin page | OpenStreetMap data, ODbL; one request per chosen photo, within the usage policy |

### 3.2 Personal details

**Decision:** `public`, `private` (behind real authentication) or `omitted`. At least one `omitted`.

| Detail | Decision | Why |
| --- | --- | --- |
| Full name | public | People need to know whose blog it is. |
| University, major and year (KBTU, Information Systems, 3rd year) | public | It is the main fact about me now and it is not secret. |
| School (Lyceum No. 71, physics and maths) | public | It is past education and it does not show where I live. |
| Interests (chess, films, music, reading) | public | It helps people know me. |
| E-mail karimaliyev@proton.me | public | I want people to contact me. It is a separate mail box, not my phone. |
| Student ID | omitted | The course forbids it, and it is a private identifier. |
| Phone number | omitted | Not needed, the form and the e-mail are enough. |
| Home address and city | omitted | It is private and not needed. |
| Grades and documents | omitted | The course forbids them and they are private. |
| Date of birth | omitted | Not needed, it can help identity theft. |
| Photo of me | public | I changed my mind after the launch: my photo is the avatar in the About card and in the gallery. Its EXIF data (GPS, phone, time) is removed on upload. |
| Place of a photo | public | Only a city and a country, which I can change before upload; never a street or an address. |
| Group code | omitted | Not needed for visitors. |

### 3.3 Privacy and ethical risks

| Risk | What could go wrong on my site | What I did about it |
| --- | --- | --- |
| Oversharing | I write too much about my life in a post, for example where I am now or my daily plan, or a photo shows where I live. | I decided what is public in 3.2 before writing code. Before I publish a post I read it again and check it against 3.2. Uploaded photos lose their EXIF data, and the place is only a city that I can change. |
| Copyright | A template, image or font that I do not have the right to use. | No template and no stock images. The two fonts have the SIL Open Font License and their licence files are on the site. For the Dune post Claude drew a picture instead of using a film poster. |
| False claims | The AI writes that I won a prize or did a project that I did not do. | I check every sentence about me. The site shows only the facts from 3.2. Fake facts from the AI are removed (see 5.2). Two funny stories in the blog are not true, so each one says on the page that it is a made-up story. |
| Bias in generated text | AI text or translation sounds too boastful, or one language sounds worse or different than the others. | I read all three languages myself and keep the same meaning and the same simple style in each. |
| Account security | Someone gets my InfinityFree, e-mail or admin password and changes the site. | Long unique passwords for InfinityFree and the admin area. The admin password is only a hash in config.php, and config.php is not in git. The login is blocked after 5 wrong tries. |

### 3.4 Contact method

<!-- The method, and why it exposes no unnecessary personal data. Write below this line -->

There is a contact form and my e-mail karimaliyev@proton.me. The form asks only for a name, an e-mail and a message, and the messages are saved in the database and only I can read them in the admin area. The e-mail is a separate mail box for contact. My phone number and address are not on the site, so a visitor can write to me but cannot learn where I live or call me.

---

## 4. Task 3 — software design and UML

### 4.1 Sitemap and wireframes

```text
karim.lovestoblog.com
├── /                  Home: blog feed, newest first, and an about me block
│   └── /post.php?id=N One post
├── /gallery.php       Photo gallery
│   └── /photo.php?id=N One photo (arrows, keys, swipe)
├── /about.php         About me
├── /contact.php       Contact form and e-mail
├── /privacy.php       Privacy statement
├── /404.php           Not found
└── /admin/            Only for the owner (login needed)
    ├── login.php      Password login
    ├── index.php      Opens edit.php
    ├── edit.php       Post tab: editor with live preview, all posts under it
    ├── photos.php     Photos tab: upload, place from GPS, avatar, delete
    ├── messages.php   Messages tab: contact messages, delete
    └── logout.php     Log out
Every public page: ?lang=kk | ru | en (the switch keeps the same page)
```

| Wireframe | File in `design/` |
| --- | --- |
| Desktop | design/wireframe-desktop.svg |
| Mobile | design/wireframe-mobile.svg |

### 4.2 Diagrams

| Diagram | Kind | File in `design/` |
| --- | --- | --- |
| Behaviour | use-case and sequence | design/use-case.puml, design/sequence-publish.puml |
| Structure | component | design/component.puml |

### 4.3 Architecture

| | |
| --- | --- |
| Page or component structure | One PHP file per page. Every page loads inc/bootstrap.php, which loads config.php, the language file and the helpers. The shared parts are inc/header.php and inc/footer.php. The core parts are Auth, Csrf, Sanitizer, PostRepository, MessageRepository, PhotoRepository, ImageStore (saves photos again with GD, without EXIF) and DateFormatter. |
| Navigation | A header on every public page with Home, Gallery, About and Contact, the language drop-down, and a menu button on phones. The footer has the privacy link. The admin area has its own menu: Post, Photos, Messages, and a red Log out next to the language; the logo opens the public site. |
| Language switching | The switch adds ?lang=kk, ru or en to the current address, so the same page opens in the new language. The choice is saved in a cookie for one year. Without a choice the site uses the browser language, else English. All interface texts are in lang/kk.php, lang/ru.php and lang/en.php, read by a t() function. |
| Storage | MySQL on InfinityFree with five tables: posts (one HTML text, the publish time, draft or published), messages, login_attempts, photos (file names, size, date, place) and settings (the avatar). Photo files are in uploads/, which serves only the random file names. config.php keeps the database settings and the password hash, and it is not in git. |

### 4.4 Design decisions

At least two.

| # | Decision | Alternative considered | Trade-off |
| --- | --- | --- | --- |
| 1 | PHP and MySQL, with posts saved in a database and written in an admin editor | A static site where I add posts as HTML files and upload them | I can write a post from any browser without touching the code, but I need a login, a database and more security work |
| 2 | Language by a ?lang= parameter and a cookie, all texts in one file per language | Three copies of every page in /kk/, /ru/ and /en/ folders | One page file for all languages is easier to change, but the address does not show the language unless the parameter is there |
| 3 | Clean the post HTML on the server with my own allow-list | Let the owner write any HTML because only I can log in | It is safer if my session is stolen, but some HTML like tables or iframes will not work |
| 4 | Plain CSS, no framework; after the launch two self-hosted fonts (Unbounded and Onest) instead of system fonts | Bootstrap or Tailwind; fonts from a CDN | The site is small and fast and needs no framework licence, but I write the mobile layout myself; the fonts add about 90 KB and their OFL licence files |
| 5 | A post is one text in the language I write it in, shown as written, no translation (changed at CP4) | Text in three languages per post, or automatic translation with the Google Cloud Translation API | Simple to write, nothing machine-made and unchecked, no API key and no bank card for billing; but a reader who knows only Kazakh may not understand a post in English or Russian |
| 6 | No title: the date line is the heading of a post; the date and time field stays, filled with now for a new post (changed at CP4: first I removed the time field, then I brought it back) | A title, or a time set only by the server | It looks like a diary and I can set the time of an old post; but a post has no short name in the admin post list, so I show the first words of the text there, and a wrong time is possible if I type it |
| 7 | The place of a photo is found in the browser from its GPS (EXIF) and OpenStreetMap, before the server removes EXIF | No place at all, or reading GPS on the server | I do not type the city, and the server never keeps GPS; but the GPS point goes to OpenStreetMap, so the admin page needs one allowed outside address (CSP connect-src) |

### 4.5 Reused components

A template, a CSS framework, an icon set, a font, a library. Write `none` in the first cell if there
is none.

| Component | Where it is used | Licence |
| --- | --- | --- |
| Unbounded font | Logo, headings, menu, dates (assets/fonts/Unbounded.woff2) | SIL Open Font License 1.1 |
| Onest font | All other text, and the Kazakh letters Unbounded does not have (assets/fonts/Onest.woff2) | SIL Open Font License 1.1 |
| OpenStreetMap Nominatim (a web service, not code) | Admin Photos page: the place name for the GPS point of a photo | OpenStreetMap data under ODbL, Nominatim usage policy |

---

## 5. Task 4 — vibe-coded implementation

### 5.1 The first version

**First usable output, committed unchanged:** d7f2d7f

The exact initial prompt:

```text
Build the first version of my personal blog website into the folder site/ in this directory. Read context/requirements.md (my FR, NFR, user stories and acceptance criteria), context/design.md (sitemap, architecture, design decisions) and the diagrams and wireframes in context/ before you write code, and follow them.

Facts about me (use only these, do not invent anything else about me): Karim Aliyev; KBTU (Kazakh-British Technical University), Information Systems, 3rd year; school: Lyceum No. 71 with a physics and maths focus; interests: chess, films, music, reading (articles and books); contact e-mail karimaliyev@proton.me. No photo, no phone, no address, no student ID, no grades.

Stack and constraints: PHP 8 and MySQL on free InfinityFree hosting, plain HTML, CSS and JavaScript, no framework, no Composer, no npm, no build step, no CDN, system fonts only. Use PDO with prepared statements. The database DSN comes from config.php so that I can use SQLite locally and MySQL on the host; write SQL that works on both, and give a schema file for MySQL (utf8mb4) and one for SQLite. Put config.example.php in the repo and add config.php to .gitignore. Admin password only as a password_hash() in config.php. Time zone Asia/Almaty.

Structure: one PHP file per page (index.php, post.php, about.php, contact.php, privacy.php, 404.php, admin/login.php, admin/index.php, admin/edit.php, admin/logout.php), shared code in inc/ (bootstrap.php, header.php, footer.php, i18n, Auth, Csrf, Sanitizer, PostRepository, MessageRepository, DateFormatter), texts in lang/kk.php, lang/ru.php, lang/en.php, assets in assets/ (style.css, editor.js, nav.js). Every UI string, validation message, button and the page titles and meta descriptions in all three languages. The post date line in the style "Sunday, December 6th, 2026 · 8:13pm" for English and the native forms for Kazakh and Russian, with month and day names in the language files (do not depend on the intl extension). The admin editor has a live preview that updates while typing, using the same tag allow-list as the server. Protect inc/, lang/, sql/ and config.php from direct web access with .htaccess.

Also write site/README.md (what it is, how to run locally with php -S, how to deploy to InfinityFree, licences) and site/AGENTS.md (scope, commands, conventions, acceptance criteria). When you finish, list the files you made and anything you could not do.
```

It was sent to a new Claude Code chat (claude -p) in a folder with context/requirements.md, context/design.md and the files from design/. The full answer is Exchange 2 in ai-evidence.md.

### 5.2 Clean-up of the generated code

What you looked for, and what you found and removed. `none found` is a result when you say how you
looked.

| Looked for | What I found and removed |
| --- | --- |
| Unused code | I searched every function in inc/helpers.php and every class method in inc/ with grep for a call. All of them are used. router.php is only for php -S on my computer: it stops with 404 on the host, and I do not upload it. The translation key validation.title_missing became unused when I made the title optional, so I removed it from the three language files. |
| Placeholder text | I searched site/ with grep for lorem, John Doe, TODO, FIXME and example.com and read all pages in the browser. None found. |
| Fabricated claims | I read the about, home and privacy texts in all three languages and compared them with section 3.2. Nothing was invented. I checked the privacy page against the code: the language cookie is kept one year (COOKIE_SECONDS), failed logins one day (Auth.php purge after 86400 seconds), the session 30 minutes. One true fact was missing (I started in 2024), I added it. |
| Exposed secrets | config.php is in site/.gitignore and is not in git. config.example.php has an empty admin hash and no real database password. git grep for password hashes finds only the example in README.md. The checker W2 found no key-like strings. |
| Unnecessary packages | None found: there is no Composer, no npm and no CDN. The two fonts are files on the site. The site uses only PHP extensions that InfinityFree has (PDO, pdo_mysql, dom, mbstring, gd). |

---

## 6. Task 5 — the three-language experience

### 6.1 Essential elements in every language

At least eight rows. **Kind:** `navigation`, `button`, `validation`, `metadata` or `content`: the
first four each at least once. Use the columns of your three languages.

| Element | Kind | Kazakh | Russian | English |
| --- | --- | --- | --- | --- |
| Menu: home | navigation | Басты бет | Главная | Home |
| Menu: about | navigation | Мен туралы | Обо мне | About |
| Menu: contact | navigation | Байланыс | Контакты | Contact |
| Language switch label | navigation | Тіл | Язык | Language |
| Contact form button | button | Жіберу | Отправить | Send |
| Admin login button | button | Кіру | Войти | Log in |
| Editor publish button | button | Жариялау | Опубликовать | Publish |
| Wrong e-mail message | validation | Электрондық пошта мекенжайы дұрыс емес. | Адрес e-mail указан неверно. | The e-mail address is not valid. |
| Message length message | validation | Хабарлама 10-нан 2000 таңбаға дейін болуы керек. | Сообщение должно содержать от 10 до 2000 символов. | The message must be 10 to 2000 characters long. |
| Site name in the page title | metadata | Каримнің блогы | Блог Карима | Karim's blog |
| Home page meta description | metadata | Карим Алиевтің жеке блогы: жазбалар, мен туралы қысқаша және байланыс формасы. | Личный блог Карима Алиева: записи, немного обо мне и форма для связи. | Karim Aliyev's personal blog: posts, a few facts about me and a contact form. |
| Date line of a post | content | 2026 жылғы 6 желтоқсан, жексенбі, 20:13 | воскресенье, 6 декабря 2026, 20:13 | Sunday, December 6th, 2026, 8:13pm |
| About me heading | content | Мен туралы | Обо мне | About me |
| 404 page title | content | Бет табылмады | Страница не найдена | Page not found |

### 6.2 Review and encoding

| | |
| --- | --- |
| How I reviewed the translations (and which tools assisted) | Claude Code wrote the first texts in all three languages. A second Claude agent checked them and listed problems, for example оқу meant both study and reading, and the Kazakh date order was not natural. I fixed 19 texts and read every text of the three files myself on the pages. |
| How the switch keeps the visitor on the same page | Each link in the switch is the current address with only ?lang= changed (other parameters like id stay), so post.php?id=3 opens post.php?id=3 in the new language. The choice is saved in a cookie for one year. |
| `lang` attribute per language | html lang=kk, lang=ru or lang=en from the current language. |
| UTF-8 and Kazakh letters checked on the deployed site | Yes. On karim.lovestoblog.com every page sends Content-Type text/html; charset=UTF-8 and has meta charset utf-8 (T-02 script). The letters ә ғ қ ң ө ұ ү һ і show right in Chrome and Safari (evidence/lang-kk.png), and a post with Сәлем was saved and shown right. |

---

## 7. Task 6 — testing, security and quality

### 7.1 Traceability

Every acceptance criterion from §2.3. **Result:** `PASS` or `FAIL`.

| Criterion | Requirement(s) | Test(s) | Result |
| --- | --- | --- | --- |
| AC-01 | FR-04 | T-01 | PASS |
| AC-02 | FR-01, FR-02 | T-11 | PASS |
| AC-03 | FR-05 | T-02 | PASS |
| AC-04 | FR-07 | T-11 | PASS |
| AC-05 | FR-08, NFR-05 | T-10 | PASS |
| AC-06 | FR-06, NFR-05 | T-12 | PASS |
| AC-07 | NFR-05 | T-12 | PASS |
| AC-08 | FR-10 | T-05 | PASS |
| AC-09 | NFR-01 | T-03 | PASS |
| AC-10 | FR-07 | T-12 | PASS |
| AC-11 | FR-10, NFR-05 | T-05 | PASS |
| AC-12 | FR-06 | T-12 | PASS |
| AC-13 | FR-13, FR-14 | T-18 | PASS |
| AC-14 | FR-14 | T-16 | PASS |

### 7.2 Executed tests

At least 12. **Category:** navigation, language switching, responsive layout, links, forms,
accessibility, browser compatibility, error handling, deployed-site: all nine at least once.
**Result:** `PASS` or `FAIL`, as observed.

| ID | Category | Steps | Expected | Observed | Result | Environment |
| --- | --- | --- | --- | --- | --- | --- |
| T-01 | navigation | On the live site, open home, About, Contact, Privacy and a post in kk, ru and en (21 pages), then click the menu links. | Every page opens with status 200, in at most 1 click from home. | All 21 pages gave 200; the menu reaches Blog, About and Contact in 1 click, the footer reaches Privacy. | PASS | deployed https://karim.lovestoblog.com, Chrome on macOS |
| T-02 | language switching | On the live site, read the html lang of every page in each language; on post.php?id=1 read the three switch links. | lang=kk, ru or en matches the chosen language; each switch link opens the same post. | html lang was right on all 21 pages; the switch links on the post page all point to post.php?id=1. | PASS | deployed https://karim.lovestoblog.com, Chrome on macOS |
| T-03 | responsive layout | Open home, contact, privacy and a post at the smallest Chrome window (500 px) and in a 390 px Safari window; press the menu button. | No horizontal scroll; the menu button opens the menu; About me is above the posts. | scrollWidth = clientWidth (500) on all pages; aria-expanded became true; Safari 390 px shows About me first (evidence/launch-mobile.png). | PASS | deployed https://karim.lovestoblog.com, Chrome on macOS and Safari |
| T-04 | links | Open /no-such-page and post.php?id=99999 in each language and use the home link. | Status 404, the 404 page in the current language with a link home. | Both gave 404 with lang kk, ru, en and a working home link. | PASS | deployed https://karim.lovestoblog.com, Chrome on macOS |
| T-05 | forms | Contact form in Kazakh: e-mail abc@ and message short. Then in English: correct name, e-mail and the message Hello <b>hi</b> there, nice blog. | Errors in Kazakh next to the fields and nothing saved; correct data shows a thank-you message and is saved. | Error box and field errors in Kazakh, 0 rows saved; then status 303 to the thank-you page (Спасибо! in ru), 1 row in messages. | PASS | local, php -S 127.0.0.1:8000 with SQLite, curl, macOS |
| T-06 | accessibility | Check the HTML of the editor and contact form: labels, aria-invalid and aria-describedby on wrong fields, alt on images; publish a post with an image without alt. | Every field has a label, errors are linked to fields, an image without alt is refused. | All fields have labels; wrong fields get aria-invalid and aria-describedby; the editor refused the image with the message Every image needs a short alt text. | PASS | local, php -S 127.0.0.1:8000 with SQLite, curl, macOS |
| T-07 | browser compatibility | Open the About page in Kazakh and the home page in Russian and English in Safari on macOS. | Same layout as in Chrome, Kazakh letters right. | Safari shows the same layout, the letters ә ғ қ ң ө ұ ү һ і are right (evidence/lang-kk.png). | PASS | deployed site, Safari on macOS |
| T-08 | error handling | On the live site with a wrong database password in config.php, open any page. | A short error page in the current language, no PHP error, no path, no password. | Every page showed Something went wrong / Что-то пошло не так with a home link and nothing else (found during the debugging in Exchange 6). | PASS | deployed https://karim.lovestoblog.com, Chrome on macOS |
| T-09 | deployed-site checks | Open http://karim.lovestoblog.com/about.php; then open /inc/Auth.php, /config.php, /lang/en.php, /sql/schema.mysql.sql, /config.php~, /README.md and /.htaccess; read the response headers. | HTTP goes to HTTPS; private files are not shown; security headers exist. | Redirected to https; all private files gave 404 (.htaccess gave no page) and no content leaked; CSP, HSTS, X-Frame-Options, Vary and nosniff are sent. | PASS | deployed https://karim.lovestoblog.com, Chrome on macOS |
| T-10 | error handling | Save a post with <img src=https://a.b/c.png onerror=x()>, <a href=javascript:alert(1)>, <b>Hi everybody</b> and <script>alert(1)</script>. | No onerror, no javascript: link, no script in the saved HTML; bold text stays. | Saved HTML: <img ... alt referrerpolicy=no-referrer loading=lazy><a>x</a><b>Hi everybody</b>, nothing else. | PASS | local, php -S 127.0.0.1:8000 with SQLite, curl, macOS |
| T-11 | forms | Admin editor: type <b>Hi everybody</b>; open a new post and read the date field; set the date to 28.10.2003 20:13 and publish; send the date not-a-date; publish three posts one minute apart. | Live preview bold at once; the field shows now; the preview date changes with the field; the post shows the chosen date; a wrong date gives an error; posts newest first. | Preview showed bold Hi everybody while typing; the field showed the current Almaty time; the preview changed to Tuesday, October 28th, 2003 · 8:13pm; the post was saved with that date and stood last in the feed; not-a-date gave Enter a valid date and time.; the feed showed 12:57am, 12:56am, 12:55am in this order. | PASS | local, php -S with SQLite, curl, Chrome |
| T-12 | error handling | Login: 5 wrong passwords, then the right one; logged out GET /admin/; log in, log out, open /admin/; open a draft address. | Blocked after 5, also with the right password; /admin/ goes to login; after logout login page; draft gives 404. | Try 5 and 6 showed the block for 15 min (the 6th had the right password); 302 to login.php; after logout 302 to login.php; the draft gave 404 and was not on home. | PASS | local, php -S 127.0.0.1:8000 with SQLite, curl, macOS |
| T-13 | accessibility | Keyboard only on the live home page at 500 px: Tab to the menu button, Enter, Tab through the menu and the language switch. | Focus is visible and the menu opens and closes with the keyboard. | Tab 1 = skip link, then the logo, then the menu button (focus outline 3 px solid); Enter opened the menu (aria-expanded true), Tab went to Blog, Esc closed it and focus went back to the button. | PASS | deployed https://karim.lovestoblog.com, Chrome on macOS |
| T-14 | responsive layout | Headless Chrome screenshots of all 10 pages (6 public, 4 admin) at 375 and 1280 px, light and dark theme (40 pictures), plus 360 px in Kazakh with the menu open and the contact form with errors; I looked at every picture. | No horizontal scroll, footer at the bottom, header in one row, admin posts readable on a phone. | First run: home and editor were 1009 px wide on a phone (long code and words), the footer stood in the middle of short pages, the admin table was cut on phones, the excerpt joined words (postThis), the admin header and the Kazakh header took two rows. After the fixes in the CP4 commit all 40 pictures had no horizontal scroll and none of these problems. | PASS | local, php -S, headless Chrome 375/360/1280 px |
| T-15 | forms | Admin Photos page: drop a test JPEG with the GPS point of Almaty (43.2389, 76.8897, built in the browser), then a JPEG without GPS. | The place field gets the city from OpenStreetMap with a note that it can be changed; without GPS a note and an empty field. | With GPS the field showed Алматы, Казахстан and the note Место определено по GPS из фото. Его можно изменить.; without GPS: В фото нет GPS. Впишите место сами или оставьте пустым. Nothing was uploaded. | PASS | local, php -S with SQLite, Chrome on macOS (OpenStreetMap on the internet) |
| T-16 | forms | Photos page: upload a text file named fake.jpg; press Choose the avatar and click a photo; delete that photo with its tick box. | The text file is refused; the clicked photo becomes the avatar; after its deletion there is no avatar. | This is not a JPEG, PNG or WebP photo. next to the field; the Avatar badge moved to the clicked photo; after the delete the settings row was gone, both files of the photo were removed and the About card on the home page had no picture. | PASS | local, php -S with SQLite, Chrome and curl, macOS |
| T-17 | forms | Add a temporary post, photo and message; on each list tick only that one, press Delete and confirm. | Only the ticked item is deleted; a short notice at the bottom right; the Delete button is off while nothing is ticked. | Delete was disabled before the tick; post 6, photo 3 with its two files and the message of Another reader were deleted, all other rows stayed; notices like Удалено записей: 1. appeared at the bottom right and went away after about 1 second. | PASS | local, php -S with SQLite, Chrome on macOS |
| T-18 | deployed-site checks | AC-13 on the live site: upload a picture (the dunes, no GPS) on the Photos page with an empty place, use its img tag in a post, open the gallery and the photo page, and read the photo file. | The picture is in the post and the gallery; its page shows the date line and Place unknown with the arrows; the file has no EXIF. | The dunes picture (photo 2) is in the Dune post and in the gallery; its page shows Monday, December 7th, 2026, 5:42pm and Place unknown with two arrows; → opened photo 1 and ← photo 2 again; the file (47648 bytes) has no Exif block. | PASS | deployed https://karim.lovestoblog.com, Chrome on macOS |
| T-19 | responsive layout | The live home page at 390 x 844 with phone emulation (Chrome DevTools Protocol), and all admin pages in 360 and 390 px frames in kk and ru on php -S. | No horizontal scroll; the admin header, the editor, the lists and the upload form fit. | Live home: scrollWidth 390 = innerWidth 390 (evidence/launch-mobile.png); every admin page 360/360 and 390/390; long Kazakh button rows wrap instead of overflowing. | PASS | deployed site (headless Chrome) and local php -S frames, macOS |
| T-20 | deployed-site checks | After the upload of the new code: open /, /gallery.php, /photo.php?id=1, /about.php and /contact.php, and the four admin pages while logged out; read the date line and the avatar size. | Every page 200 without PHP errors; the admin pages send to login.php; date line with a comma; avatar 3:4. | All 200 and no PHP error text; /admin/, edit.php, photos.php and messages.php ended on login.php; понедельник, 7 декабря 2026, 01:35; avatar width/height 0.75. | PASS | deployed https://karim.lovestoblog.com, Chrome on macOS |

### 7.3 Automated checks

The tool, what it checked, and its real output or score.

| Tool | What it checked | Result |
| --- | --- | --- |
| php -l on every PHP file | Syntax of all 27 PHP files (config.php included) | No syntax errors |
| My status script in the browser (fetch on the live site) | Status, html lang and UTF-8 of 21 pages, the 404 pages, private files, security headers, CSS and JS files | All as expected, see the output below |
| tests/check_tsis.py | The files of the TSIS (site, design, evidence, report) | See section 9.3 |
| Lighthouse 13.6.0 in PageSpeed Insights, on the live site | Home (mobile and desktop), contact.php in Kazakh and post.php in Russian (mobile): performance, accessibility, best practices, SEO | 100 / 100 / 100 / 100 on every run, see the output below |
| W3C Nu Html Checker (validator.w3.org/nu, vnu 26.12.5) | 9 pages: home kk, about en, contact ru, privacy kk, post en, 404 ru, login en, admin dashboard ru, admin editor kk | First run: 1 error on the post page (h3 after h1). After the fix: no errors or warnings on all 9 |

```text
kk home: status 200, html lang kk, utf8 true, bytes 3076
kk about: status 200, html lang kk, utf8 true, bytes 2642
kk contact: status 200, html lang kk, utf8 true, bytes 3550
kk privacy: status 200, html lang kk, utf8 true, bytes 3982
kk post1: status 200, html lang kk, utf8 true, bytes 2624
kk nopage: status 404, html lang kk, utf8 true, bytes 2102
kk nopost: status 404, html lang kk, utf8 true, bytes 2129
ru home: status 200, html lang ru, utf8 true, bytes 3061
ru about: status 200, html lang ru, utf8 true, bytes 2628
ru contact: status 200, html lang ru, utf8 true, bytes 3502
ru privacy: status 200, html lang ru, utf8 true, bytes 3832
ru post1: status 200, html lang ru, utf8 true, bytes 2624
ru nopage: status 404, html lang ru, utf8 true, bytes 2152
ru nopost: status 404, html lang ru, utf8 true, bytes 2179
en home: status 200, html lang en, utf8 true, bytes 3049
en about: status 200, html lang en, utf8 true, bytes 2603
en contact: status 200, html lang en, utf8 true, bytes 3480
en privacy: 200 lang en
en post1: 200 lang en
en nopage: 404 lang en
en nopost: 404 lang en
incAuth: status 404 basic, bytes 2144, leak false
config: status 404 basic, bytes 2138, leak false
langfile: status 404 basic, bytes 2141, leak false
sqlfile: status 404 basic, bytes 2168, leak false
backup: status 404 basic, bytes 2141, leak false
readme: status 404 basic, bytes 2135, leak false
htaccess: fetch failed (Failed to fetch)
headers: content-security-policy=yes, strict-transport-security=yes, x-frame-options=yes, vary=yes, x-content-type-options=yes
/assets/style.css 200 text/css
/assets/nav.js 200 application/javascript
/assets/editor.js 200 application/javascript
/assets/favicon.svg 200 image/svg+xml
```

Lighthouse (PageSpeed Insights, 2026-12-07):

```text
https://karim.lovestoblog.com/  mobile
Performance: 100  Accessibility: 100  Best Practices: 100  SEO: 100
First Contentful Paint = 1.2 s  Largest Contentful Paint = 1.2 s  Total Blocking Time = 0 ms  Cumulative Layout Shift = 0  Speed Index = 2.4 s
https://karim.lovestoblog.com/  desktop
Performance: 100  Accessibility: 100  Best Practices: 100  SEO: 100
First Contentful Paint = 0.3 s  Largest Contentful Paint = 0.3 s  Total Blocking Time = 0 ms  Cumulative Layout Shift = 0  Speed Index = 0.5 s
https://karim.lovestoblog.com/contact.php?lang=kk  mobile
Performance: 100  Accessibility: 100  Best Practices: 100  SEO: 100
https://karim.lovestoblog.com/post.php?id=1&lang=ru  mobile
Performance: 100  Accessibility: 100  Best Practices: 100  SEO: 100
```

W3C Nu Html Checker. Checking by address gets only the InfinityFree bot-check page (aes.js), so I sent the HTML that the same code (commit 9b0a4d1) gives on php -S. First run, post page:

```text
post_en.html: :46.32-46.35: error: The heading "h3" (with computed level 3) follows the heading "h1" (with computed level 1), skipping 1 heading level.
```

After the fix (h3 in a post becomes h2 on the post page):

```text
about_en.html: no errors or warnings
admin_dash_ru.html: no errors or warnings
admin_edit_kk.html: no errors or warnings
contact_ru.html: no errors or warnings
home_kk.html: no errors or warnings
login_en.html: no errors or warnings
notfound_ru.html: no errors or warnings
post_en.html: no errors or warnings
privacy_kk.html: no errors or warnings
```

### 7.4 Manual user test

With at least one other person. Their role, not their name.

| Tester (role) | What they tried | What they found | What I corrected |
| --- | --- | --- | --- |
| A friend | Opened https://karim.lovestoblog.com on their own phone on 2026-12-07 and used the site as a visitor. | They liked the idea of the blog and said it is intuitive to use; everything looked right on the phone. They found no problems. | Nothing to correct after this test. Before it, my own phone-width check (T-14) had found and fixed the footer, the sideways scroll and the admin list on phones. |
| A second friend (classmate), after iteration 4 | I sent the link in Telegram on 2026-12-07 at 17:56; they looked at the site with the gallery and the new posts. | They wrote that it turned out cool and that I can write new posts and upload photos without rewriting the site, and later: very functional, I will follow it (evidence/user-test-friend-2.png). They found no problems. | Nothing to correct. Their point is the main goal of the project (decision 1 in 4.4). |

### 7.5 Security and dependability

| Area | Status | Evidence |
| --- | --- | --- |
| HTTPS | done | InfinityFree gives free subdomains a shared certificate (the SSL page says custom certificates are not needed for them). http://karim.lovestoblog.com/about.php redirects to https (T-09), config has force_https, and the site sends Strict-Transport-Security. |
| Input validation | done | contact.php checks every field on the server (name up to 100, e-mail format, message 10 to 2000, hidden trap field). The editor cleans post HTML with Sanitizer (allow-list). All SQL uses prepared statements. Tested in T-07 and T-12. |
| Secret handling | done | The database password and the admin password hash are only in config.php on the server. config.php is in site/.gitignore and blocked by .htaccess. The repository has only config.example.php with empty values. The checker W2 found no keys. |
| Authentication (`none`, or the threat model) | implemented | Threat: a stranger guesses the password or steals the session and posts on my blog. Defence: password_hash and password_verify, 5 tries per IP then 15 minutes block (saved before the check, review finding 1), session id changes at login, HttpOnly, Secure, SameSite=Lax cookie, 30 minutes idle timeout, CSRF token on every form. Even with a stolen session, post HTML is cleaned, so no script can reach visitors. |
| Graceful failure | done | When the database did not work (config.php without a password on the host), every page showed a short Something went wrong page in the current language with a link home, and no PHP error or path. A missing post or page shows 404. A broken image in a post shows its alt text. |
| Backup of source files | done | The source is in git on GitHub (branch tsis-01). The database can be exported in phpMyAdmin (Export tab). On 2026-12-07 at about 17:35 all five posts disappeared from the live database while photos stayed; the next post got id 8, so the rows were deleted one by one, not the table. Neither I nor the assistant pressed Delete, and the free host has no request log, so the cause is unknown. Copies of three posts were in a work folder. Lesson: export the database after every new post, and I changed nothing in the code because the only delete path needs a login, a CSRF token and a confirmation. |

---

## 8. Task 7 — AI workflow and agentic review

### 8.1 Context engineering

What the assistant received, instead of a vague prompt.

| Context | How I gave it |
| --- | --- |
| Requirements | I copied report section 2 (FR, NFR, stories, AC) into a file requirements.md next to the code, and every prompt says to read it first. |
| Repository map | The prompts list the folders (pages, admin, inc, lang, assets, sql) and what is in each. The first prompt gave the full file structure the code must have. |
| Constraints | Written in the prompt: PHP 8 and MySQL on free InfinityFree, no framework, no build step, no CDN, only my true facts, no student ID or phone, config.php not in git. |
| Relevant files | Each chat got only a folder with the files it needed: the first build got the design files and diagrams; the review got a copy of site/ at d7f2d7f; the refactoring got site/ and AGENTS.md. |

### 8.2 The agentic review

The prompt you sent the reviewing agent, exactly. It reviews the code against your requirements,
security, accessibility and maintainability.

```text
You are reviewing the code of my personal blog website in the folder site/ (PHP 8 + MySQL/SQLite through PDO, plain HTML, CSS and JS, hosted on free InfinityFree). My requirements are in requirements.md (FR-01..FR-12, NFR-01..NFR-08, user stories US-01..US-07 and acceptance criteria AC-01..AC-12). Repository map: pages in site/*.php and site/admin/*.php, shared code in site/inc/ (Auth, Csrf, Sanitizer, PostRepository, MessageRepository, DateFormatter, i18n, helpers, header, footer), texts in site/lang/kk.php, ru.php, en.php, assets in site/assets/, schemas in site/sql/.

Review the code against: 1) my requirements and acceptance criteria (say which FR, NFR or AC is not met), 2) security (XSS, the HTML sanitizer, CSRF, SQL injection, session and login handling, the login attempt limit, secrets, .htaccess protection), 3) accessibility (labels, alt, contrast, keyboard, lang attributes), 4) maintainability (duplication, dead code, structure). Do not change any files. Give a numbered list of findings, most important first. For each finding give the file and line, what is wrong, why it matters, and a concrete fix. Mark each one as high, medium or low.
```

The agent was a new Claude Code chat (claude -p) that could only read files. Its full answer, with 23 findings, is Exchange 3 in ai-evidence.md.

### 8.3 Suggestions and decisions

At least 3 `accepted`, 1 `corrected` (accepted after you fixed it) and 1 `rejected`.

| # | Suggestion | Decision | Reason | Evidence |
| --- | --- | --- | --- | --- |
| 1 | Finding 1: save the login try before password_verify, so parallel requests cannot pass the limit (NFR-05, AC-07) | accepted | I read Auth.php: the failure was saved only after the slow password check, so the finding is real. | Fixed in 1724710. curl test: 5 wrong passwords block the login, the right password on the 6th try is blocked too. |
| 2 | Finding 2: the block must count from the newest failure, not the oldest (AC-07) | accepted | The query sorts newest first and the code used end(), which is the oldest try. AC-07 says 15 minutes. | Fixed in 1724710, Auth.php secondsBlocked uses reset(). |
| 3 | Finding 4: use the fixed zone Etc/GMT-5 so the time does not depend on the host's time-zone data (FR-02) | accepted | Almaty is UTC+5 since 2024 and I cannot control the tz data on InfinityFree. | Fixed in 1724710. php -r with Etc/GMT-5 prints +05:00. |
| 4 | Finding 22: block editor backup files like config.php~ and .orig in .htaccess | accepted | A backup copy of config.php would show the database password. | Fixed in 1724710, the FilesMatch pattern in site/.htaccess. |
| 5 | Finding 6: allow only my own images and set img-src 'self' | corrected | I cannot upload images from the admin area on free hosting, so only own images is too strict. I took the safe part: the server adds referrerpolicy=no-referrer, and from finding 20 loading=lazy, to every image. | Fixed in 1724710, Sanitizer::FIXED. Sanitizer test output shows the new attributes. |
| 6 | Finding 11: add page number links so old posts are within 2 clicks (NFR-02) | rejected | NFR-02 is about the pages of the site (blog, about, contact, privacy), and they are 1 click from home. The blog will have few posts for a long time, and Newer and Older are enough. | No change. The menu in inc/header.php reaches every page in 1 click. |
| 7 | Finding 13: move the native language names (Қазақша, Русский, English) into the language files | rejected | The switch must show each language in its own name, the same on every page, so these names do not change with the language. This is the usual way. | No change, inc/i18n.php LABELS. |

---

## 9. Task 8 — deployment and launch

### 9.1 Launch record

| | |
| --- | --- |
| Public URL (https://…) | https://karim.lovestoblog.com |
| Final commit | 9489807 (the code on the host is site/ from this commit, without config.php, router.php and the .md files; the first launch was 5c1a81c) |
| Release tag | tsis-01-release |
| Launch date | 2026-12-07 |
| Hosting limitations | InfinityFree free plan: PHP mail() does not work (messages are only in the admin area), a JavaScript bot check blocks curl and online checkers, no PHP error log to read, a daily hits limit of 50000, deploy only by FTP or the online file manager. |
| Known limitations | Posts are not translated: they are shown in the language I wrote them in (decision 5). The place of a photo needs OpenStreetMap on the internet, and only JPEG and WebP have GPS. The five first posts were lost from the database (7.5) and are not back yet. The login limit counts by IP address. |

### 9.2 Checks on the deployed site

**Result:** `PASS` or `FAIL`, on the public URL.

| Check | Result | Note |
| --- | --- | --- |
| Every language | PASS | kk, ru and en on all pages, html lang right (T-01, T-02) |
| Every navigation path | PASS | Menu, footer, switch, back link on the post page and 404 home link (T-01, T-04) |
| Every asset (images, fonts, styles) | PASS | style.css, nav.js, editor.js, gallery.js and favicon.svg give 200; Unbounded.woff2 and Onest.woff2 load (document.fonts.check true for both); the photos in uploads/ load in the gallery and in posts |
| Every form | PASS | Contact form on the live site: empty form gave the three errors, a test message (name TSIS check, test@example.org) gave Thank you! and appeared in the admin area; the admin editor saved and published the first post on the live site; after iteration 4 the Photos form uploaded a picture and the editor published three posts on the live site |
| Mobile layout | PASS | No horizontal scroll at 500 px in Chrome and 390 px in Safari, menu button works with mouse and keyboard (T-03, T-13) |

### 9.3 Checks I am keeping as FAIL or ERROR

Use the same IDs as `known_fails` in `submission.yml`. Write `none` if the run is clean.

| Check | Why it stays |
| --- | --- |
| none | The checker run is clean. |

---

## 10. Reflection

<!-- 400-600 words, in your own words, without the assistant: what changed from the first prompt to
     launch, what you verified, the remaining limitations, and the next improvement.
     Worthless: "Vibe coding was fun and the AI built my website quickly."
     Worth everything: "The first output had one HTML file per language, three copies of every
     section; T-04 failed when I changed my major in one of them. Moving the texts into
     lang/kk.json, ru.json and en.json made ..." -->

<!-- Write your reflection below this line -->

My first prompt asked for a blog in three languages where every post had a title and a separate text for Kazakh, Russian and English. The first output from Claude Code had 40 files and it worked on the first run with php -S, but it was not the blog I had in my head. I wanted something like the blog in the film The Social Network: a date line on top and then the text, like a diary. So the site changed a lot between the first prompt and the launch. First I made the title optional, then I removed it, so now the date line is the heading of a post. I removed the three language versions of a post, because I write in English or Russian and I do not want unchecked machine text on my page. I thought about the Google Cloud Translation API, but it needs a bank card for billing, an API key on the server, and the course does not accept machine translation that nobody checked. I removed the date and time field, and later I brought it back, because I want to choose the time of a post myself. On phones I moved the About me block above the posts.

I verified more than I expected. The agentic review found a real problem: the login limit counted wrong passwords only after the slow password check, so many requests at the same time could try more than five passwords. After the fix I tested it with curl, and the sixth try was blocked even with the right password. The review also found that the block could end too early and that the time zone depended on the server. The second AI agent checked the translations and found that the Kazakh word оқу means both reading and studying, so my interests list was confusing. On InfinityFree every page showed my error page, and a small diagnostic script showed that I had typed the wrong database password. Before the launch I took 40 screenshots of all pages on a phone and a desktop, in light and dark mode. They showed that the footer stood in the middle of short pages, that a long word pushed the page to the right, and that the admin list was cut on a phone. I fixed these, and then Lighthouse gave 100 in all four categories and the W3C checker found no errors after one fix of the heading levels.

Some limitations remain. Posts are not translated, so a reader who knows only Kazakh may not understand a post in English. InfinityFree blocks curl and online checkers with a JavaScript test, so I had to test many things in the browser. PHP mail does not work there, so I only see messages in the admin area. After the launch I added photo upload and a gallery, and then my first five posts disappeared from the database without a known cause, so I learned that a backup of the database matters as much as git.

The next improvement I want is a regular export of the database, so a lost post can come back in a minute. After that I would add an archive page by month, so old posts are easy to find without pressing Older posts many times.

