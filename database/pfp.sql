-- Papua Future Project: single-file database setup and safe schema updater.
-- Select the target database in phpMyAdmin, then import this file.
-- Creates missing tables, adds current content, bilingual English fields, and per-batch registration-link
-- fields to older PFP databases, and seeds starter content only when no PFP tables exist yet.
-- Existing content and applicant records are preserved on re-import.
-- Compatible with MySQL 8+ and MariaDB 10.6+.
-- Source of truth: docs/SCHEMA.md and docs/ERD.md.

SET @pfp_is_fresh_install := NOT EXISTS (
  SELECT 1
  FROM information_schema.tables
  WHERE table_schema = DATABASE()
    AND table_name IN (
      'schema_migrations', 'admin_users', 'batches', 'team_members',
      'programs', 'posts'
    )
);

SET NAMES utf8mb4;
SET time_zone = '+09:00';

CREATE TABLE IF NOT EXISTS schema_migrations (
  migration VARCHAR(190) NOT NULL,
  applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (migration)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email         VARCHAR(190) NOT NULL,
  name          VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pembatas laju untuk login admin, form pendaftaran, dan form kontak.
-- bucket: login, join, contact. identifier: hash dari IP (dan email untuk login).
CREATE TABLE IF NOT EXISTS rate_limits (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  bucket     VARCHAR(40) NOT NULL,
  identifier VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rate_limits_lookup (bucket, identifier, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hanya satu baris, id selalu 1. Dibuat oleh seed.
CREATE TABLE IF NOT EXISTS about_content (
  id         TINYINT UNSIGNED NOT NULL DEFAULT 1,
  story      MEDIUMTEXT NOT NULL,
  story_en   MEDIUMTEXT NULL,
  vision     TEXT NOT NULL,
  vision_en  TEXT NULL,
  mission    TEXT NOT NULL,
  mission_en TEXT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT chk_about_content_single CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'about_content' AND column_name = 'story_en') = 0,
  'ALTER TABLE about_content ADD COLUMN story_en MEDIUMTEXT NULL AFTER story',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'about_content' AND column_name = 'vision_en') = 0,
  'ALTER TABLE about_content ADD COLUMN vision_en TEXT NULL AFTER vision',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'about_content' AND column_name = 'mission_en') = 0,
  'ALTER TABLE about_content ADD COLUMN mission_en TEXT NULL AFTER mission',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

CREATE TABLE IF NOT EXISTS about_gallery_photos (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  image_source VARCHAR(500) NOT NULL,
  caption      VARCHAR(160) NOT NULL DEFAULT '',
  caption_en   VARCHAR(160) NULL,
  image_width  SMALLINT UNSIGNED NOT NULL DEFAULT 4,
  image_height SMALLINT UNSIGNED NOT NULL DEFAULT 3,
  sort_order   INT NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_about_gallery_public_order (is_published, sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'about_gallery_photos' AND column_name = 'caption_en') = 0,
  'ALTER TABLE about_gallery_photos ADD COLUMN caption_en VARCHAR(160) NULL AFTER caption',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

CREATE TABLE IF NOT EXISTS partners (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(160) NOT NULL,
  logo_path   VARCHAR(500) NULL,
  sort_order  INT NOT NULL DEFAULT 1,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_partners_public_order (is_active, sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS batches (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  batch_type ENUM('INTERN','VOLUNTEER') NOT NULL,
  name       VARCHAR(60) NOT NULL,
  google_form_url VARCHAR(500) NULL,
  registration_details TEXT NULL,
  registration_details_en TEXT NULL,
  deadline_at DATE NULL,
  is_open    TINYINT(1) NOT NULL DEFAULT 0,
  opened_at  DATETIME NULL,
  closed_at  DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_batches_type_name (batch_type, name),
  KEY idx_batches_type_open (batch_type, is_open),
  KEY idx_batches_type_id (batch_type, id),
  KEY idx_batches_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Store each registration link and its open/closed state on the matching batch.
SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'batches' AND column_name = 'google_form_url') = 0,
  'ALTER TABLE batches ADD COLUMN google_form_url VARCHAR(500) NULL AFTER name',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'batches' AND column_name = 'registration_details') = 0,
  'ALTER TABLE batches ADD COLUMN registration_details TEXT NULL AFTER google_form_url',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'batches' AND column_name = 'deadline_at') = 0,
  'ALTER TABLE batches ADD COLUMN deadline_at DATE NULL AFTER registration_details',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'batches' AND column_name = 'registration_details_en') = 0,
  'ALTER TABLE batches ADD COLUMN registration_details_en TEXT NULL AFTER registration_details',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

CREATE TABLE IF NOT EXISTS team_members (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  member_group ENUM('CORE','INTERN','VOLUNTEER') NOT NULL,
  batch_id     INT UNSIGNED NULL,
  name         VARCHAR(100) NOT NULL,
  role         VARCHAR(120) NOT NULL,
  role_en      VARCHAR(120) NULL,
  university   VARCHAR(120) NULL,
  bio          VARCHAR(400) NULL,
  bio_en       VARCHAR(400) NULL,
  long_bio     TEXT NULL,
  long_bio_en  TEXT NULL,
  photo_path   VARCHAR(255) NULL,
  home_photo_path VARCHAR(255) NULL,
  is_founder   TINYINT(1) NOT NULL DEFAULT 0,
  sort_order   INT NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_team_public_order (member_group, is_published, batch_id, sort_order, name),
  KEY idx_team_batch (batch_id),
  CONSTRAINT fk_team_members_batch
    FOREIGN KEY (batch_id) REFERENCES batches (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Separate the founder image used on Home from the Core Team profile image.
-- Safe to run repeatedly on existing PFP databases.
SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'team_members' AND column_name = 'home_photo_path') = 0,
  'ALTER TABLE team_members ADD COLUMN home_photo_path VARCHAR(255) NULL AFTER photo_path',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'team_members' AND column_name = 'role_en') = 0,
  'ALTER TABLE team_members ADD COLUMN role_en VARCHAR(120) NULL AFTER role',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'team_members' AND column_name = 'bio_en') = 0,
  'ALTER TABLE team_members ADD COLUMN bio_en VARCHAR(400) NULL AFTER bio',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'team_members' AND column_name = 'long_bio_en') = 0,
  'ALTER TABLE team_members ADD COLUMN long_bio_en TEXT NULL AFTER long_bio',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

