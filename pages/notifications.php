<?php
require_once __DIR__ . '/../includes/init.php';
if (!is_logged_in()) redirect('login.php');
$user = current_user();
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid($_POST['csrf'] ?? null)) {
    if (($_POST['action'] ?? '') === 'read_all') {
        $pdo->prepare('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL')->execute([$user['id']]);
    } elseif (($_POST['action'] ?? '') === 'preferences') {
        $pdo->prepare('INSERT INTO notification_preferences (user_id, likes_enabled, follows_enabled, comments_enabled, messages_enabled)
            VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE likes_enabled=VALUES(likes_enabled), follows_enabled=VALUES(follows_enabled), comments_enabled=VALUES(comments_enabled), messages_enabled=VALUES(messages_enabled)')
            ->execute([$user['id'], isset($_POST['likes']) ? 1 : 0, isset($_POST['follows']) ? 1 : 0, isset($_POST['comments']) ? 1 : 0, isset($_POST['messages']) ? 1 : 0]);
    }
    redirect('notifications.php');
}
$pdo->prepare('UPDATE notifications SET read_at = NOW() WHERE user_id = ?')->execute([$user['id']]);
$stmt = $pdo->prepare('SELECT n.*, u.display_name AS actor_name FROM notifications n LEFT JOIN users u ON u.id=n.actor_id WHERE n.user_id=? ORDER BY n.created_at DESC LIMIT 100');
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();
$p = $pdo->prepare('SELECT * FROM notification_preferences WHERE user_id=?');
$p->execute([$user['id']]);
$prefs = $p->fetch() ?: ['likes_enabled'=>1,'follows_enabled'=>1,'comments_enabled'=>1,'messages_enabled'=>1];
$pageTitle='Notifications'; $activePage='';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-title"><h1>Notifications</h1><p>Your recent activity and account updates.</p></div>
<section class="admin-card">
    <h2>Notification preferences</h2>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="preferences">
        <?php foreach (['likes'=>'Likes','follows'=>'New followers','comments'=>'Comments','messages'=>'Messages'] as $key=>$label): ?>
            <label class="check-row"><input type="checkbox" name="<?= e($key) ?>" <?= !empty($prefs[$key.'_enabled'])?'checked':'' ?>> <?= e($label) ?></label>
        <?php endforeach; ?>
        <button class="btn" type="submit">Save preferences</button>
    </form>
</section>
<section class="admin-card">
    <h2>Recent notifications</h2>
    <?php if (!$items): ?><p class="empty-state">You have no notifications yet.</p><?php else: ?>
        <ul class="activity"><?php foreach ($items as $item): ?>
            <li><strong><?= e($item['actor_name'] ?: 'Vela Artspace') ?></strong><span><?= e($item['message']) ?></span><time><?= e(time_ago($item['created_at'])) ?></time><a href="<?= e($item['url']) ?>">Open</a></li>
        <?php endforeach; ?></ul>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
