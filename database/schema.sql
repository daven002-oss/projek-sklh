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
