-- Karim's blog: MySQL / MariaDB schema (InfinityFree).
-- Import it in phpMyAdmin (Import tab) into the database from config.php.
-- A post has one text, shown the same in every language (no title, no language versions).
-- published_at is set by the server when the post is published for the first time.
-- All times are stored in UTC as 'YYYY-MM-DD HH:MM:SS'; the site shows them in Asia/Almaty.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS posts (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  status       VARCHAR(10)  NOT NULL DEFAULT 'draft',
  published_at DATETIME     NOT NULL,
  body         MEDIUMTEXT   NOT NULL,
  created_at   DATETIME     NOT NULL,
  updated_at   DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_posts_feed (status, published_at),
  CONSTRAINT chk_posts_status CHECK (status IN ('draft', 'published'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Gallery: one row per uploaded photo. The files are uploads/<file> and uploads/<thumb>.
-- place is '' when the place is unknown.
CREATE TABLE IF NOT EXISTS photos (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  file         VARCHAR(64)  NOT NULL,
  thumb        VARCHAR(64)  NOT NULL,
  width        INT UNSIGNED NOT NULL,
  height       INT UNSIGNED NOT NULL,
  place        VARCHAR(100) NOT NULL DEFAULT '',
  published_at DATETIME     NOT NULL,
  created_at   DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_photos_published (published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Small site settings, for example avatar_photo_id.
CREATE TABLE IF NOT EXISTS settings (
  name  VARCHAR(50)  NOT NULL,
  value VARCHAR(255) NOT NULL,
  PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(254) NOT NULL,
  body       TEXT         NOT NULL,
  created_at DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_messages_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ip           VARCHAR(45)  NOT NULL,
  attempted_at DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_login_attempts_ip (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
