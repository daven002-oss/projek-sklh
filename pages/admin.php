<?php
/*
 * Admin Space - Overview. Opened from the "Admin Overview" button on an admin's profile.
 * Admins only (admin_top.php sends everyone else away).
 */
$pageTitle   = 'Admin overview';
$adminActive = 'overview';
require __DIR__ . '/../includes/admin_top.php';

$pdo = db();
$count = function (string $sql) use ($pdo): int { return (int) $pdo->query($sql)->fetchColumn(); };

$totalArtworks = $count('SELECT COUNT(*) FROM artworks');
$published     = $count("SELECT COUNT(*) FROM artworks WHERE status = 'published'");
$drafts        = $count("SELECT COUNT(*) FROM artworks WHERE status = 'draft'");
$awaiting      = $count("SELECT COUNT(*) FROM artworks WHERE status = 'in_review'") + $count("SELECT COUNT(*) FROM events WHERE status = 'in_review'");
$totalUsers    = $count('SELECT COUNT(*) FROM users');
$newUsers      = $count("SELECT COUNT(*) FROM users WHERE created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')");
$totalEvents   = $count('SELECT COUNT(*) FROM events');
$scheduled     = $count('SELECT COUNT(*) FROM event_schedules');

$recent       = $pdo->query(ADMIN_ARTWORK_SQL . ' ORDER BY w.created_at DESC, w.id DESC LIMIT 5')->fetchAll();
$recentEvents = $pdo->query(ADMIN_EVENT_SQL . ' ORDER BY e.created_at DESC, e.id DESC LIMIT 5')->fetchAll();

// Gallery activity: the newest artwork, sign up and message
$activity = [];
if ($row = $pdo->query('SELECT w.title, w.created_at, a.name FROM artworks w JOIN artists a ON a.id = w.artist_id ORDER BY w.created_at DESC, w.id DESC LIMIT 1')->fetch()) {
    $activity[] = ['Artwork added', '&ldquo;' . e($row['title']) . '&rdquo; by ' . e($row['name']), $row['created_at']];
}
if ($row = $pdo->query('SELECT username, created_at FROM users ORDER BY created_at DESC, id DESC LIMIT 1')->fetch()) {
    $activity[] = ['New member', e($row['username']) . ' joined Artspace.', $row['created_at']];
}
$lastMsg = $pdo->prepare(
    'SELECT u.display_name, m.body, m.created_at
       FROM chat_messages m JOIN conversations c ON c.id = m.conversation_id JOIN users u ON u.id = m.sender_id
      WHERE (c.user_one = :a OR c.user_two = :a) AND m.sender_id <> :a
      ORDER BY m.created_at DESC, m.id DESC LIMIT 1'
);
$lastMsg->execute(['a' => $adminUser['id']]);
if ($row = $lastMsg->fetch()) {
    $activity[] = ['New message', e($row['display_name']) . ': ' . e(mb_strimwidth($row['body'], 0, 40, '...')), $row['created_at']];
}
?>

<h1 class="admin-title">Admin overview</h1>

<section class="stat-row stat-4">
    <div class="stat"><span>Total artworks</span><strong><?= $totalArtworks ?></strong><small><?= $published ?> published &middot; <?= $drafts ?> <?= $drafts === 1 ? 'draft' : 'drafts' ?></small></div>
    <div class="stat"><span>Total users</span><strong><?= $totalUsers ?></strong><small><?= $newUsers ?> new this month</small></div>
    <div class="stat"><span>Artspace Events</span><strong><?= $totalEvents ?></strong><small><?= $scheduled ?> scheduled by members</small></div>
    <div class="stat"><span>Awaiting review</span><strong><?= $awaiting ?></strong><small>Ready for your approval</small></div>
</section>

<section class="admin-card">
    <div class="admin-card-head">
        <div>
            <h2>Recent artworks</h2>
            <p>Manage the latest additions to your gallery.</p>
        </div>
        <a class="btn-outline-sm" href="admin-artworks.php">All artworks &rarr;</a>
    </div>
    <?php admin_artwork_table($recent, 'admin.php'); ?>
    <p class="table-foot">Showing <?= count($recent) ?> of <?= $totalArtworks ?> artworks</p>
</section>

<section class="admin-card">
    <div class="admin-card-head">
        <div>
            <h2>Recent events</h2>
            <p>The newest Artspace events, including ones waiting for review.</p>
        </div>
        <a class="btn-outline-sm" href="admin-events.php">All events &rarr;</a>
    </div>
    <?php admin_event_table($recentEvents, 'admin.php'); ?>
    <p class="table-foot">Showing <?= count($recentEvents) ?> of <?= $totalEvents ?> events</p>
</section>

<div class="admin-two">
    <section class="admin-card">
        <h2>Gallery activity</h2>
        <p class="muted-sm">Latest updates from your workspace.</p>
        <ul class="activity">
            <?php foreach ($activity as [$what, $text, $when]): ?>
                <li><strong><?= e($what) ?></strong><span><?= $text ?></span><time><?= e(time_ago($when)) ?></time></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section class="admin-card admin-dark">
        <h2>Gallery View</h2>
        <p><?= $awaiting ?> submission<?= $awaiting === 1 ? ' is' : 's are' ?> waiting for review.<br>Check the details before publishing.</p>
        <a class="btn-white" href="admin-review.php">Review submissions &rarr;</a>
    </section>
</div>

<?php require __DIR__ . '/../includes/admin_bottom.php'; ?>
