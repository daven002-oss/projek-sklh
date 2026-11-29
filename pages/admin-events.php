<?php
/* Admin Space - every event (opened from "All events" on the Overview). */
$pageTitle   = 'All events';
$adminActive = 'overview';
require __DIR__ . '/../includes/admin_top.php';

$pdo   = db();
$q     = trim((string) ($_GET['q'] ?? ''));
$page  = max(1, (int) ($_GET['page'] ?? 1));
$per   = 10;
$where = '';
$args  = [];
if ($q !== '') {
    $where = ' WHERE e.title LIKE ? OR e.location LIKE ?';
    $args  = [like_term($q), like_term($q)];
}
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM events e' . $where);
$countStmt->execute($args);
$total = (int) $countStmt->fetchColumn();
$pages = max(1, (int) ceil($total / $per));
$page  = min($page, $pages);

$stmt = $pdo->prepare(ADMIN_EVENT_SQL . $where . ' ORDER BY e.created_at DESC, e.id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per));
$stmt->execute($args);
$rows   = $stmt->fetchAll();
$return = 'admin-events.php?' . http_build_query(['q' => $q, 'page' => $page]);
?>

<h1 class="admin-title">All events</h1>

<section class="admin-card">
    <div class="admin-card-head">
        <div><h2>Event library</h2><p>View and delete Artspace events.</p></div>
        <a class="btn-outline-sm" href="admin-review.php?kind=events">Review submissions &rarr;</a>
    </div>
    <form class="admin-search" method="get" action="admin-events.php">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by event title or location" aria-label="Search events">
        <button class="btn-outline-sm" type="submit">Search</button>
    </form>
    <?php admin_event_table($rows, $return); ?>
    <?php require __DIR__ . '/../includes/admin_pager.php'; ?>
</section>

<?php require __DIR__ . '/../includes/admin_bottom.php'; ?>
