-- ============================================================
-- VELA Art Space - database structure (MySQL / MariaDB)
--
-- Import this file first, then seed.sql.
-- (Or just run:  php database/install.php   - it does both.)
--
-- The rules you asked for are built into the tables:
--   * Every artwork (and every showcase) MUST have an artist:
--       artworks.artist_id / showcases.artist_id are NOT NULL and point to artists.id.
--       An artist who still has artworks or showcases cannot be deleted.
--   * A picture can only be used ONCE on the whole website (home, new, showcase, events, artist photos):
--       every picture is a row in `pictures`, and pictures.path is UNIQUE.
--   * Liking an artwork / showcase  -> a row in artwork_likes / showcase_likes   (= "Saved artworks")
--     Following an artist           -> a row in artist_follows                   (= "Following")
--     Scheduling an event           -> a row in event_schedules                  (= "Scheduled events")
--   * Every account has its own artist profile (users.artist_id), so every user can post artworks and
--     events. Posts by normal users start as 'in_review' and only show on the website once an admin
--     approves them (artworks.status / events.status).
--   * Private chats: conversations + chat_messages (a chat is always between exactly two users).
-- ============================================================

CREATE DATABASE IF NOT EXISTS vela_artspace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vela_artspace;

-- Remove old copies first so the file can be imported again (this erases the data!).
DROP TABLE IF EXISTS collection_artworks;
DROP TABLE IF EXISTS collections;
DROP TABLE IF EXISTS submission_feedback;
DROP TABLE IF EXISTS admin_activity_logs;
DROP TABLE IF EXISTS notification_preferences;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS chat_hidden;
DROP TABLE IF EXISTS chat_messages;
DROP TABLE IF EXISTS conversations;
DROP TABLE IF EXISTS message_replies;   -- (old tables from earlier versions)
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS comments;
DROP TABLE IF EXISTS event_schedules;
DROP TABLE IF EXISTS artist_follows;
DROP TABLE IF EXISTS showcase_likes;
DROP TABLE IF EXISTS artwork_likes;
DROP TABLE IF EXISTS pictures;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS showcases;
DROP TABLE IF EXISTS artworks;
DROP TABLE IF EXISTS users;      -- users point to artists, so users go first
DROP TABLE IF EXISTS artists;