CREATE TABLE IF NOT EXISTS programs (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug           VARCHAR(160) NOT NULL,
  category_label VARCHAR(40) NOT NULL,
  category_label_en VARCHAR(40) NULL,
  title          VARCHAR(160) NOT NULL,
  title_en       VARCHAR(160) NULL,
  summary        VARCHAR(400) NOT NULL,
  summary_en     VARCHAR(400) NULL,
  tagline        VARCHAR(220) NOT NULL,
  tagline_en     VARCHAR(220) NULL,
  body           MEDIUMTEXT NOT NULL,
  body_en        MEDIUMTEXT NULL,
  activities     TEXT NULL,
  activities_en  TEXT NULL,
  partners       TEXT NULL,
  info_rows      JSON NULL,
  stat1_value    VARCHAR(20) NULL,
  stat1_label    VARCHAR(40) NULL,
  stat2_value    VARCHAR(20) NULL,
  stat2_label    VARCHAR(40) NULL,
  cover_image    VARCHAR(255) NULL,
  sort_order     INT NOT NULL DEFAULT 0,
  is_featured    TINYINT(1) NOT NULL DEFAULT 0,
  is_published   TINYINT(1) NOT NULL DEFAULT 1,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_programs_slug (slug),
  KEY idx_programs_public_order (is_published, sort_order, title),
  KEY idx_programs_featured_order (is_published, is_featured, sort_order, title)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'programs' AND column_name = 'category_label_en') = 0,
  'ALTER TABLE programs ADD COLUMN category_label_en VARCHAR(40) NULL AFTER category_label',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'programs' AND column_name = 'title_en') = 0,
  'ALTER TABLE programs ADD COLUMN title_en VARCHAR(160) NULL AFTER title',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'programs' AND column_name = 'summary_en') = 0,
  'ALTER TABLE programs ADD COLUMN summary_en VARCHAR(400) NULL AFTER summary',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'programs' AND column_name = 'tagline_en') = 0,
  'ALTER TABLE programs ADD COLUMN tagline_en VARCHAR(220) NULL AFTER tagline',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'programs' AND column_name = 'body_en') = 0,
  'ALTER TABLE programs ADD COLUMN body_en MEDIUMTEXT NULL AFTER body',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'programs' AND column_name = 'activities_en') = 0,
  'ALTER TABLE programs ADD COLUMN activities_en TEXT NULL AFTER activities',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

CREATE TABLE IF NOT EXISTS program_photos (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  program_id INT UNSIGNED NOT NULL,
  file_path  VARCHAR(255) NOT NULL,
  caption    VARCHAR(160) NULL,
  caption_en VARCHAR(160) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_program_photos_program (program_id, sort_order),
  CONSTRAINT fk_program_photos_program
    FOREIGN KEY (program_id) REFERENCES programs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'program_photos' AND column_name = 'caption_en') = 0,
  'ALTER TABLE program_photos ADD COLUMN caption_en VARCHAR(160) NULL AFTER caption',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

CREATE TABLE IF NOT EXISTS posts (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug         VARCHAR(190) NOT NULL,
  category     ENUM('ACTIVITY','UPDATE','MEDIA','AWARD') NOT NULL,
  title        VARCHAR(190) NOT NULL,
  title_en     VARCHAR(190) NULL,
  excerpt      VARCHAR(300) NOT NULL,
  excerpt_en   VARCHAR(300) NULL,
  content      MEDIUMTEXT NOT NULL,
  content_en   MEDIUMTEXT NULL,
  cover_image  VARCHAR(255) NULL,
  author_name  VARCHAR(100) NOT NULL DEFAULT 'Tim Papua Future Project',
  meta_label   VARCHAR(120) NULL,
  source_name  VARCHAR(120) NULL,
  source_url   VARCHAR(500) NULL,
  published_at DATETIME NOT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_posts_slug (slug),
  KEY idx_posts_published (is_published, published_at),
  KEY idx_posts_category_published (category, is_published, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'posts' AND column_name = 'title_en') = 0,
  'ALTER TABLE posts ADD COLUMN title_en VARCHAR(190) NULL AFTER title',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'posts' AND column_name = 'excerpt_en') = 0,
  'ALTER TABLE posts ADD COLUMN excerpt_en VARCHAR(300) NULL AFTER excerpt',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'posts' AND column_name = 'content_en') = 0,
  'ALTER TABLE posts ADD COLUMN content_en MEDIUMTEXT NULL AFTER content',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

CREATE TABLE IF NOT EXISTS post_photos (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  post_id    INT UNSIGNED NOT NULL,
  file_path  VARCHAR(255) NOT NULL,
  caption    VARCHAR(160) NULL,
  caption_en VARCHAR(160) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_post_photos_post (post_id, sort_order),
  CONSTRAINT fk_post_photos_post
    FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'post_photos' AND column_name = 'caption_en') = 0,
  'ALTER TABLE post_photos ADD COLUMN caption_en VARCHAR(160) NULL AFTER caption',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

