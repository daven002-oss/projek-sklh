<?php
/*
 * Admin Space - Review submissions: look at artworks or events one by one and approve or send back.
 *   ?kind=artworks|events   &tab=awaiting|published|drafts   &i=0,1,2...  (which one of the tab)
 */
$pageTitle   = 'Review submissions';
$adminActive = 'review';
require __DIR__ . '/../includes/admin_top.php';

$pdo = db();
$kind  = ($_GET['kind'] ?? '') === 'events' ? 'events' : 'artworks';
$table = $kind;                                         // 'artworks' or 'events' (never user input)
$noun  = $kind === 'events' ? 'event' : 'artwork';
$tabs = [
    'awaiting'  => ['Awaiting review', 'in_review'],
    'published' => ['Published',       'published'],
    'drafts'    => ['Drafts',          'draft'],
];
$tab = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'awaiting';

$counts = [];
foreach ($tabs as $key => [, $status]) {
    $c = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE status = ?");
    $c->execute([$status]);
    $counts[$key] = (int) $c->fetchColumn();
}
$waiting = [
    'artworks' => (int) $pdo->query("SELECT COUNT(*) FROM artworks WHERE status = 'in_review'")->fetchColumn(),
    'events'   => (int) $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'in_review'")->fetchColumn(),
];

