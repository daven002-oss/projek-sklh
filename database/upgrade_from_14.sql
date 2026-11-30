-- VELA Artspace V14 -> community/admin foundation upgrade
-- Run once in phpMyAdmin after selecting the vela_artspace database.
CREATE TABLE IF NOT EXISTS notifications (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NOT NULL,
    actor_id INT UNSIGNED NULL, type VARCHAR(40) NOT NULL, message VARCHAR(255) NOT NULL,
    url VARCHAR(255) NOT NULL DEFAULT 'user-profile.php', read_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id),
    KEY idx_notifications_user (user_id, read_at, created_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS notification_preferences (
    user_id INT UNSIGNED NOT NULL, likes_enabled TINYINT(1) NOT NULL DEFAULT 1,
    follows_enabled TINYINT(1) NOT NULL DEFAULT 1, comments_enabled TINYINT(1) NOT NULL DEFAULT 1,
    messages_enabled TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (user_id),
    CONSTRAINT fk_notification_preferences_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS admin_activity_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, admin_id INT UNSIGNED NULL,
    action VARCHAR(80) NOT NULL, target_type VARCHAR(40) NOT NULL DEFAULT '',
    target_id INT UNSIGNED NULL, description VARCHAR(255) NOT NULL, ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id),
    KEY idx_admin_activity_created (created_at), KEY idx_admin_activity_admin (admin_id, created_at),
    CONSTRAINT fk_admin_activity_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS submission_feedback (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, content_type ENUM('artwork','event') NOT NULL,
    content_id INT UNSIGNED NOT NULL, admin_id INT UNSIGNED NULL,
    decision ENUM('approved','changes_requested','unpublished') NOT NULL,
    note VARCHAR(1000) NOT NULL DEFAULT '', created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id), KEY idx_submission_feedback_content (content_type, content_id, created_at),
    CONSTRAINT fk_submission_feedback_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS collections (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NOT NULL,
    name VARCHAR(80) NOT NULL, description VARCHAR(500) NOT NULL DEFAULT '',
    visibility ENUM('private','public') NOT NULL DEFAULT 'public',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id),
    KEY idx_collections_user (user_id, created_at),
    CONSTRAINT fk_collections_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS collection_artworks (
    collection_id INT UNSIGNED NOT NULL, artwork_id INT UNSIGNED NOT NULL,
    added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (collection_id, artwork_id),
    CONSTRAINT fk_collection_artworks_collection FOREIGN KEY (collection_id) REFERENCES collections(id) ON DELETE CASCADE,
    CONSTRAINT fk_collection_artworks_artwork FOREIGN KEY (artwork_id) REFERENCES artworks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
