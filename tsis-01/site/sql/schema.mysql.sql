-- Karim's blog: MySQL / MariaDB schema (InfinityFree).
-- Import it in phpMyAdmin (Import tab) into the database from config.php.
-- All times are stored in UTC as 'YYYY-MM-DD HH:MM:SS'; the site shows them in Asia/Almaty.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS posts (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  status       VARCHAR(10)  NOT NULL DEFAULT 'draft',
  published_at DATETIME     NOT NULL,
  title_kk     VARCHAR(200) NOT NULL DEFAULT '',
  title_ru     VARCHAR(200) NOT NULL DEFAULT '',
  title_en     VARCHAR(200) NOT NULL DEFAULT '',
  body_kk      MEDIUMTEXT   NOT NULL,
  body_ru      MEDIUMTEXT   NOT NULL,
  body_en      MEDIUMTEXT   NOT NULL,
  created_at   DATETIME     NOT NULL,
  updated_at   DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_posts_feed (status, published_at),
  CONSTRAINT chk_posts_status CHECK (status IN ('draft', 'published'))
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
