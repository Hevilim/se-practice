<?php
/**
 * English interface texts. kk.php and ru.php must have exactly the same keys.
 * Placeholders like {year} are filled in by t().
 */
defined('BLOG_ROOT') || exit;

return [
    // ---- Site and layout -------------------------------------------------
    'site.name' => "Karim's blog",
    'site.admin_name' => "Karim's blog · Admin",
    'skip_link' => 'Skip to main content',
    'nav.label' => 'Main menu',
    'nav.blog' => 'Blog',
    'nav.about' => 'About',
    'nav.contact' => 'Contact',
    'nav.menu' => 'Menu',
    'lang.switch_label' => 'Language',
    'footer.privacy' => 'Privacy',
    'footer.copyright' => '© {year} Karim Aliyev',

    // ---- Date line (FR-02): Sunday, December 6th, 2026 · 8:13pm ------------
    'date.format' => '{weekday}, {month} {dayOrdinal}, {year} · {time12}',
    'date.months' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
    'date.weekdays' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
    'date.am' => 'am',
    'date.pm' => 'pm',

    // ---- Language names ---------------------------------------------------
    // used in "This post is only available in ..."

    // ---- Facts about me (FR-04) ------------------------------------------
    'person.name' => 'Karim Aliyev',
    'person.study' => 'KBTU, Information Systems, 3rd year',
    'person.school' => 'Lyceum No. 71 (physics and maths)',
    'interest.chess' => 'chess',
    'interest.films' => 'films',
    'interest.music' => 'music',
    'interest.reading' => 'reading',

    // ---- Home --------------------------------------------------------------
    'home.description' => "Karim Aliyev's personal blog: posts, a few facts about me and a contact form.",
    'home.heading' => 'Blog',
    'home.empty' => 'There are no posts yet.',
    'home.pagination' => 'Pages',
    'home.newer' => '← Newer posts',
    'home.older' => 'Older posts →',
    'home.page_of' => 'Page {n} of {total}',
    'aside.heading' => 'About me',
    'aside.interests' => 'Interests',
    'aside.more' => 'More about me',

    // ---- Post --------------------------------------------------------------
    'post.description' => "A post from Karim Aliyev's blog.",
    'post.back' => '← Back to the blog',

    // ---- About -------------------------------------------------------------
    'about.title' => 'About me',
    'about.description' => 'Karim Aliyev: 3rd-year Information Systems student at KBTU. School: Lyceum No. 71. Interests: chess, films, music and reading.',
    'about.heading' => 'About me',
    'about.intro' => 'Hi! My name is Karim Aliyev.',
    'about.study_heading' => 'Study',
    'about.study_text' => 'I study Information Systems at the Kazakh-British Technical University (KBTU). I started in 2024 and am now in my 3rd year.',
    'about.school_heading' => 'School',
    'about.school_text' => 'My school was Lyceum No. 71, with a focus on physics and maths.',
    'about.interests_heading' => 'Interests',
    'about.interests' => ['Chess', 'Films', 'Music', 'Reading: articles and books'],
    'about.contact_text' => 'Would you like to write to me?',
    'about.contact_link' => 'Go to the contact page',

    // ---- Contact (FR-10) ---------------------------------------------------
    'contact.title' => 'Contact',
    'contact.description' => 'Write to Karim Aliyev: e-mail address and a contact form.',
    'contact.heading' => 'Contact',
    'contact.intro' => 'Write to me:',
    'contact.or_form' => 'Or send a message with this form.',
    'contact.name' => 'Name',
    'contact.email' => 'E-mail',
    'contact.message' => 'Message',
    'contact.message_hint' => '10 to 2000 characters.',
    'contact.send' => 'Send',
    'contact.trap' => 'Leave this field empty',
    'contact.errors_heading' => 'Please fix the errors below:',
    'contact.thanks_heading' => 'Thank you!',
    'contact.thanks' => 'Your message has been sent.',
    'contact.send_another' => 'Send another message',
    'contact.privacy_note' => 'The form stores only your name, your e-mail and your message.',
    'contact.privacy_link' => 'Read the privacy statement',

    // ---- Validation --------------------------------------------------------
    'validation.name_required' => 'Please enter your name.',
    'validation.name_too_long' => 'The name must be at most 100 characters.',
    'validation.email_required' => 'Please enter your e-mail address.',
    'validation.email_invalid' => 'The e-mail address is not valid.',
    'validation.message_required' => 'Please write a message.',
    'validation.message_length' => 'The message must be 10 to 2000 characters long.',
    'validation.body_missing' => 'The text is empty.',
    'validation.body_too_long' => 'The text is too long.',
    'validation.img_alt_missing' => 'Every image needs a short alt text, for example <img src="..." alt="My chess board">.',

    // ---- Privacy (FR-11) -------------------------------------------------
    'privacy.title' => 'Privacy',
    'privacy.description' => 'What this website stores about visitors and what it does not.',
    'privacy.heading' => 'Privacy',
    'privacy.intro' => 'This page explains what this website stores about you and what it does not.',
    'privacy.stores_heading' => 'What the site stores',
    'privacy.stores' => [
        'Contact form: your name, your e-mail address, your message and the time it was sent. I use them only to read and answer your message. Nobody else sees them, and I delete messages in the admin area when I no longer need them.',
        'Language cookie: a cookie called “lang” remembers the language you chose (kk, ru or en) for one year. It contains nothing else.',
        'Session cookie: when you open the contact form, a short session cookie protects the form against forged requests. It is deleted when you close the browser or after 30 minutes without activity.',
        'Failed admin logins: the IP address and time of each failed admin login are kept for about one day to stop password guessing.',
    ],
    'privacy.not_heading' => 'What the site does not do',
    'privacy.not' => [
        'No analytics, no advertising and no tracking.',
        'No third-party cookies, no social media buttons, no external fonts or scripts.',
        'No accounts and no comments for visitors.',
        'Messages are not shared with anyone and are not used for newsletters.',
    ],
    'privacy.third_heading' => 'Images and hosting',
    'privacy.third' => [
        'Some posts may show images from other websites over HTTPS. When your browser loads such an image, that website can see your IP address.',
        'The site is hosted by InfinityFree. The hosting provider may keep technical server logs and may set its own technical cookie to protect the site against bots. See the InfinityFree privacy policy for details.',
    ],
    'privacy.contact_heading' => 'Questions and deletion',
    'privacy.contact_text' => 'If you want me to delete your message or have a question, write to:',

    // ---- 404 and errors (FR-12) ------------------------------------------
    'notfound.title' => 'Page not found',
    'notfound.description' => 'This page does not exist.',
    'notfound.heading' => 'Page not found',
    'notfound.text' => 'The page you are looking for does not exist or has been removed.',
    'notfound.home' => 'Go to the home page',
    'error.server_title' => 'Something went wrong',
    'error.server_text' => 'Please try again later.',
    'error.csrf' => 'The form has expired. Please try again.',

    // ---- Admin: menu and login (FR-06) -----------------------------------
    'admin.nav_label' => 'Admin menu',
    'admin.dashboard' => 'Dashboard',
    'admin.new_post' => 'New post',
    'admin.view_site' => 'View site',
    'admin.logout' => 'Log out',
    'login.title' => 'Log in',
    'login.description' => 'Owner login for the blog admin area.',
    'login.heading' => 'Owner login',
    'login.password' => 'Password',
    'login.submit' => 'Log in',
    'login.wrong' => 'Wrong password.',
    'login.blocked' => 'Too many wrong passwords. Login is blocked. Try again in {minutes} min.',
    'login.not_configured' => 'The admin password is not set in config.php.',
    'login.expired' => 'Your session ended after 30 minutes without activity. Please log in again.',
    'login.logged_out' => 'You have logged out.',
    'logout.title' => 'Log out',
    'logout.heading' => 'Log out of the admin area?',
    'logout.submit' => 'Log out',

    // ---- Admin: dashboard --------------------------------------------------
    'dash.title' => 'Dashboard',
    'dash.description' => 'Posts and contact messages.',
    'dash.posts' => 'Posts',
    'dash.messages' => 'Messages',
    'dash.no_posts' => 'There are no posts yet.',
    'dash.no_messages' => 'There are no messages.',
    'dash.col_title' => 'Text',
    'dash.col_status' => 'Status',
    'dash.col_date' => 'Date',
    'dash.col_actions' => 'Actions',
    'dash.edit' => 'Edit',
    'dash.view' => 'View',
    'dash.delete' => 'Delete',
    'dash.msg_from' => 'From',
    'dash.msg_delete_confirm' => 'Delete this message?',
    'dash.deleted' => 'The post has been deleted.',
    'dash.msg_deleted' => 'The message has been deleted.',
    'status.draft' => 'Draft',
    'status.published' => 'Published',

    // ---- Admin: editor (FR-07) -------------------------------------------
    'edit.title_new' => 'New post',
    'edit.title_edit' => 'Edit post',
    'edit.description' => 'Post editor with live preview.',
    'edit.body' => 'Text in HTML',
    'edit.allowed_help' => 'Allowed tags: {tags}. Links: http, https and mailto only. Images: https only, please add alt text.',
    'edit.status_now' => 'Status: {status}',
    'edit.save_draft' => 'Save draft',
    'edit.publish' => 'Publish',
    'edit.preview' => 'Preview',
    'edit.preview_note' => 'The server cleans the HTML again when it saves and when it shows the post.',
    'edit.preview_empty' => 'Start typing to see the preview.',
    'edit.errors_heading' => 'Please fix the errors below:',
    'edit.saved_draft' => 'The draft has been saved.',
    'edit.delete' => 'Delete post',
    'edit.delete_heading' => 'Delete this post?',
    'edit.delete_text' => 'This cannot be undone: “{title}”.',
    'edit.delete_confirm' => 'Yes, delete',
    'edit.cancel' => 'Cancel',
];