CREATE TABLE IF NOT EXISTS faqs (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  question     VARCHAR(300) NOT NULL,
  question_en  VARCHAR(300) NULL,
  answer       TEXT NOT NULL,
  answer_en    TEXT NULL,
  sort_order   INT NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_faqs_published_sort (is_published, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'faqs' AND column_name = 'question_en') = 0,
  'ALTER TABLE faqs ADD COLUMN question_en VARCHAR(300) NULL AFTER question',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

SET @pfp_ddl := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'faqs' AND column_name = 'answer_en') = 0,
  'ALTER TABLE faqs ADD COLUMN answer_en TEXT NULL AFTER answer',
  'SELECT 1'
);
PREPARE pfp_stmt FROM @pfp_ddl;
EXECUTE pfp_stmt;
DEALLOCATE PREPARE pfp_stmt;

CREATE TABLE IF NOT EXISTS contact_messages (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name  VARCHAR(100) NOT NULL,
  email      VARCHAR(190) NOT NULL,
  whatsapp   VARCHAR(20) NULL,
  message    TEXT NOT NULL,
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_contact_messages_read_created (is_read, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO about_content (id, story, vision, mission) VALUES (
  1,
  'Pada 2020, Bhrisco Jordy Dudi Padatu turun langsung ke Pulau Mansinam dan melihat anak-anak yang ingin belajar tetapi memiliki akses terbatas terhadap buku, guru, dan layanan kesehatan.\n\nPapua Future Project lahir dari kepedulian itu sebagai gerakan kecil yang dimulai dari satu tenda belajar dan relawan yang percaya bahwa setiap anak itu penting.\n\nGerakan ini terus bertumbuh untuk mendukung anak-anak dan komunitas di Papua Barat.',
  'Mewujudkan generasi Papua yang terdidik, sehat, dan berdaya untuk membangun tanah Papua.',
  'Menyelenggarakan program bimbingan belajar gratis di kampung binaan\nMeningkatkan akses kesehatan dan imunisasi anak Papua Barat\nMemberdayakan pemuda lokal sebagai agen perubahan komunitas\nMembangun kolaborasi lintas sektor bersama NGO, pemerintah, dan swasta'
);

-- Seed kolase Tentang Kami satu kali, sekaligus mengangkat sembilan foto yang sudah tampil di halaman lama.
-- Impor ulang pfp.sql tidak akan membuat ulang foto yang telah dihapus Admin.
SET @pfp_seed_about_gallery := NOT EXISTS (
  SELECT 1 FROM schema_migrations WHERE migration = '0017_create_about_gallery_photos.sql'
);

INSERT INTO about_gallery_photos
  (image_source, caption, image_width, image_height, sort_order, is_published)
SELECT 'https://res.cloudinary.com/crvzukvh/image/upload/f_auto,q_auto/tentangkami1', 'Belajar bersama anak-anak', 1200, 900, 1, 1 FROM DUAL WHERE @pfp_seed_about_gallery = 1
UNION ALL SELECT 'https://res.cloudinary.com/crvzukvh/image/upload/f_auto,q_auto/tentangkami2', 'Kegiatan relawan di lapangan', 900, 1200, 2, 1 FROM DUAL WHERE @pfp_seed_about_gallery = 1
UNION ALL SELECT 'https://res.cloudinary.com/crvzukvh/image/upload/f_auto,q_auto/tentangkami3', 'Aksi lingkungan di lapangan', 1200, 900, 3, 1 FROM DUAL WHERE @pfp_seed_about_gallery = 1
UNION ALL SELECT 'https://res.cloudinary.com/crvzukvh/image/upload/f_auto,q_auto/tentangkami4', 'Relawan bersama anak-anak', 900, 1200, 4, 1 FROM DUAL WHERE @pfp_seed_about_gallery = 1
UNION ALL SELECT 'https://res.cloudinary.com/crvzukvh/image/upload/f_auto,q_auto/tentangkami5', 'Kegiatan belajar di kampung', 1600, 900, 5, 1 FROM DUAL WHERE @pfp_seed_about_gallery = 1
UNION ALL SELECT 'https://res.cloudinary.com/crvzukvh/image/upload/f_auto,q_auto/tentangkami6', 'Nonton bersama anak-anak', 1000, 1000, 6, 1 FROM DUAL WHERE @pfp_seed_about_gallery = 1
UNION ALL SELECT 'https://res.cloudinary.com/crvzukvh/image/upload/f_auto,q_auto/tenatangkami7', 'Kebersamaan para relawan', 1200, 900, 7, 1 FROM DUAL WHERE @pfp_seed_about_gallery = 1
UNION ALL SELECT 'https://res.cloudinary.com/crvzukvh/image/upload/f_auto,q_auto/tentangkami8', 'Membaca bersama anak-anak', 900, 1125, 8, 1 FROM DUAL WHERE @pfp_seed_about_gallery = 1
UNION ALL SELECT 'https://res.cloudinary.com/crvzukvh/image/upload/f_auto,q_auto/tentangkami9', 'Foto bersama di pesisir', 1200, 900, 9, 1 FROM DUAL WHERE @pfp_seed_about_gallery = 1;

INSERT INTO team_members
  (member_group, name, role, bio, long_bio, photo_path, is_founder, sort_order, is_published)
SELECT 'CORE', 'Bhrisco Jordy Dudi Padatu', 'Founder & Ketua', 'Penggagas PFP sejak 2020 dari Pulau Mansinam, Papua Barat.', 'Bhrisco Jordy Dudi Padatu memulai Papua Future Project dari kepedulian terhadap akses pendidikan dan kesehatan anak-anak di Papua Barat.', 'img/team/Founder.jpg', 1, 1, 1 WHERE @pfp_is_fresh_install = 1
UNION ALL SELECT 'CORE', 'Koordinator Program', 'Koordinator Program', 'Bertanggung jawab atas pelaksanaan program di seluruh kampung binaan.', NULL, NULL, 0, 2, 1 WHERE @pfp_is_fresh_install = 1
UNION ALL SELECT 'CORE', 'Koordinator Relawan', 'Koordinator Relawan', 'Mengelola rekrutmen dan penugasan relawan dari seluruh Indonesia.', NULL, NULL, 0, 3, 1 WHERE @pfp_is_fresh_install = 1
UNION ALL SELECT 'CORE', 'Koordinator Kesehatan', 'Koordinator Kesehatan', 'Mengkoordinasikan program kesehatan dan imunisasi bersama mitra.', NULL, NULL, 0, 4, 1 WHERE @pfp_is_fresh_install = 1;

-- Isi struktur tim yang sudah dikonfirmasi. Update ini juga merapikan placeholder
-- lama dan aman dijalankan ulang karena anggota tambahan dicek berdasarkan nama.
UPDATE team_members
SET role = 'Project Leader', sort_order = 1, is_founder = 1
WHERE member_group = 'CORE' AND is_founder = 1
ORDER BY id ASC
LIMIT 1;

UPDATE team_members
SET name = 'Melanesia Wamafma', role = 'Youth Engagement & Participation Coordinator', bio = NULL,
    long_bio = NULL, sort_order = 4, is_founder = 0, is_published = 1
WHERE member_group = 'CORE' AND name = 'Koordinator Program';

UPDATE team_members
SET name = 'Zidane Fajar', role = 'Education & Environment Coordinator', bio = NULL,
    long_bio = NULL, sort_order = 9, is_founder = 0, is_published = 1
WHERE member_group = 'CORE' AND name = 'Koordinator Relawan';

UPDATE team_members
SET name = 'Jeanny Mansawan', role = 'Advocacy & Public Relations Coordinator', bio = NULL,
    long_bio = NULL, sort_order = 15, is_founder = 0, is_published = 1
WHERE member_group = 'CORE' AND name = 'Koordinator Kesehatan';

INSERT INTO team_members
  (member_group, batch_id, name, role, university, bio, long_bio, photo_path, is_founder, sort_order, is_published)
SELECT roster.member_group, NULL, roster.name, roster.role, NULL, NULL, NULL, NULL, roster.is_founder, roster.sort_order, 1
FROM (
  SELECT 'CORE' AS member_group, 'Floresty Da Lopez' AS name, 'Finance' AS role, 0 AS is_founder, 2 AS sort_order
  UNION ALL SELECT 'CORE', 'Sari Sitinjak', 'Secretary', 0, 3
  UNION ALL SELECT 'CORE', 'Melanesia Wamafma', 'Youth Engagement & Participation Coordinator', 0, 4
  UNION ALL SELECT 'CORE', 'Putri Sitompul', 'Youth Engagement & Participation', 0, 5
  UNION ALL SELECT 'CORE', 'Ruth Tabuni', 'Youth Engagement & Participation', 0, 6
  UNION ALL SELECT 'CORE', 'Fani Agatha', 'Youth Engagement & Participation', 0, 7
  UNION ALL SELECT 'CORE', 'Stevie Mauri', 'Youth Engagement & Participation', 0, 8
  UNION ALL SELECT 'CORE', 'Zidane Fajar', 'Education & Environment Coordinator', 0, 9
  UNION ALL SELECT 'CORE', 'Sofice Rumsayor', 'Education & Environment', 0, 10
  UNION ALL SELECT 'CORE', 'Adrian Maulana', 'Education & Environment', 0, 11
  UNION ALL SELECT 'CORE', 'Inri Muskitta', 'Education & Environment', 0, 12
  UNION ALL SELECT 'CORE', 'Fadli', 'Education & Environment', 0, 13
  UNION ALL SELECT 'CORE', 'Kezia Tutkey', 'Education & Environment', 0, 14
  UNION ALL SELECT 'CORE', 'Jeanny Mansawan', 'Advocacy & Public Relations Coordinator', 0, 15
  UNION ALL SELECT 'CORE', 'Chon Namudat', 'Advocacy & Public Relations', 0, 16
  UNION ALL SELECT 'CORE', 'Bryan Manurung', 'Advocacy & Public Relations', 0, 17
  UNION ALL SELECT 'CORE', 'Mario De Ornay', 'Advocacy & Public Relations', 0, 18
  UNION ALL SELECT 'CORE', 'Josua Nadeak', 'Advocacy & Public Relations', 0, 19
  UNION ALL SELECT 'CORE', 'Ainun Fajirah', 'Advocacy & Public Relations', 0, 20
) AS roster
WHERE NOT EXISTS (
  SELECT 1 FROM team_members existing
  WHERE existing.member_group = roster.member_group AND existing.name = roster.name
);

-- Batch internship pertama. Foto sengaja NULL agar dapat diunggah lewat panel admin.
INSERT IGNORE INTO batches (batch_type, name, is_open) VALUES ('INTERN', 'Batch 1', 0);
SET @intern_batch_1_id := (SELECT id FROM batches WHERE batch_type = 'INTERN' AND name = 'Batch 1' LIMIT 1);
INSERT INTO team_members
  (member_group, batch_id, name, role, university, photo_path, is_founder, sort_order, is_published)
SELECT 'INTERN', @intern_batch_1_id, 'A. Choiril Anwar EL-A.R', 'Divisi Web Development', 'Universitas Trunodjoyo Madura', NULL, 0, 1, 1 WHERE @pfp_is_fresh_install = 1
UNION ALL SELECT 'INTERN', @intern_batch_1_id, 'Rayhani Dilha', 'Divisi Digital Communication', 'Universitas Diponegoro', NULL, 0, 2, 1 WHERE @pfp_is_fresh_install = 1
UNION ALL SELECT 'INTERN', @intern_batch_1_id, 'Suckeyla Rivella', 'Divisi Program Development', 'Universitas Brawijaya', NULL, 0, 3, 1 WHERE @pfp_is_fresh_install = 1
UNION ALL SELECT 'INTERN', @intern_batch_1_id, 'Kayla Fitri Fathiyach', 'Divisi Program Development', 'Universitas Indonesia', NULL, 0, 4, 1 WHERE @pfp_is_fresh_install = 1;

INSERT IGNORE INTO programs (slug, category_label, title, summary, tagline, body, activities, partners, info_rows, stat1_value, stat1_label, stat2_value, stat2_label, sort_order, is_featured, is_published) VALUES
('bimbel-literasi', 'Pendidikan', 'Bimbingan Belajar & Literasi', 'Mendampingi anak-anak mengembangkan kemampuan membaca, menulis, dan berhitung melalui kegiatan belajar di kampung binaan.', 'Belajar bersama untuk membuka lebih banyak kesempatan.', 'Program bimbingan belajar mendukung literasi dasar anak-anak melalui kegiatan yang disesuaikan dengan kebutuhan dan kondisi komunitas setempat. Relawan mendampingi proses belajar secara rutin dan mendorong lingkungan yang aman serta menyenangkan bagi anak.', 'Bimbingan membaca, menulis, dan berhitung\nKegiatan belajar kelompok\nPojok baca dan donasi buku', NULL, JSON_ARRAY(JSON_OBJECT('label','Wilayah dampingan','value','Papua Barat')), '1000+', 'Anak terdampak', '13', 'Kampung binaan', 1, 1, 1),
('literasi-digital', 'Pendidikan', 'Literasi Digital', 'Mendampingi anak dan pemuda mengenal teknologi digital serta menggunakannya dengan aman dan bermanfaat.', 'Membuka akses belajar di dunia digital.', 'Kegiatan literasi digital mengenalkan perangkat, internet, dan keterampilan dasar teknologi secara bertahap. Materi mempertimbangkan ketersediaan perangkat dan konektivitas di lokasi kegiatan.', 'Pengenalan komputer dan perangkat digital\nKeterampilan dasar internet\nPendampingan penggunaan teknologi yang aman', NULL, NULL, NULL, NULL, NULL, NULL, 2, 1, 1),
('pojok-baca-donasi-buku', 'Pendidikan', 'Pojok Baca & Donasi Buku', 'Menghadirkan akses buku dan ruang baca yang dekat dengan anak-anak di kampung.', 'Mendekatkan buku dan kebiasaan membaca.', 'Pojok baca menyediakan ruang dan bahan bacaan yang dapat digunakan anak-anak serta komunitas. Donasi buku dikelola untuk mendukung akses bacaan yang sesuai.', 'Penyediaan pojok baca\nPengumpulan dan penyaluran buku\nAktivitas membaca bersama', NULL, NULL, NULL, NULL, NULL, NULL, 3, 0, 1),
('kesehatan-imunisasi', 'Kesehatan', 'Kesehatan & Imunisasi', 'Mendukung edukasi kesehatan anak dan akses layanan kesehatan di wilayah dampingan melalui kolaborasi.', 'Mendukung anak tumbuh sehat melalui edukasi dan kolaborasi.', 'Program kesehatan berfokus pada edukasi kesehatan anak dan dukungan kegiatan layanan bersama tenaga serta mitra terkait. Pelaksanaan mengikuti koordinasi dan arahan penyedia layanan kesehatan.', 'Edukasi kesehatan anak\nDukungan kegiatan imunisasi\nKolaborasi dengan tenaga kesehatan', 'Kolaborasi program dengan UNICEF/Kemenkes sesuai kegiatan yang diselenggarakan.', NULL, NULL, NULL, NULL, NULL, 4, 0, 1),
('pemberdayaan-pemuda', 'Pemuda', 'Pemberdayaan Pemuda Lokal', 'Membuka ruang bagi pemuda lokal untuk mengembangkan kepemimpinan dan berkontribusi bagi komunitas.', 'Pemuda lokal sebagai penggerak perubahan di komunitas.', 'Program mendorong pemuda lokal untuk terlibat dalam kegiatan komunitas, mengembangkan kapasitas diri, dan mengambil peran dalam inisiatif yang sesuai kebutuhan wilayahnya.', 'Kegiatan pengembangan kepemimpinan\nPelibatan pemuda dalam program komunitas\nRuang kolaborasi dan inisiatif lokal', NULL, NULL, NULL, NULL, NULL, NULL, 5, 1, 1);

INSERT IGNORE INTO schema_migrations (migration) VALUES
  ('0001_create_admin_users.sql'),
  ('0002_create_rate_limits.sql'),
  ('0003_create_about_content.sql'),
  ('0004_create_batches_and_team_members.sql'),
  ('0005_create_programs_and_photos.sql'),
  ('0006_create_posts_and_photos.sql'),
  ('0007_create_faqs_and_contact_messages.sql'),
  ('0008_create_applications.sql'),
  ('0009_seed_initial_programs.sql');


INSERT IGNORE INTO posts (slug, category, title, excerpt, content, author_name, meta_label, source_name, source_url, published_at, is_published) VALUES
('500-buku-baru', 'ACTIVITY', '500 Buku Baru Tiba di Pulau Mansinam', 'Donasi buku tiba di Pulau Mansinam untuk menambah bacaan anak-anak di pojok baca.', 'Pada Mei 2025, ratusan buku tiba di Pulau Mansinam setelah dikumpulkan dari para pendukung di berbagai wilayah. Buku-buku baru menambah bahan bacaan yang bisa dijelajahi anak-anak bersama relawan.\n\nPojok baca menyediakan ruang bagi anak-anak untuk membaca, berbagi cerita, dan belajar bersama. Donasi buku membantu memperluas pilihan bacaan yang tersedia.', 'Tim Papua Future Project', 'Kegiatan Lapangan', NULL, NULL, '2025-05-15 09:00:00', 1),
('imunisasi-dan-edukasi-kesehatan', 'ACTIVITY', 'Imunisasi dan Edukasi Kesehatan Anak', 'Kegiatan kolaborasi kesehatan mendukung edukasi dan akses layanan untuk keluarga di wilayah dampingan.', 'Papua Future Project mendukung kegiatan edukasi kesehatan dan layanan imunisasi melalui koordinasi dengan tenaga kesehatan serta mitra terkait. Kegiatan disesuaikan dengan kebutuhan kampung dan arahan petugas kesehatan.\n\nInformasi jadwal dan cakupan layanan mengikuti penyelenggara kesehatan setempat.', 'Tim Papua Future Project', 'Kesehatan', NULL, NULL, '2025-04-03 09:00:00', 1),
('pemuda-lokal-kembangkan-kepemimpinan', 'UPDATE', 'Pemuda Lokal Mengembangkan Kepemimpinan', 'Ruang belajar dan kolaborasi membantu pemuda lokal mengambil peran dalam kegiatan komunitas.', 'Papua Future Project mendorong keterlibatan pemuda lokal dalam kegiatan komunitas. Melalui pendampingan dan ruang kolaborasi, pemuda dapat mengembangkan keterampilan serta mengusulkan inisiatif yang sesuai dengan kebutuhan wilayah.\n\nKegiatan pemberdayaan pemuda terus disesuaikan bersama komunitas setempat.', 'Tim Papua Future Project', 'Pemberdayaan Pemuda', NULL, NULL, '2025-02-18 09:00:00', 1),
('belajar-bersama-anak-mansinam', 'ACTIVITY', 'Belajar Bersama Anak-anak di Mansinam', 'Kegiatan pendampingan literasi dasar dilakukan melalui sesi belajar yang menyesuaikan kebutuhan anak.', 'Relawan mendampingi anak-anak dalam kegiatan belajar membaca, menulis, dan berhitung. Sesi belajar dilakukan bersama dan disesuaikan dengan kebutuhan peserta.\n\nKegiatan ini merupakan bagian dari upaya PFP mendukung akses belajar anak di kampung dampingan.', 'Tim Papua Future Project', 'Pendidikan', NULL, NULL, '2024-11-12 09:00:00', 1),
('pojok-baca-ruang-literasi-komunitas', 'UPDATE', 'Pojok Baca sebagai Ruang Literasi Komunitas', 'Pojok baca mendekatkan bahan bacaan dan kegiatan membaca bersama kepada anak-anak.', 'Pojok baca memberi anak-anak dan komunitas ruang untuk mengenal buku serta membangun kebiasaan membaca. Koleksi bacaan dapat digunakan bersama dalam kegiatan belajar dan pendampingan.\n\nPFP terus mengajak masyarakat untuk berkolaborasi mendukung ketersediaan bahan bacaan yang sesuai.', 'Tim Papua Future Project', 'Literasi', NULL, NULL, '2024-08-20 09:00:00', 1),
('relawan-dukung-kegiatan-komunitas', 'ACTIVITY', 'Relawan Mendukung Kegiatan Komunitas', 'Relawan membantu pelaksanaan kegiatan pendidikan, kesehatan, dan aktivitas komunitas di wilayah dampingan.', 'Relawan bergabung bersama tim lokal untuk mendukung kegiatan PFP di lapangan. Sebelum kegiatan, relawan berkoordinasi dengan tim dan mengikuti pembekalan sesuai peran masing-masing.\n\nPFP mengutamakan kerja bersama komunitas dalam merancang dan menjalankan kegiatan.', 'Tim Papua Future Project', 'Relawan', NULL, NULL, '2024-05-10 09:00:00', 1),
('satu-indonesia-awards-2022', 'AWARD', 'Apresiasi SATU Indonesia Awards 2022', 'Papua Future Project menerima apresiasi melalui SATU Indonesia Awards 2022.', 'Apresiasi ini menjadi penyemangat bagi tim dan para relawan untuk melanjutkan kerja bersama anak-anak dan komunitas di Papua Barat. Terima kasih kepada seluruh pihak yang telah mendukung perjalanan PFP.', 'Tim Papua Future Project', 'SATU Indonesia Awards 2022', NULL, NULL, '2022-10-28 09:00:00', 1),
('mitra-ngo-potensial-unicef', 'AWARD', 'Apresiasi Mitra NGO Potensial UNICEF', 'Pengakuan atas kolaborasi dan kerja bersama untuk mendukung anak-anak.', 'Apresiasi sebagai mitra NGO potensial UNICEF mencerminkan pentingnya kolaborasi lintas organisasi. PFP berterima kasih kepada para mitra dan komunitas yang ikut mendukung kegiatan di Papua Barat.', 'Tim Papua Future Project', 'Mitra NGO Potensial UNICEF', NULL, NULL, '2023-06-15 09:00:00', 1),
('kolaborasi-kemenkes-ri', 'AWARD', 'Apresiasi Kolaborasi Kemenkes RI', 'Apresiasi atas kolaborasi untuk mendukung kegiatan kesehatan anak.', 'Kolaborasi dengan Kementerian Kesehatan Republik Indonesia mendukung upaya edukasi dan layanan kesehatan anak. PFP menghargai kontribusi tenaga kesehatan, mitra, relawan, dan komunitas dalam pelaksanaan kegiatan.', 'Tim Papua Future Project', 'Kolaborasi Kemenkes RI', NULL, NULL, '2024-03-01 09:00:00', 1),
('papua-future-project-young-on-top', 'MEDIA', 'Mengenal Papua Future Project dan Inisiatif Sosial Jordy', 'Liputan Young On Top membahas Papua Future Project dan gerakan sosial yang diprakarsai Jordy.', 'Baca liputan media untuk mengetahui lebih jauh tentang Papua Future Project dan upaya memperluas akses pendidikan serta kesehatan anak di Papua Barat.', 'Tim Papua Future Project', NULL, 'Young On Top', 'https://youngontop.com/5-apa-itu-papua-future-project-inisiatif-sosial-dari-bhrisco-jordy/', '2024-01-15 09:00:00', 1),
('papua-future-project-indorelawan', 'MEDIA', 'Papua Future Project di IndoRelawan', 'Profil organisasi Papua Future Project tersedia melalui direktori IndoRelawan.', 'Kunjungi profil IndoRelawan untuk informasi organisasi dan cara mendukung kegiatan Papua Future Project.', 'Tim Papua Future Project', NULL, 'IndoRelawan', 'https://www.indorelawan.org/organization/64b6b425459a1c0028c13b00', '2023-08-01 09:00:00', 1);

INSERT INTO faqs (question, answer, sort_order, is_published)
SELECT 'Bagaimana cara mendaftar jadi relawan Papua Future Project?', 'Kamu bisa mendaftar melalui halaman Bergabung saat pendaftaran batch relawan sedang dibuka. Tim kami akan menghubungi pendaftar setelah formulir ditinjau. Pantau Instagram @papuafutureproject untuk informasi pembukaan batch.', 1, 1 WHERE @pfp_is_fresh_install = 1
UNION ALL SELECT 'Apakah ada biaya untuk menjadi relawan?', 'Tidak ada biaya pendaftaran. Biaya transportasi dan akomodasi selama penugasan bergantung pada ketentuan batch dan diinformasikan oleh tim saat proses seleksi.', 2, 1 WHERE @pfp_is_fresh_install = 1
UNION ALL SELECT 'Berapa lama durasi penugasan relawan di lapangan?', 'Durasi penugasan bervariasi menurut program dan batch. Informasi durasi akan dicantumkan saat pendaftaran batch dibuka.', 3, 1 WHERE @pfp_is_fresh_install = 1
UNION ALL SELECT 'Apakah harus punya latar belakang pendidikan untuk jadi relawan pengajar?', 'Tidak harus. Yang terpenting adalah kemauan untuk belajar, beradaptasi, dan berkomitmen selama penugasan. Tim PFP memberikan pembekalan sebelum relawan turun ke lapangan.', 4, 1 WHERE @pfp_is_fresh_install = 1
UNION ALL SELECT 'Bagaimana cara mendonasikan buku ke Papua Future Project?', 'Hubungi kami melalui Instagram atau email untuk mendapatkan informasi pengiriman buku. Kami menerima buku pelajaran, buku cerita anak, dan ensiklopedia dalam kondisi baik.', 5, 1 WHERE @pfp_is_fresh_install = 1
UNION ALL SELECT 'Apakah Papua Future Project menerima kolaborasi dari organisasi lain?', 'Ya, kami terbuka untuk kolaborasi dari komunitas, perusahaan, maupun lembaga lain. Ceritakan ide atau proposalmu melalui formulir kontak atau email.', 6, 1 WHERE @pfp_is_fresh_install = 1
UNION ALL SELECT 'Di mana saja wilayah jangkauan program Papua Future Project?', 'Kegiatan PFP berpusat di Kabupaten Manokwari, Papua Barat. Pulau Mansinam menjadi salah satu titik utama kegiatan.', 7, 1 WHERE @pfp_is_fresh_install = 1
UNION ALL SELECT 'Bagaimana cara memantau perkembangan program Papua Future Project?', 'Ikuti Instagram @papuafutureproject atau baca halaman Berita & Kegiatan di website ini untuk mendapatkan kabar terbaru.', 8, 1 WHERE @pfp_is_fresh_install = 1;

SET @pfp_seed_partners := NOT EXISTS (
  SELECT 1 FROM schema_migrations WHERE migration = '0018_create_partners.sql'
);

INSERT INTO partners (name, logo_path, sort_order, is_active)
SELECT 'Astra', 'img/partners/satuan/01_Astra.png', 1, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'SATU Indonesia', 'img/partners/satuan/02_SATU_Indonesia.png', 2, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Kampung Berseri Astra', 'img/partners/satuan/03_Kampung_Berseri_Astra.png', 3, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'UNICEF', 'img/partners/satuan/04_UNICEF.png', 4, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Pemerintah Provinsi Papua Barat', 'img/partners/satuan/05_Provinsi_Papua_Barat.png', 5, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'HAKLI', 'img/partners/satuan/06_HAKLI.png', 6, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Indorelawan', 'img/partners/satuan/07_Indorelawan.png', 7, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'GKI Tanah Papua', 'img/partners/satuan/08_GKI_Tanah_Papua.png', 8, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'EcoNusa', 'img/partners/satuan/09_EcoNusa.png', 9, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Kementerian Kesehatan RI', 'img/partners/satuan/10_Kemenkes_RI.png', 10, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'PLN Peduli', 'img/partners/satuan/11_PLN_Peduli.png', 11, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'PLN', 'img/partners/satuan/12_PLN.png', 12, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'FOLU Net Sink 2030', 'img/partners/satuan/13_FOLU_Net_Sink_2030.png', 13, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Kementerian Lingkungan Hidup dan Kehutanan', 'img/partners/satuan/14_KLHK.png', 14, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Kementerian Keuangan RI', 'img/partners/satuan/15_Kementerian_Keuangan.png', 15, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Norwegian Ministry of Climate and Environment', 'img/partners/satuan/16_Norway_Climate_Environment.png', 16, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'FOLU Collaborative', 'img/partners/satuan/17_FOLU-COLL.png', 17, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'IEF', 'img/partners/satuan/18_IEF.png', 18, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Norwegian Ministry of Foreign Affairs', 'img/partners/satuan/19_Norway_Foreign_Affairs.png', 19, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Amerika Serikat', 'img/partners/satuan/20_Bendera_AS.png', 20, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'U.S. Department of State', 'img/partners/satuan/21_US_Department_of_State.png', 21, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'CCIP', 'img/partners/satuan/22_Lingkaran_CCIP.png', 22, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'NOVA', 'img/partners/satuan/23_NOVA.png', 23, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Indika Foundation', 'img/partners/satuan/24_Indika_Foundation.png', 24, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'President University', 'img/partners/satuan/25_President_University.png', 25, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'STIH Manokwari', 'img/partners/satuan/26_STIH_Manokwari.png', 26, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'The Asia Foundation', 'img/partners/satuan/27_The_Asia_Foundation.png', 27, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Our ConservaSea', 'img/partners/satuan/28_Our_ConservaSea.png', 28, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Violaceoflavens', 'img/partners/satuan/29_Violaceus_Ravens.png', 29, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'EcoDefender', 'img/partners/satuan/30_EcoDefender.png', 30, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'YAAPP', 'img/partners/satuan/31_YAAPP.png', 31, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Smilax', 'img/partners/satuan/32_Logo_S_belum_dikenal.png', 32, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Institut Hijau Indonesia', 'img/partners/satuan/33_Institut_Hijau_Indonesia.png', 33, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Green Leadership Indonesia', 'img/partners/satuan/34_Green_Leadership_Indonesia.png', 34, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'GAMA', 'img/partners/satuan/35_GAMA.png', 35, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'KULA', 'img/partners/satuan/36_KULA.png', 36, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'WRI Indonesia', 'img/partners/satuan/37_WRI_Indonesia.png', 37, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'DPD RI', 'img/partners/satuan/38_DPD_RI.png', 38, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'PATTIRO', 'img/partners/satuan/39_PATTIRO.png', 39, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Sa Perempuan Papua', 'img/partners/satuan/40_Sa_Perempuan_Papua.png', 40, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Bentara Papua', 'img/partners/satuan/41_Bentara_Papua.png', 41, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'Alternatifa', 'img/partners/satuan/42_Alternatifa.png', 42, 1 FROM DUAL WHERE @pfp_seed_partners = 1
UNION ALL SELECT 'PPI Wageningen EuroPowerment', 'img/partners/satuan/43_EuroPowerment.jpeg', 43, 1 FROM DUAL WHERE @pfp_seed_partners = 1;

UPDATE partners SET name = 'Alternatifa', logo_path = 'img/partners/satuan/42_Alternatifa.png', is_active = 1 WHERE sort_order = 42;
UPDATE partners SET name = 'PPI Wageningen EuroPowerment', logo_path = 'img/partners/satuan/43_EuroPowerment.jpeg', is_active = 1 WHERE sort_order = 43;

INSERT IGNORE INTO schema_migrations (migration) VALUES
  ('0010_seed_news_and_faqs.sql'),
  ('0011_create_application_forms.sql'),
  ('0012_expand_application_questions.sql'),
  ('0013_seed_default_application_questions.sql'),
  ('0014_add_founder_home_photo.sql'),
  ('0015_add_google_form_url.sql'),
  ('0016_google_forms_per_batch.sql'),
  ('0017_create_about_gallery_photos.sql'),
  ('0018_create_partners.sql'),
  ('0020_add_batch_registration_details.sql');

CREATE TABLE IF NOT EXISTS donations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id VARCHAR(64) NOT NULL,
  amount INT UNSIGNED NOT NULL,
  status ENUM('pending', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
  payment_type VARCHAR(40) NULL,
  provider_transaction_id VARCHAR(100) NULL,
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_donations_order_id (order_id),
  KEY idx_donations_status_created (status, created_at),
  KEY idx_donations_provider_transaction (provider_transaction_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO schema_migrations (migration) VALUES
  ('0021_create_donations.sql'),
  ('0023_add_bilingual_content_fields.sql');
