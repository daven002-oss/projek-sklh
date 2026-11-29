<?php
/*
 * Admin Space - Reports: everything users reported (artworks, showcases, comments, accounts).
 * Filter by status / type. For each report an admin can change the status, write a note, and take action:
 * remove the content, unpublish an artwork, warn the person by private message, or delete the account.
 * Every button posts to admin-action.php, which checks who is allowed.
 */
$pageTitle   = 'Reports';
$adminActive = 'reports';
require __DIR__ . '/../includes/admin_top.php';

$pdo = db();

// ---- counts per status
$counts = ['open' => 0, 'reviewing' => 0, 'resolved' => 0, 'dismissed' => 0];
foreach ($pdo->query('SELECT status, COUNT(*) FROM reports GROUP BY status')->fetchAll(PDO::FETCH_NUM) as [$st, $n]) {
    $counts[$st] = (int) $n;
}
$counts['waiting'] = $counts['open'] + $counts['reviewing'];
$counts['all']     = array_sum(array_slice($counts, 0, 4));

// ---- filters
$tabs   = ['waiting' => 'Needs review', 'open' => 'Open', 'reviewing' => 'Reviewing', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed', 'all' => 'All'];
$status = (string) ($_GET['status'] ?? 'waiting');
$status = isset($tabs[$status]) ? $status : 'waiting';
$type   = (string) ($_GET['type'] ?? '');
$type   = isset(report_types()[$type]) ? $type : '';
$q      = trim((string) ($_GET['q'] ?? ''));
$page   = max(1, (int) ($_GET['page'] ?? 1));
$per    = 8;

$where = [];
$args  = [];
if ($status === 'waiting') {
    $where[] = "r.status IN ('open','reviewing')";
} elseif ($status !== 'all') {
    $where[] = 'r.status = ?';
    $args[]  = $status;
}
if ($type !== '') {
    $where[] = 'r.target_type = ?';
    $args[]  = $type;
}
if ($q !== '') {
    $where[] = '(r.target_label LIKE ? OR r.details LIKE ? OR ru.username LIKE ? OR tu.username LIKE ?)';
    $like = like_term($q);
    array_push($args, $like, $like, $like, $like);
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$join = ' FROM reports r
            LEFT JOIN users ru ON ru.id = r.reporter_id
            LEFT JOIN users tu ON tu.id = r.target_user_id
            LEFT JOIN users hu ON hu.id = r.handled_by';

$cnt = $pdo->prepare('SELECT COUNT(*)' . $join . $whereSql);
$cnt->execute($args);
$total = (int) $cnt->fetchColumn();
$pages = max(1, (int) ceil($total / $per));
$page  = min($page, $pages);

$stmt = $pdo->prepare(
    'SELECT r.*, ru.username AS reporter_name, tu.username AS target_username, tu.display_name AS target_display,
            tu.email AS target_email, tu.is_admin AS target_is_admin, hu.username AS handler_name,
            (SELECT COUNT(*) FROM reports o WHERE o.target_type = r.target_type AND o.target_id = r.target_id AND o.id <> r.id) AS others'
    . $join . $whereSql . ' ORDER BY (r.status IN (\'open\',\'reviewing\')) DESC, r.created_at DESC, r.id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per)
);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$filter = ['status' => $status, 'type' => $type];
$return = 'admin-reports.php?' . http_build_query(['status' => $status, 'type' => $type, 'q' => $q, 'page' => $page]);
$tabUrl = function (string $key) use ($type, $q): string {
    return e('admin-reports.php?' . http_build_query(['status' => $key, 'type' => $type, 'q' => $q]));
};
$pagerExtra = $filter;
$pagerBase  = 'admin-reports.php';
?>

<h1 class="admin-title">Reports</h1>

<section class="stat-row stat-4">
    <div class="stat"><span>Open</span><strong><?= $counts['open'] ?></strong><small>Not looked at yet</small></div>
    <div class="stat"><span>Reviewing</span><strong><?= $counts['reviewing'] ?></strong><small>An admin is on it</small></div>
    <div class="stat"><span>Resolved</span><strong><?= $counts['resolved'] ?></strong><small>Action was taken</small></div>
    <div class="stat"><span>Dismissed</span><strong><?= $counts['dismissed'] ?></strong><small>No action needed</small></div>
</section>

<section class="admin-card">
    <div class="admin-card-head">
        <div><h2>Reported content</h2><p>Check the report, then change its status or take action. Removing something closes every waiting report about it.</p></div>
    </div>

    <div class="review-tabs report-tabs">
        <?php foreach ($tabs as $key => $label): ?>
            <a class="<?= $status === $key ? 'on' : '' ?>" href="<?= $tabUrl($key) ?>"><?= e($label) ?> (<?= $counts[$key] ?>)</a>
        <?php endforeach; ?>
    </div>

    <form class="admin-search" method="get" action="admin-reports.php">
        <input type="hidden" name="status" value="<?= e($status) ?>">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search title, details or username" aria-label="Search reports">
        <select name="type" aria-label="Type" onchange="this.form.submit()">
            <option value="">All types</option>
            <?php foreach (report_types() as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= $type === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn-outline-sm" type="submit">Search</button>
    </form>

    <?php if (!$rows): ?>
        <p class="table-empty">No reports here.</p>
    <?php endif; ?>

    <?php foreach ($rows as $r):
        $exists   = report_target_exists($r['target_type'], (int) $r['target_id']);
        $info     = $exists ? report_target($r['target_type'], (int) $r['target_id']) : null;
        // artworks that are not published have no public page, report_target() hides them
        $viewUrl  = $info['url'] ?? null;
        $isWaiting = in_array($r['status'], ['open', 'reviewing'], true);
        $targetUserOk = $r['target_user_id'] !== null && (int) $r['target_user_id'] !== $adminUser['id'];
        $cannotDelete = '';
        if ($r['target_user_id'] !== null) {
            $cannotDelete = admin_cannot_delete_user(['id' => $r['target_user_id'], 'email' => (string) $r['target_email'], 'is_admin' => $r['target_is_admin']], $adminUser);
        }
        $artStatus = null;
        if ($r['target_type'] === 'artwork' && $exists) {
            $s = $pdo->prepare('SELECT status FROM artworks WHERE id = ?');
            $s->execute([$r['target_id']]);
            $artStatus = $s->fetchColumn();
        }
    ?>
        <article class="report-card" id="report-<?= (int) $r['id'] ?>">
            <header class="report-head">
                <div class="report-pills">
                    <span class="pill pill-type"><?= e(report_types()[$r['target_type']]) ?></span>
                    <span class="pill pill-reason"><?= e(report_reasons()[$r['reason']]) ?></span>
                    <span class="pill pill-r-<?= e($r['status']) ?>"><?= e(report_status_label($r['status'])) ?></span>
                    <?php if ((int) $r['others'] > 0): ?><span class="pill pill-others"><?= (int) $r['others'] ?> other report<?= (int) $r['others'] === 1 ? '' : 's' ?> on this</span><?php endif; ?>
                </div>
                <span class="report-time" title="<?= e($r['created_at']) ?>"><?= e(time_ago($r['created_at'])) ?></span>
            </header>

            <h3 class="report-target">
                <?= e($r['target_label']) ?>
                <?php if (!$exists): ?><span class="pill pill-removed">Removed</span><?php endif; ?>
            </h3>
            <p class="report-meta">
                Reported by <strong><?= $r['reporter_name'] !== null ? '@' . e($r['reporter_name']) : 'a deleted account' ?></strong>
                <?php if ($r['target_user_id'] !== null && $r['target_type'] !== 'user'): ?>
                    &middot; Posted by <strong>@<?= e((string) $r['target_username']) ?></strong>
                <?php endif; ?>
                <?php if ($viewUrl): ?>
                    &middot; <a href="<?= e($viewUrl) ?>" target="_blank" rel="noopener"><u>View it</u></a>
                <?php endif; ?>
            </p>

            <?php if ($r['details'] !== ''): ?>
                <blockquote class="report-details"><?= nl2br(e($r['details'])) ?></blockquote>
            <?php else: ?>
                <p class="report-details none">No extra details were given.</p>
            <?php endif; ?>

            <?php if (!$isWaiting || $r['admin_note'] !== '' || $r['action_taken'] !== ''): ?>
                <p class="report-handled">
                    <?php if ($r['handler_name'] !== null && $r['handled_at']): ?>
                        <strong>@<?= e($r['handler_name']) ?></strong> &middot; <?= e(date('d M Y, H:i', strtotime($r['handled_at']))) ?>
                    <?php endif; ?>
                    <?php if ($r['action_taken'] !== ''): ?> &middot; <?= e($r['action_taken']) ?><?php endif; ?>
                    <?php if ($r['admin_note'] !== ''): ?><br>Note: <?= e($r['admin_note']) ?><?php endif; ?>
                </p>
            <?php endif; ?>

            <form class="report-status-form" method="post" action="admin-action.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="report_status">
                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <input type="hidden" name="return" value="<?= e($return) ?>">
                <label>Status
                    <select name="status">
                        <?php foreach (['open', 'reviewing', 'resolved', 'dismissed'] as $s): ?>
                            <option value="<?= $s ?>"<?= $r['status'] === $s ? ' selected' : '' ?>><?= e(report_status_label($s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <input type="text" name="note" maxlength="500" value="<?= e($r['admin_note']) ?>" placeholder="Note for other admins (optional)" aria-label="Admin note">
                <button class="btn-outline-sm" type="submit">Save</button>
            </form>

            <?php if ($exists || $targetUserOk): ?>
                <details class="report-actions">
                    <summary>Take action</summary>
                    <div class="report-action-row">
                        <?php if ($exists && $r['target_type'] !== 'user'): ?>
                            <form method="post" action="admin-action.php" data-confirm="Remove this <?= e(strtolower(report_types()[$r['target_type']])) ?> from Artspace? Every waiting report about it will be marked resolved. This can't be undone." data-confirm-yes="Yes, remove">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="report_remove">
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <input type="hidden" name="return" value="<?= e($return) ?>">
                                <button class="link-delete" type="submit">Remove <?= e(strtolower(report_types()[$r['target_type']])) ?></button>
                            </form>
                        <?php endif; ?>

                        <?php if ($artStatus === 'published'): ?>
                            <form method="post" action="admin-action.php" data-confirm="Hide this artwork from the website? It goes back to the owner as a draft, and the reports about it are marked resolved." data-confirm-yes="Yes, unpublish" data-confirm-title="Unpublish artwork?" data-confirm-tone="neutral">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="report_unpublish">
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <input type="hidden" name="return" value="<?= e($return) ?>">
                                <button class="link-small" type="submit">Unpublish artwork</button>
                            </form>
                        <?php endif; ?>

                        <?php if ($exists && $r['target_type'] === 'user' && $cannotDelete === ''): ?>
                            <form method="post" action="admin-action.php" data-confirm="Delete the account &ldquo;<?= e($r['target_label']) ?>&rdquo;? Their artworks, events, comments, follows and chats are removed too. This can't be undone." data-confirm-yes="Yes, delete account">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="report_delete_user">
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <input type="hidden" name="return" value="<?= e($return) ?>">
                                <button class="link-delete" type="submit">Delete account</button>
                            </form>
                        <?php elseif ($exists && $r['target_type'] !== 'user' && $r['target_user_id'] !== null && $cannotDelete === ''): ?>
                            <form method="post" action="admin-action.php" data-confirm="Delete the account of @<?= e((string) $r['target_username']) ?>, who posted this? Everything they posted, plus their comments, follows and chats, is removed. This can't be undone." data-confirm-yes="Yes, delete account">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="report_delete_user">
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <input type="hidden" name="return" value="<?= e($return) ?>">
                                <button class="link-delete" type="submit">Delete poster's account</button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <?php if ($targetUserOk): ?>
                        <form class="report-warn" method="post" action="admin-action.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="report_warn">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <input type="hidden" name="return" value="<?= e($return) ?>">
                            <label for="warn-<?= (int) $r['id'] ?>">Warn @<?= e((string) $r['target_username']) ?> by private message</label>
                            <textarea id="warn-<?= (int) $r['id'] ?>" name="message" rows="3" maxlength="1000"><?= e('Hi, the VELA admins received a report about "' . $r['target_label'] . '" (' . report_reasons()[$r['reason']] . '). Please review our rules and fix or remove it. Further problems can lead to removal of content or your account.') ?></textarea>
                            <button class="btn-outline-sm" type="submit">Send warning</button>
                        </form>
                    <?php endif; ?>
                </details>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>

    <?php require __DIR__ . '/../includes/admin_pager.php'; ?>
</section>

<?php require __DIR__ . '/../includes/admin_bottom.php'; ?>