$total = $counts[$tab];
$i     = $total ? min(max(0, (int) ($_GET['i'] ?? 0)), $total - 1) : 0;
$item  = null;
if ($total) {
    if ($kind === 'events') {
        $sql = "SELECT e.*, e.title AS name, pic.path AS image, u.username AS submitter
                  FROM events e
                  LEFT JOIN users u ON u.id = e.submitted_by
                  LEFT JOIN pictures pic ON pic.owner_type = 'event' AND pic.owner_id = e.id
                 WHERE e.status = ?
                 ORDER BY e.created_at DESC, e.id DESC
                 LIMIT 1 OFFSET " . $i;
    } else {
        $sql = "SELECT w.*, a.name AS artist_name, pic.path AS image, u.username AS submitter
                  FROM artworks w
                  JOIN artists a ON a.id = w.artist_id
                  LEFT JOIN users u ON u.id = w.submitted_by
                  LEFT JOIN pictures pic ON pic.owner_type = 'artwork' AND pic.owner_id = w.id
                 WHERE w.status = ?
                 ORDER BY w.created_at DESC, w.id DESC
                 LIMIT 1 OFFSET " . $i;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$tabs[$tab][1]]);
    $item = $stmt->fetch();
}
$here = 'admin-review.php?' . http_build_query(['kind' => $kind, 'tab' => $tab, 'i' => $i]);
$url  = function (string $t, int $n, ?string $k = null) use ($kind) { return e('admin-review.php?' . http_build_query(['kind' => $k ?? $kind, 'tab' => $t, 'i' => $n])); };
?>

<div class="admin-title-row">
    <div>
        <h1 class="admin-title">Review submissions</h1>
        <p class="muted-sm">Review details before publishing to the website.</p>
    </div>
    <a class="btn-outline-sm" href="admin.php">&larr; Back to overview</a>
</div>

<div class="review-tabs kind-tabs">
    <a class="<?= $kind === 'artworks' ? 'on' : '' ?>" href="<?= $url('awaiting', 0, 'artworks') ?>">Artworks (<?= $waiting['artworks'] ?> waiting)</a>
    <a class="<?= $kind === 'events' ? 'on' : '' ?>" href="<?= $url('awaiting', 0, 'events') ?>">Events (<?= $waiting['events'] ?> waiting)</a>
</div>

<section class="stat-row stat-3">
    <div class="stat"><span>Awaiting review</span><strong><?= $counts['awaiting'] ?></strong><small>Ready for your approval</small></div>
    <div class="stat"><span>Published <?= $noun ?>s</span><strong><?= $counts['published'] ?></strong><small>Visible on the website</small></div>
    <div class="stat"><span>Draft <?= $noun ?>s</span><strong><?= $counts['drafts'] ?></strong><small>Changes requested</small></div>
</section>

<div class="review-tabs">
    <?php foreach ($tabs as $key => [$label]): ?>
        <a class="<?= $tab === $key ? 'on' : '' ?>" href="<?= $url($key, 0) ?>"><?= e($label) ?> (<?= $counts[$key] ?>)</a>
    <?php endforeach; ?>
    <span class="review-count"><?= $total ? 'Submission ' . ($i + 1) . ' of ' . $total : 'Nothing here' ?></span>
</div>

<section class="admin-card review-card">
<?php if ($item): ?>
    <div class="admin-card-head">
        <div><h2><?= $kind === 'events' ? 'Event' : 'Artwork' ?> submission</h2><p>Submitted on <?= e(date('d M Y', strtotime($item['created_at']))) ?><?= $item['submitter'] ? ' by @' . e($item['submitter']) : '' ?></p></div>
        <div class="prev-next">
            <?php if ($i > 0): ?><a class="btn-outline-sm" href="<?= $url($tab, $i - 1) ?>">Previous</a><?php else: ?><span class="btn-outline-sm disabled">Previous</span><?php endif; ?>
            <?php if ($i < $total - 1): ?><a class="btn-outline-sm" href="<?= $url($tab, $i + 1) ?>">Next &rarr;</a><?php else: ?><span class="btn-outline-sm disabled">Next &rarr;</span><?php endif; ?>
        </div>
    </div>
    <div class="review-body">
        <div class="review-photo"><?= render_image((string) $item['image'], $item['title']) ?></div>
        <div class="review-info">
            <span class="pill pill-<?= e($item['status']) ?>"><?= e(status_label($item['status'])) ?></span>
            <h2><?= e($item['title']) ?></h2>
            <?php if ($kind === 'events'): ?>
                <p class="by-line"><?= e($item['location']) ?></p>
                <dl class="review-facts">
                    <div><dt>DATE</dt><dd><?= e($item['date_text']) ?></dd></div>
                    <div><dt>TIME</dt><dd><?= e($item['time_text']) ?></dd></div>
                    <div><dt>VENUE</dt><dd><?= e($item['venue']) ?></dd></div>
                    <div><dt>SUBMITTED</dt><dd><?= e(date('d M Y', strtotime($item['created_at']))) ?></dd></div>
                </dl>
            <?php else: ?>
                <p class="by-line">by <?= e($item['artist_name']) ?></p>
                <dl class="review-facts">
                    <div><dt>ARTIST</dt><dd><?= e($item['artist_name']) ?></dd></div>
                    <div><dt>SUBMITTED</dt><dd><?= e(date('d M Y', strtotime($item['created_at']))) ?></dd></div>
                    <div><dt>MEDIUM</dt><dd><?= e($item['medium'] !== '' ? $item['medium'] : '-') ?></dd></div>
                    <div><dt>SIZE</dt><dd><?= e($item['size'] !== '' ? $item['size'] : '-') ?></dd></div>
                </dl>
            <?php endif; ?>
            <?php if ((string) $item['description'] !== ''): ?><p class="review-desc"><?= e($item['description']) ?></p><?php endif; ?>
            <p class="checklist-title">REVIEW CHECKLIST</p>
            <ul class="checklist">
                <?php if ($kind === 'events'): ?>
                    <li>Picture is clear and fits the event</li>
                    <li>Title, date, time and venue are correct</li>
                <?php else: ?>
                    <li>Artwork image is clear and complete</li>
                    <li>Artist name and title are correct</li>
                <?php endif; ?>
                <li>Content meets the gallery guidelines</li>
            </ul>
            <div class="decision">
                <strong>Your decision</strong>
                <p><?= $item['status'] === 'published' ? 'This ' . $noun . ' is live on the website.' : 'Approval will publish this ' . $noun . ' on the website.' ?></p>
                <div class="decision-buttons">
                    <?php if ($item['status'] !== 'draft'): ?>
                        <form method="post" action="admin-action.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="review"><input type="hidden" name="kind" value="<?= e($kind) ?>"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                            <input type="hidden" name="decision" value="<?= $item['status'] === 'published' ? 'unpublish' : 'changes' ?>"><input type="hidden" name="return" value="<?= e($here) ?>">
                            <button class="btn-outline-lg" type="submit"><?= $item['status'] === 'published' ? 'Unpublish' : 'Request changes' ?></button>
                        </form>
                    <?php endif; ?>
                    <?php if ($item['status'] !== 'published'): ?>
                        <form method="post" action="admin-action.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="review"><input type="hidden" name="kind" value="<?= e($kind) ?>"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                            <input type="hidden" name="decision" value="approve"><input type="hidden" name="return" value="<?= e($here) ?>">
                            <button class="btn-black-lg" type="submit">Approve &amp; publish</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <p class="empty-state">No <?= $noun ?>s in this tab.</p>
<?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/admin_bottom.php'; ?>