-- ------------------------------------------------------------
-- People who log in
-- ------------------------------------------------------------
CREATE TABLE users (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username           VARCHAR(30)  NOT NULL,
    email              VARCHAR(120) NOT NULL,
    password_hash      VARCHAR(255) NOT NULL,                 -- never the real password
    display_name       VARCHAR(80)  NOT NULL,
    title              VARCHAR(80)  NOT NULL DEFAULT 'Art enthusiast',
    bio                TEXT         NULL,
    location           VARCHAR(80)  NULL,
    avatar_path        VARCHAR(255) NULL,                     -- e.g. images/users/alya.jpg (NULL = show initials)
    is_admin           TINYINT(1)   NOT NULL DEFAULT 0,       -- 1 = admin (sees "Admin Overview")
    profile_visibility ENUM('private','public') NOT NULL DEFAULT 'private',
    artist_id          INT UNSIGNED NULL,                     -- this person's own artist profile (made when the account is created): the artist name shown on their posts
    created_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_artist (artist_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Artists (the people who made the artworks and showcases)
-- ------------------------------------------------------------
CREATE TABLE artists (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(80)  NOT NULL,
    joined_on   DATE         NOT NULL,
    is_featured TINYINT(1)   NOT NULL DEFAULT 0,              -- 1 = listed on the "Top Artists" page
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_artists_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Artworks (Home "Curated Selection" and the "New" page)
-- ------------------------------------------------------------
ALTER TABLE users
    ADD CONSTRAINT fk_users_artist FOREIGN KEY (artist_id) REFERENCES artists (id) ON DELETE SET NULL;

CREATE TABLE artworks (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title       VARCHAR(120) NOT NULL,
    artist_id   INT UNSIGNED NOT NULL,                        -- required: no artwork without an artist
    placement   ENUM('home','new') NOT NULL,                  -- which page shows it
    size        VARCHAR(40)  NOT NULL DEFAULT '',
    medium      VARCHAR(60)  NOT NULL DEFAULT '',
    year_text   VARCHAR(30)  NOT NULL DEFAULT '',
    location    VARCHAR(80)  NOT NULL DEFAULT '',
    price       VARCHAR(40)  NOT NULL DEFAULT '',
    description TEXT         NULL,
    status      ENUM('draft','in_review','published') NOT NULL DEFAULT 'published', -- only 'published' artworks are shown on the website
    submitted_by INT UNSIGNED NULL,                           -- the user who posted it (NULL for gallery content)
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_artworks_artist (artist_id),
    KEY idx_artworks_placement (placement),
    KEY idx_artworks_status (status),
    CONSTRAINT fk_artworks_artist FOREIGN KEY (artist_id) REFERENCES artists (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_artworks_submitter FOREIGN KEY (submitted_by) REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Artwork showcase (the gallery-room pictures)
-- ------------------------------------------------------------
CREATE TABLE showcases (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title       VARCHAR(120) NOT NULL,
    artist_id   INT UNSIGNED NOT NULL,                        -- required: no showcase without an artist
    location    VARCHAR(120) NOT NULL DEFAULT '',
    dates       VARCHAR(120) NOT NULL DEFAULT '',
    description TEXT         NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_showcases_artist (artist_id),
    CONSTRAINT fk_showcases_artist FOREIGN KEY (artist_id) REFERENCES artists (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Artspace events
-- ------------------------------------------------------------
CREATE TABLE events (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    location    VARCHAR(80)  NOT NULL,
    title       VARCHAR(120) NOT NULL,
    date_text   VARCHAR(80)  NOT NULL DEFAULT 'Date to be announced',
    time_text   VARCHAR(80)  NOT NULL DEFAULT 'Time to be announced',
    venue       VARCHAR(120) NOT NULL DEFAULT 'Venue placeholder',
    description TEXT         NULL,
    status      ENUM('draft','in_review','published') NOT NULL DEFAULT 'published', -- only 'published' events are shown on the website
    submitted_by INT UNSIGNED NULL,                           -- the user who posted it = the publisher you can chat with
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_events_status (status),
    CONSTRAINT fk_events_submitter FOREIGN KEY (submitted_by) REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Pictures. ONE table for every picture on the site.
-- path is UNIQUE, so the same picture can never appear on two different pages (or twice on one).
-- owner_type + owner_id say which artwork / showcase / event / artist the picture belongs to,
-- and (owner_type, owner_id) is UNIQUE too: one picture per item.
--   artist_thumb   = small photo on the Artists page
--   artist_profile = large photo on the artist's profile page
-- ------------------------------------------------------------
CREATE TABLE pictures (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    path       VARCHAR(255) NOT NULL,                         -- e.g. images/new/new-1.png
    owner_type ENUM('artwork','showcase','event','artist_thumb','artist_profile') NOT NULL,
    owner_id   INT UNSIGNED NOT NULL,
    file_hash  CHAR(64)     NULL,                             -- SHA-256 of an uploaded file: the same image can't be uploaded twice
    PRIMARY KEY (id),
    UNIQUE KEY uq_pictures_path (path),
    UNIQUE KEY uq_pictures_hash (file_hash),
    UNIQUE KEY uq_pictures_owner (owner_type, owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- When an item is deleted its picture row is deleted too (so the picture can be used again).
CREATE TRIGGER trg_artworks_picture_cleanup AFTER DELETE ON artworks
    FOR EACH ROW DELETE FROM pictures WHERE owner_type = 'artwork' AND owner_id = OLD.id;
CREATE TRIGGER trg_showcases_picture_cleanup AFTER DELETE ON showcases
    FOR EACH ROW DELETE FROM pictures WHERE owner_type = 'showcase' AND owner_id = OLD.id;
CREATE TRIGGER trg_events_picture_cleanup AFTER DELETE ON events
    FOR EACH ROW DELETE FROM pictures WHERE owner_type = 'event' AND owner_id = OLD.id;
CREATE TRIGGER trg_artists_picture_cleanup AFTER DELETE ON artists
    FOR EACH ROW DELETE FROM pictures WHERE owner_type IN ('artist_thumb','artist_profile') AND owner_id = OLD.id;

-- ------------------------------------------------------------
-- What each user saved. A row exists = the user did it.
-- ------------------------------------------------------------
-- Heart on an artwork  -> "Saved artworks" on the profile page
CREATE TABLE artwork_likes (
    user_id    INT UNSIGNED NOT NULL,
    artwork_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, artwork_id),
    CONSTRAINT fk_artwork_likes_user    FOREIGN KEY (user_id)    REFERENCES users (id)    ON DELETE CASCADE,
    CONSTRAINT fk_artwork_likes_artwork FOREIGN KEY (artwork_id) REFERENCES artworks (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Heart on a showcase -> also shown in "Saved artworks"
CREATE TABLE showcase_likes (
    user_id     INT UNSIGNED NOT NULL,
    showcase_id INT UNSIGNED NOT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, showcase_id),
    CONSTRAINT fk_showcase_likes_user     FOREIGN KEY (user_id)     REFERENCES users (id)     ON DELETE CASCADE,
    CONSTRAINT fk_showcase_likes_showcase FOREIGN KEY (showcase_id) REFERENCES showcases (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Follow button on an artist -> "Following" on the profile page
CREATE TABLE artist_follows (
    user_id    INT UNSIGNED NOT NULL,
    artist_id  INT UNSIGNED NOT NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, artist_id),
    CONSTRAINT fk_artist_follows_user   FOREIGN KEY (user_id)   REFERENCES users (id)   ON DELETE CASCADE,
    CONSTRAINT fk_artist_follows_artist FOREIGN KEY (artist_id) REFERENCES artists (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Schedule button on an event -> "Scheduled events" on the profile page
CREATE TABLE event_schedules (
    user_id    INT UNSIGNED NOT NULL,
    event_id   INT UNSIGNED NOT NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, event_id),
    CONSTRAINT fk_event_schedules_user  FOREIGN KEY (user_id)  REFERENCES users (id)  ON DELETE CASCADE,
    CONSTRAINT fk_event_schedules_event FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Comments under an artwork OR a showcase (exactly one of the two is filled in)
-- ------------------------------------------------------------
CREATE TABLE comments (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NOT NULL,
    artwork_id  INT UNSIGNED NULL,
    showcase_id INT UNSIGNED NULL,
    body        TEXT         NOT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_comments_artwork (artwork_id),
    KEY idx_comments_showcase (showcase_id),
    CONSTRAINT fk_comments_user     FOREIGN KEY (user_id)     REFERENCES users (id)     ON DELETE CASCADE,
    CONSTRAINT fk_comments_artwork  FOREIGN KEY (artwork_id)  REFERENCES artworks (id)  ON DELETE CASCADE,
    CONSTRAINT fk_comments_showcase FOREIGN KEY (showcase_id) REFERENCES showcases (id) ON DELETE CASCADE,
    CONSTRAINT chk_comments_one_target CHECK ((artwork_id IS NOT NULL AND showcase_id IS NULL) OR (artwork_id IS NULL AND showcase_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Reports: a user flags an artwork, showcase, comment or account for the admins.
--  * UNIQUE (reporter_id, target_type, target_id): one person can report the same thing only once.
--  * target_label is a snapshot (title / comment excerpt / display name), so the report is still
--    readable after the admin removes the content. target_user_id = the account responsible for it.
--  * The reporter / handler / target account are SET NULL when that account is deleted.
-- ------------------------------------------------------------
CREATE TABLE reports (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    reporter_id    INT UNSIGNED NULL,
    target_type    ENUM('artwork','showcase','comment','user') NOT NULL,
    target_id      INT UNSIGNED NOT NULL,
    target_user_id INT UNSIGNED NULL,
    target_label   VARCHAR(160) NOT NULL,
    reason         ENUM('spam','inappropriate','harassment','copyright','impersonation','other') NOT NULL,
    details        VARCHAR(500) NOT NULL DEFAULT '',
    status         ENUM('open','reviewing','resolved','dismissed') NOT NULL DEFAULT 'open',
    admin_note     VARCHAR(500) NOT NULL DEFAULT '',
    action_taken   VARCHAR(80)  NOT NULL DEFAULT '',
    handled_by     INT UNSIGNED NULL,
    handled_at     DATETIME     NULL,
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reports_once (reporter_id, target_type, target_id),
    KEY idx_reports_status (status, created_at),
    KEY idx_reports_target (target_type, target_id),
    KEY idx_reports_reporter (reporter_id, created_at),
    CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_id)    REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_reports_target   FOREIGN KEY (target_user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_reports_handler  FOREIGN KEY (handled_by)     REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Private chats (any user <-> any user, e.g. a visitor and an admin, or a buyer and an artist).
-- A conversation is ONE pair of users: user_one is always the smaller id, so a pair can't exist twice.
-- ------------------------------------------------------------
CREATE TABLE conversations (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_one   INT UNSIGNED NOT NULL,
    user_two   INT UNSIGNED NOT NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_conversation_pair (user_one, user_two),
    CONSTRAINT chk_conversation_order CHECK (user_one < user_two),
    CONSTRAINT fk_conversations_one FOREIGN KEY (user_one) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_conversations_two FOREIGN KEY (user_two) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE chat_messages (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    conversation_id INT UNSIGNED NOT NULL,
    sender_id       INT UNSIGNED NOT NULL,
    body            TEXT         NOT NULL,
    artwork_id      INT UNSIGNED NULL,                        -- "Related artwork" card (when started with Contact owner)
    event_id        INT UNSIGNED NULL,                        -- "Related event" card (when started with Contact publisher)
    read_at         DATETIME     NULL DEFAULT NULL,           -- NULL = the other person has not read it yet
    created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_chat_conversation (conversation_id, created_at),
    CONSTRAINT fk_chat_conversation FOREIGN KEY (conversation_id) REFERENCES conversations (id) ON DELETE CASCADE,
    CONSTRAINT fk_chat_sender       FOREIGN KEY (sender_id)       REFERENCES users (id)         ON DELETE CASCADE,
    CONSTRAINT fk_chat_artwork      FOREIGN KEY (artwork_id)      REFERENCES artworks (id)      ON DELETE SET NULL,
    CONSTRAINT fk_chat_event        FOREIGN KEY (event_id)        REFERENCES events (id)        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- "Ignore": hides a chat from ONE person's inbox until a new message arrives.
CREATE TABLE chat_hidden (
    conversation_id INT UNSIGNED NOT NULL,
    user_id         INT UNSIGNED NOT NULL,
    PRIMARY KEY (conversation_id, user_id),
    CONSTRAINT fk_chat_hidden_conversation FOREIGN KEY (conversation_id) REFERENCES conversations (id) ON DELETE CASCADE,
    CONSTRAINT fk_chat_hidden_user         FOREIGN KEY (user_id)         REFERENCES users (id)         ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Community and administration extensions (V14+)
CREATE TABLE notifications (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    actor_id INT UNSIGNED NULL,
    type VARCHAR(40) NOT NULL,
    message VARCHAR(255) NOT NULL,
    url VARCHAR(255) NOT NULL DEFAULT 'user-profile.php',
    read_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notifications_user (user_id, read_at, created_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notification_preferences (
    user_id INT UNSIGNED NOT NULL,
    likes_enabled TINYINT(1) NOT NULL DEFAULT 1,
    follows_enabled TINYINT(1) NOT NULL DEFAULT 1,
    comments_enabled TINYINT(1) NOT NULL DEFAULT 1,
    messages_enabled TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_notification_preferences_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE admin_activity_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id INT UNSIGNED NULL,
    action VARCHAR(80) NOT NULL,
    target_type VARCHAR(40) NOT NULL DEFAULT '',
    target_id INT UNSIGNED NULL,
    description VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_admin_activity_created (created_at),
    KEY idx_admin_activity_admin (admin_id, created_at),
    CONSTRAINT fk_admin_activity_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE submission_feedback (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    content_type ENUM('artwork','event') NOT NULL,
    content_id INT UNSIGNED NOT NULL,
    admin_id INT UNSIGNED NULL,
    decision ENUM('approved','changes_requested','unpublished') NOT NULL,
    note VARCHAR(1000) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_submission_feedback_content (content_type, content_id, created_at),
    CONSTRAINT fk_submission_feedback_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE collections (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    name VARCHAR(80) NOT NULL,
    description VARCHAR(500) NOT NULL DEFAULT '',
    visibility ENUM('private','public') NOT NULL DEFAULT 'public',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_collections_user (user_id, created_at),
    CONSTRAINT fk_collections_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE collection_artworks (
    collection_id INT UNSIGNED NOT NULL,
    artwork_id INT UNSIGNED NOT NULL,
    added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (collection_id, artwork_id),
    CONSTRAINT fk_collection_artworks_collection FOREIGN KEY (collection_id) REFERENCES collections(id) ON DELETE CASCADE,
    CONSTRAINT fk_collection_artworks_artwork FOREIGN KEY (artwork_id) REFERENCES artworks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- ============================================================
-- VELA Art Space - starting content. Import AFTER schema.sql.
--
-- DEMO ACCOUNTS (change or delete these before the site goes public!):
--   admin@vela.test   password: Admin1234   (admin)
--   alya@vela.test    password: User1234    (normal user, has a few saved items so the profile page isn't empty)
--   Every artist below also has an account, e.g. makoto@vela.test, se4r@vela.test, venglish_viera@vela.test ...
--   (artist accounts: password Artist1234;  nadia@vela.test: password User1234)
-- ============================================================

USE vela_artspace;
SET NAMES utf8mb4;

-- Users
INSERT INTO users (id, username, email, password_hash, display_name, title, bio, location, is_admin) VALUES
(1, 'admin', 'admin@vela.test', '$2y$10$YtUzBmHv8doSMI6c.nSjN.SNDQtXLDxk4iXT.6ACuS19S9vpKz7s.', 'VELA Admin', 'Administrator', NULL, 'Jakarta, Indonesia', 1),
(2, 'alyaputri', 'alya@vela.test', '$2y$10$D..BSQ7fsMUjTP.3mvZ72OlX9Hip0.M0vsp914oxY6cthJOC8iW0O', 'Alya Putri', 'Art enthusiast', 'Finding inspiration in everyday colours, quiet landscapes, and the artists who see things a little differently.', 'Jakarta, Indonesia', 0),
(3, 'ralphedwards', 'ralph@vela.test', '$2y$10$D..BSQ7fsMUjTP.3mvZ72OlX9Hip0.M0vsp914oxY6cthJOC8iW0O', 'Ralph Edwards', 'Art enthusiast', NULL, NULL, 0);

-- Artists (the first four are the 'Top Artists')
INSERT INTO artists (id, name, joined_on, is_featured) VALUES
(1, 'Makoto', '2019-02-22', 1),
(2, 'Se4r', '2019-10-31', 1),
(3, 'G1ORia', '2022-12-06', 1),
(4, 'D0ria', '2018-01-04', 1),
(5, 'Slnae', '2024-01-01', 0),
(6, 'venglish viera', '2024-01-01', 0),
(7, 'maldini zidane', '2024-01-01', 0),
(8, 'Gattuso', '2024-01-01', 0),
(9, 'chandra', '2024-01-01', 0),
(10, 'Artist name', '2024-01-01', 0),
(11, 'ewwiieess', '2024-01-01', 0),
(12, 'jeomin1101', '2024-01-01', 0),
(13, 'thuglifebees', '2024-01-01', 0),
(14, 'frede', '2024-01-01', 0),
(15, 'wen chai fa', '2024-01-01', 0),
(16, 'martin', '2024-01-01', 0),
(17, 'erviana', '2024-01-01', 0),
(18, 'awang', '2024-01-01', 0),
(19, 'Aisha Rahman', '2024-01-01', 0),
(20, 'Kenji Tanaka', '2024-01-01', 0),
(21, 'Chloe Dublos', '2024-01-01', 0),
(22, 'David Chen', '2024-01-01', 0),
(23, 'Isabelia Rossi', '2024-01-01', 0),
(24, 'deross', '2024-01-01', 0);

-- Artist profiles for the three demo accounts above, and one more member (Nadia)
INSERT INTO artists (id, name, joined_on, is_featured) VALUES
(25, 'VELA Admin', '2024-01-01', 0),
(26, 'Alya Putri', '2024-01-01', 0),
(27, 'Ralph Edwards', '2024-01-01', 0),
(28, 'Nadia Putri', '2024-01-01', 0);
UPDATE users SET artist_id = 25 WHERE id = 1;
UPDATE users SET artist_id = 26 WHERE id = 2;
UPDATE users SET artist_id = 27 WHERE id = 3;

-- Every artist who has posted already has their own account (ids 4-27 = artists 1-24; same joined date)
INSERT INTO users (id, username, email, password_hash, display_name, title, artist_id, created_at) VALUES
(4, 'makoto', 'makoto@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Makoto', 'Artist', 1, '2019-02-22 09:00:00'),
(5, 'se4r', 'se4r@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Se4r', 'Artist', 2, '2019-10-31 09:00:00'),
(6, 'g1oria', 'g1oria@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'G1ORia', 'Artist', 3, '2022-12-06 09:00:00'),
(7, 'd0ria', 'd0ria@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'D0ria', 'Artist', 4, '2018-01-04 09:00:00'),
(8, 'slnae', 'slnae@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Slnae', 'Artist', 5, '2024-01-01 09:00:00'),
(9, 'venglish_viera', 'venglish_viera@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'venglish viera', 'Artist', 6, '2024-01-01 09:00:00'),
(10, 'maldini_zidane', 'maldini_zidane@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'maldini zidane', 'Artist', 7, '2024-01-01 09:00:00'),
(11, 'gattuso', 'gattuso@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Gattuso', 'Artist', 8, '2024-01-01 09:00:00'),
(12, 'chandra', 'chandra@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'chandra', 'Artist', 9, '2024-01-01 09:00:00'),
(13, 'artist_name', 'artist_name@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Artist name', 'Artist', 10, '2024-01-01 09:00:00'),
(14, 'ewwiieess', 'ewwiieess@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'ewwiieess', 'Artist', 11, '2024-01-01 09:00:00'),
(15, 'jeomin1101', 'jeomin1101@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'jeomin1101', 'Artist', 12, '2024-01-01 09:00:00'),
(16, 'thuglifebees', 'thuglifebees@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'thuglifebees', 'Artist', 13, '2024-01-01 09:00:00'),
(17, 'frede', 'frede@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'frede', 'Artist', 14, '2024-01-01 09:00:00'),
(18, 'wen_chai_fa', 'wen_chai_fa@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'wen chai fa', 'Artist', 15, '2024-01-01 09:00:00'),
(19, 'martin', 'martin@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'martin', 'Artist', 16, '2024-01-01 09:00:00'),
(20, 'erviana', 'erviana@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'erviana', 'Artist', 17, '2024-01-01 09:00:00'),
(21, 'awang', 'awang@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'awang', 'Artist', 18, '2024-01-01 09:00:00'),
(22, 'aisha_rahman', 'aisha_rahman@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Aisha Rahman', 'Artist', 19, '2024-01-01 09:00:00'),
(23, 'kenji_tanaka', 'kenji_tanaka@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Kenji Tanaka', 'Artist', 20, '2024-01-01 09:00:00'),
(24, 'chloe_dublos', 'chloe_dublos@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Chloe Dublos', 'Artist', 21, '2024-01-01 09:00:00'),
(25, 'david_chen', 'david_chen@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'David Chen', 'Artist', 22, '2024-01-01 09:00:00'),
(26, 'isabelia_rossi', 'isabelia_rossi@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Isabelia Rossi', 'Artist', 23, '2024-01-01 09:00:00'),
(27, 'deross', 'deross@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'deross', 'Artist', 24, '2024-01-01 09:00:00');
INSERT INTO users (id, username, email, password_hash, display_name, title, artist_id) VALUES
(28, 'nadia_putri', 'nadia@vela.test', '$2y$10$D..BSQ7fsMUjTP.3mvZ72OlX9Hip0.M0vsp914oxY6cthJOC8iW0O', 'Nadia Putri', 'Art enthusiast', 28);

-- Artworks (placement 'home' = Home page Curated Selection, 'new' = New page)
INSERT INTO artworks (id, title, artist_id, placement, size, medium, year_text, location, price, description) VALUES
(1, 'floweR-mAN', 5, 'home', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(2, 'The phandom', 6, 'home', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(3, 'Vangush', 4, 'home', '1920 x 1080', 'Digital art', '1999 - 2009', 'Los Angeles', '$10,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(4, 'St mount', 7, 'home', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(5, 'Monolith', 8, 'home', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(6, 'Ephemeral', 9, 'home', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(7, 'Artwork Title', 10, 'home', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(8, 'Golden lake', 1, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(9, 'Messiah', 11, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(10, 'Cliffs', 12, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(11, 'Acacia', 13, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(12, 'Mount', 14, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(13, 'Green Hills', 15, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(14, 'Grey Hills', 16, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(15, 'Green Pasture', 17, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(16, 'Dusk Mountain', 18, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.');

-- Showcases (every showcase has an artist)
INSERT INTO showcases (id, title, artist_id, location, dates, description) VALUES
(1, 'The Red Hall', 19, 'Gallery location placeholder', 'Dates to be announced', 'A grand alpine panorama showcasing majestic, jagged mountain ridges catching the final blazing orange rays of a sunset. The deep, dark foreground of a dense evergreen forest wraps around the edges of a calm mountain lake, contrasting heavily with the fiery violet and gold clouds exploding across the sky.'),
(2, 'Perspective Shift', 20, 'Gallery location placeholder', 'Dates to be announced', 'Placeholder description for this showcase. Change this text in the database.'),
(3, 'The Golden Age', 21, 'Gallery location placeholder', 'Dates to be announced', 'Placeholder description for this showcase. Change this text in the database.'),
(4, 'Salon Style', 22, 'Gallery location placeholder', 'Dates to be announced', 'Placeholder description for this showcase. Change this text in the database.'),
(5, 'The Atrium', 23, 'Gallery location placeholder', 'Dates to be announced', 'Placeholder description for this showcase. Change this text in the database.'),
(6, 'The skyfall', 24, 'Gallery location placeholder', 'Dates to be announced', 'Placeholder description for this showcase. Change this text in the database.'),
(7, 'ghost Style', 22, 'Gallery location placeholder', 'Dates to be announced', 'Placeholder description for this showcase. Change this text in the database.'),
(8, 'The hallway', 23, 'Gallery location placeholder', 'Dates to be announced', 'Placeholder description for this showcase. Change this text in the database.'),
(9, 'Datrium', 23, 'Gallery location placeholder', 'Dates to be announced', 'Placeholder description for this showcase. Change this text in the database.');

-- Events
INSERT INTO events (id, location, title, description) VALUES
(1, 'New Zealand', 'Endless Pastures', 'A sweeping landscape seemingly endless rows of beautifully drawn and painted art.'),
(2, 'London', 'St. Mary River', 'A grand alpine panorama showcasing majestic, jagged mountain ridges mirrored in a calm river.'),
(3, 'City name', 'Event Title 3', 'Placeholder description for the third event. Change this text in the database.');

UPDATE events SET submitted_by = 1;      -- the gallery's own events are published by VELA Admin
INSERT INTO events (id, location, title, date_text, time_text, venue, description, status, submitted_by) VALUES
(4, 'Jakarta', 'Evening Sketch Walk', '12 December 2026', '16:00 - 18:00', 'Taman Menteng', 'A demo event waiting for the admin to review it: an easy group sketching walk for beginners.', 'in_review', 2);

-- Pictures: each file can be listed only once, on the whole site (pictures.path is UNIQUE)
INSERT INTO pictures (path, owner_type, owner_id) VALUES
('images/artists/artist-1.png', 'artist_thumb', 1),
('images/artists/artist-2.png', 'artist_thumb', 2),
('images/artists/artist-3.png', 'artist_thumb', 3),
('images/artists/artist-4.png', 'artist_thumb', 4),
('images/profiles/profile-1.png', 'artist_profile', 1),
('images/profiles/profile-2.png', 'artist_profile', 2),
('images/profiles/profile-3.png', 'artist_profile', 3),
('images/profiles/profile-4.png', 'artist_profile', 4),
('images/home/home-1.png', 'artwork', 1),
('images/home/home-2.png', 'artwork', 2),
('images/home/home-3.png', 'artwork', 3),
('images/home/home-4.png', 'artwork', 4),
('images/home/home-5.png', 'artwork', 5),
('images/home/home-6.png', 'artwork', 6),
('images/home/home-7.png', 'artwork', 7),
('images/new/new-1.png', 'artwork', 8),
('images/new/new-2.png', 'artwork', 9),
('images/new/new-3.png', 'artwork', 10),
('images/new/new-4.png', 'artwork', 11),
('images/new/new-5.png', 'artwork', 12),
('images/new/new-6.png', 'artwork', 13),
('images/new/new-7.png', 'artwork', 14),
('images/new/new-8.png', 'artwork', 15),
('images/new/new-9.png', 'artwork', 16),
('images/showcase/showcase-1.png', 'showcase', 1),
('images/showcase/showcase-2.png', 'showcase', 2),
('images/showcase/showcase-3.png', 'showcase', 3),
('images/showcase/showcase-4.png', 'showcase', 4),
('images/showcase/showcase-5.png', 'showcase', 5),
('images/showcase/showcase-6.png', 'showcase', 6),
('images/showcase/showcase-7.png', 'showcase', 7),
('images/showcase/showcase-8.png', 'showcase', 8),
('images/showcase/showcase-9.png', 'showcase', 9),
('images/events/event-1.png', 'event', 1),
('images/events/event-2.png', 'event', 2),
('images/events/event-3.png', 'event', 3);

-- Demo: what Alya already saved / follows / scheduled (matches the profile page design)
INSERT INTO artwork_likes (user_id, artwork_id) VALUES (2, 8), (2, 9), (2, 10);
INSERT INTO artist_follows (user_id, artist_id) VALUES (2, 1), (2, 2), (2, 3), (2, 4);
INSERT INTO event_schedules (user_id, event_id) VALUES (2, 1), (2, 2);

-- Demo comments on the first showcase
INSERT INTO comments (user_id, showcase_id, body, created_at) VALUES
(3, 1, 'In mauris porttitor tincidunt mauris massa sit lorem sed scelerisque. Fringilla pharetra vel massa enim sollicitudin cras. At pulvinar eget sociis adipiscing eget donec ultricies nibh tristique.', '2021-08-19 10:00:00'),
(3, 1, 'In mauris porttitor tincidunt mauris massa sit lorem sed scelerisque. Fringilla pharetra vel massa enim sollicitudin cras. At pulvinar eget sociis adipiscing eget donec ultricies nibh tristique.', '2021-08-19 11:00:00');

-- Demo submissions for the admin "Review Submissions" page (no picture yet - they show a grey box)
INSERT INTO artworks (id, title, artist_id, placement, size, medium, year_text, location, price, description, status) VALUES
(17, 'Sunrise Study', 6, 'new', '1920 x 1080', 'Digital art', '2026', 'Jakarta', '$500 USD', 'A demo submission waiting for the admin to review it.', 'in_review'),
(18, 'Quiet Pines', 7, 'new', '1920 x 1080', 'Digital art', '2026', 'Jakarta', '$500 USD', 'A demo draft: changes were requested by the admin.', 'draft');

UPDATE artworks SET submitted_by = 9  WHERE id = 17;   -- venglish viera
UPDATE artworks SET submitted_by = 10 WHERE id = 18;   -- maldini zidane

-- Demo private chats (admin <-> members, and Alya <-> Makoto about Golden lake)
INSERT INTO conversations (id, user_one, user_two) VALUES (1, 1, 28), (2, 1, 4), (3, 1, 9), (4, 1, 7), (5, 2, 4);
INSERT INTO chat_messages (conversation_id, sender_id, body, artwork_id, read_at, created_at) VALUES
(1, 28, 'Hi VELA, I came across Golden lake on your website. Is the artwork still on show? I would love to know more about it and how to arrange a gallery visit.', 8, NULL, NOW() - INTERVAL 2 HOUR),
(2, 4,  'Thank you for reviewing my profile.', NULL, NOW(), NOW() - INTERVAL 3 HOUR),
(3, 9,  'I have uploaded the artwork details.', 17, NOW(), NOW() - INTERVAL 1 DAY),
(4, 7,  'The updated image is now attached.', 3, NOW(), NOW() - INTERVAL 2 DAY),
(4, 1,  'Thank you, D0ria. We have updated the artwork page.', NULL, NOW(), NOW() - INTERVAL 47 HOUR),
(5, 2,  'Hi Makoto, is Golden lake still available?', 8, NOW(), NOW() - INTERVAL 5 HOUR),
(5, 4,  'Hi Alya! Yes it is. Send me your offer and we can talk about the details.', NULL, NULL, NOW() - INTERVAL 4 HOUR);

-- Demo reports for the admin "Reports" page (a spam comment, a fake-account claim being checked, a dismissed copyright claim)
INSERT INTO reports (reporter_id, target_type, target_id, target_user_id, target_label, reason, details, status, admin_note, action_taken, handled_by, handled_at, created_at)
SELECT 2, 'comment', c.id, c.user_id, CONCAT(u.display_name, ': ', LEFT(c.body, 100)), 'spam', 'Looks like copy-pasted filler text.', 'open', '', '', NULL, NULL, NOW() - INTERVAL 2 HOUR
  FROM comments c JOIN users u ON u.id = c.user_id WHERE c.id = 1;
INSERT INTO reports (reporter_id, target_type, target_id, target_user_id, target_label, reason, details, status, admin_note, action_taken, handled_by, handled_at, created_at)
SELECT 28, 'user', u.id, u.id, u.display_name, 'impersonation', 'This account uses the same name as another artist I follow.', 'reviewing', 'Checking with the user.', '', 1, NOW() - INTERVAL 1 HOUR, NOW() - INTERVAL 5 HOUR
  FROM users u WHERE u.id = 9;
INSERT INTO reports (reporter_id, target_type, target_id, target_user_id, target_label, reason, details, status, admin_note, action_taken, handled_by, handled_at, created_at)
SELECT 4, 'artwork', w.id, u.id, w.title, 'copyright', '', 'dismissed', 'Original work, confirmed with the artist.', 'Dismissed, no action needed', 1, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 2 DAY
  FROM artworks w JOIN users u ON u.artist_id = w.artist_id WHERE w.id = 3;
