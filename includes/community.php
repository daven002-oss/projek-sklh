<?php
/* Notifications and administration audit helpers. */
function notification_create(int $recipientId, ?int $actorId, string $type, string $message, string $url): void
{
    if ($recipientId < 1 || ($actorId !== null && $recipientId === $actorId)) return;
    $prefColumn = [
        'like' => 'likes_enabled', 'follow' => 'follows_enabled',
        'comment' => 'comments_enabled', 'message' => 'messages_enabled'
    ][$type] ?? null;
    if ($prefColumn !== null) {
        $check = db()->prepare("SELECT $prefColumn FROM notification_preferences WHERE user_id = ?");
        $check->execute([$recipientId]);
        $enabled = $check->fetchColumn();
        if ($enabled !== false && (int) $enabled === 0) return;
    }
    db()->prepare('INSERT INTO notifications (user_id, actor_id, type, message, url) VALUES (?, ?, ?, ?, ?)')
        ->execute([$recipientId, $actorId, $type, mb_strimwidth($message, 0, 250, '…'), $url]);
}

function notification_unread_count(int $userId): int
{
    $s = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL');
    $s->execute([$userId]);
    return (int) $s->fetchColumn();
}

function admin_log(string $action, string $targetType, ?int $targetId, string $description): void
{
    if (!is_logged_in() || !is_admin()) return;
    db()->prepare('INSERT INTO admin_activity_logs (admin_id, action, target_type, target_id, description, ip_address) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([current_user()['id'], $action, $targetType, $targetId, mb_strimwidth($description, 0, 250, '…'), $_SERVER['REMOTE_ADDR'] ?? null]);
}
