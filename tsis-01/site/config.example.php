<?php
/**
 * Copy this file to config.php and fill in your own values.
 * config.php is listed in .gitignore: never commit it (it holds the DB password and the admin hash).
 */
return [
    // --- Database (PDO DSN) -------------------------------------------------
    // Local development with SQLite (create the file with the command in README.md):
    'db_dsn'  => 'sqlite:' . __DIR__ . '/data/blog.sqlite',
    'db_user' => null,
    'db_pass' => null,

    // InfinityFree (MySQL). Values are in the control panel under "MySQL Databases":
    // 'db_dsn'  => 'mysql:host=sqlXXX.infinityfree.com;dbname=if0_XXXXXXXX_blog;charset=utf8mb4',
    // 'db_user' => 'if0_XXXXXXXX',
    // 'db_pass' => 'your-database-password',

    // --- Admin password ----------------------------------------------------
    // Only the hash, never the password. Create it with (type the password, then Enter):
    //   php -r 'echo password_hash(trim(fgets(STDIN)), PASSWORD_DEFAULT), PHP_EOL;'
    // Paste it inside SINGLE quotes, because the hash contains "$".
    'admin_password_hash' => '',

    // --- Site --------------------------------------------------------------
    // '' when the site is at the domain root, for example '/blog' when it is in a sub-folder.
    'base_path' => '',
    // true on the host once SSL is active: HTTP is redirected to HTTPS and cookies are always Secure.
    'force_https' => false,
    // true only on your computer: shows PHP errors in the page.
    'debug' => false,
];
