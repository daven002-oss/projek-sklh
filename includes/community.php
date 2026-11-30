<?php
/* Administration audit helpers. */
function admin_log(string $action, string $targetType, ?int $targetId, string $description): void
{
    if (!is_logged_in() || !is_admin()) return;
    db()->prepare('INSERT INTO admin_activity_logs (admin_id, action, target_type, target_id, description, ip_address) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([current_user()['id'], $action, $targetType, $targetId, mb_strimwidth($description, 0, 250, '…'), $_SERVER['REMOTE_ADDR'] ?? null]);
}
