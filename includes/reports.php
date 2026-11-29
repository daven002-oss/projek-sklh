<?php
/*
 * Reports: users flag an artwork, showcase, comment or account; admins review them (admin-reports.php).
 *
 * Abuse protection (all checked on the server in report_create()):
 *   - one report per person per item (UNIQUE key in the database, checked here for a friendly message)
 *   - you can't report your own content or your own account
 *   - at most REPORT_MAX_PER_HOUR reports per hour, and REPORT_MAX_OPEN waiting reports at a time
 *   - if admins dismissed REPORT_MAX_DISMISSED of your reports in the last 30 days, reporting is paused
 */

const REPORT_MAX_PER_HOUR  = 5;
const REPORT_MAX_OPEN      = 20;
const REPORT_MAX_DISMISSED = 5;

function report_reasons(): array
{
    return [
        'spam'          => 'Spam or scam',
        'inappropriate' => 'Inappropriate or offensive',
        'harassment'    => 'Harassment or hate',
        'copyright'     => 'Copyright / stolen artwork',
        'impersonation' => 'Fake account or impersonation',
        'other'         => 'Something else',
    ];
}

function report_types(): array
{
    return ['artwork' => 'Artwork', 'showcase' => 'Showcase', 'comment' => 'Comment', 'user' => 'Account'];
}

function report_status_label(string $status): string
{
    return ['open' => 'Open', 'reviewing' => 'Reviewing', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed'][$status] ?? $status;
}

// Cuts text to a short single line for the snapshot label.
function report_excerpt(string $text, int $max = 120): string
{
    $text = trim(preg_replace('/\s+/u', ' ', $text));
    return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 1) . '…' : $text;
}

/*
 * Looks up the thing being reported.
 * Returns ['label' => snapshot text, 'user_id' => responsible account or null, 'url' => page to view it]
 * or null if it does not exist (or is not public yet).
 */
function report_target(string $type, int $id): ?array
{
    $pdo = db();
    switch ($type) {
        case 'artwork':
            $st = $pdo->prepare("SELECT title, artist_id FROM artworks WHERE id = ? AND status = 'published'");
            $st->execute([$id]);
            $r = $st->fetch();
            return $r ? ['label' => report_excerpt($r['title']), 'user_id' => artist_user_id((int) $r['artist_id']), 'url' => 'artwork-detail.php?id=' . $id] : null;

        case 'showcase':
            $st = $pdo->prepare('SELECT title, artist_id FROM showcases WHERE id = ?');
            $st->execute([$id]);
            $r = $st->fetch();
            return $r ? ['label' => report_excerpt($r['title']), 'user_id' => artist_user_id((int) $r['artist_id']), 'url' => 'showcase-detail.php?id=' . $id] : null;

        case 'comment':
            $st = $pdo->prepare('SELECT c.body, c.user_id, c.artwork_id, c.showcase_id, u.display_name FROM comments c JOIN users u ON u.id = c.user_id WHERE c.id = ?');
            $st->execute([$id]);
            $r = $st->fetch();
            if (!$r) {
                return null;
            }
            $page = $r['artwork_id'] ? 'artwork-detail.php?id=' . (int) $r['artwork_id'] : 'showcase-detail.php?id=' . (int) $r['showcase_id'];
            return ['label' => report_excerpt($r['display_name'] . ': ' . $r['body']), 'user_id' => (int) $r['user_id'], 'url' => $page . '#comments-title'];

        case 'user':
            $st = $pdo->prepare('SELECT display_name FROM users WHERE id = ?');
            $st->execute([$id]);
            $name = $st->fetchColumn();
            return $name !== false ? ['label' => report_excerpt($name), 'user_id' => $id, 'url' => 'profile.php?id=' . $id] : null;
    }
    return null;
}

/*
 * Saves a report. Returns [true, 'message'] or [false, 'why not'].
 */
function report_create(int $reporterId, string $type, int $targetId, string $reason, string $details): array
{
    $pdo = db();
    $details = trim($details);

    if (!isset(report_types()[$type]) || !isset(report_reasons()[$reason]) || $targetId < 1) {
        return [false, 'That report could not be sent. Please try again.'];
    }
    if (mb_strlen($details) > 500) {
        return [false, 'Please keep the details under 500 characters.'];
    }
    if ($reason === 'other' && mb_strlen($details) < 10) {
        return [false, 'Please tell us a little more (at least 10 characters) when you choose "Something else".'];
    }

    $target = report_target($type, $targetId);
    if ($target === null) {
        return [false, 'That item no longer exists, so it can not be reported.'];
    }
    if ($target['user_id'] === $reporterId) {
        return [false, "You can't report your own " . strtolower(report_types()[$type]) . '.'];
    }

    // Already reported by this person?
    $dup = $pdo->prepare('SELECT COUNT(*) FROM reports WHERE reporter_id = ? AND target_type = ? AND target_id = ?');
    $dup->execute([$reporterId, $type, $targetId]);
    if ((int) $dup->fetchColumn() > 0) {
        return [false, "You've already reported this. Our admins will look at it."];
    }

    // Too many, too fast / too many waiting / too many dismissed.
    $count = function (string $sql) use ($pdo, $reporterId): int {
        $st = $pdo->prepare($sql);
        $st->execute([$reporterId]);
        return (int) $st->fetchColumn();
    };
    if ($count('SELECT COUNT(*) FROM reports WHERE reporter_id = ? AND created_at >= NOW() - INTERVAL 1 HOUR') >= REPORT_MAX_PER_HOUR) {
        return [false, 'You have sent a lot of reports in the last hour. Please wait a bit before sending more.'];
    }
    if ($count("SELECT COUNT(*) FROM reports WHERE reporter_id = ? AND status IN ('open','reviewing')") >= REPORT_MAX_OPEN) {
        return [false, 'You already have many reports waiting for review. Please wait for the admins to go through them.'];
    }
    if ($count("SELECT COUNT(*) FROM reports WHERE reporter_id = ? AND status = 'dismissed' AND handled_at >= NOW() - INTERVAL 30 DAY") >= REPORT_MAX_DISMISSED) {
        return [false, 'Reporting is paused for your account because several of your recent reports were dismissed. Contact an admin from the Contact Us page if you think this is a mistake.'];
    }

    try {
        $pdo->prepare('INSERT INTO reports (reporter_id, target_type, target_id, target_user_id, target_label, reason, details) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$reporterId, $type, $targetId, $target['user_id'], $target['label'], $reason, $details]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {          // two clicks at the same moment hit the UNIQUE key
            return [false, "You've already reported this. Our admins will look at it."];
        }
        throw $e;
    }
    return [true, 'Thank you. Your report was sent to the admins.'];
}

// How many reports still need an admin (open + reviewing).
function reports_waiting_count(): int
{
    return (int) db()->query("SELECT COUNT(*) FROM reports WHERE status IN ('open','reviewing')")->fetchColumn();
}

// Has this person already reported this item? (used to show "Reported" on the button)
function report_already(int $reporterId, string $type, int $targetId): bool
{
    $st = db()->prepare('SELECT COUNT(*) FROM reports WHERE reporter_id = ? AND target_type = ? AND target_id = ?');
    $st->execute([$reporterId, $type, $targetId]);
    return (int) $st->fetchColumn() > 0;
}

/*
 * The "Report" button. Guests are sent to the login page, you never see it on your own content.
 * $ownerUserId = the account behind the item (so we can hide the button on your own things).
 */
function report_button(string $type, int $id, string $label, ?int $ownerUserId = null, string $class = 'btn-report'): string
{
    $me = current_user();
    if ($me && $ownerUserId !== null && $me['id'] === $ownerUserId) {
        return '';
    }
    if (!$me) {
        return '<a class="' . e($class) . '" href="login.php">Report</a>';
    }
    if (report_already($me['id'], $type, $id)) {
        return '<span class="' . e($class) . ' reported" aria-label="You reported this">Reported</span>';
    }
    return '<button class="' . e($class) . '" type="button" data-report-type="' . e($type) . '" data-report-id="' . $id . '" data-report-label="' . e($label) . '">Report</button>';
}

/* ---------- admin side ---------- */

// Why an admin may NOT delete this account (same rules as the Users page), or '' if they may.
function admin_cannot_delete_user(array $target, array $me): string
{
    if ((int) $target['id'] === (int) $me['id']) {
        return "You can't delete your own account.";
    }
    if (strcasecmp($target['email'], SUPER_ADMIN_EMAIL) === 0) {
        return "The main admin account can't be deleted.";
    }
    if ($target['is_admin'] && !is_super_admin()) {
        return 'Only ' . SUPER_ADMIN_EMAIL . ' can delete another admin.';
    }
    return '';
}

// Deletes one showcase (its picture row goes with it through the trigger). False if it does not exist.
function delete_showcase(int $id): bool
{
    $pdo = db();
    $pic = $pdo->prepare("SELECT path FROM pictures WHERE owner_type = 'showcase' AND owner_id = ?");
    $pic->execute([$id]);
    $path = $pic->fetchColumn();
    $del = $pdo->prepare('DELETE FROM showcases WHERE id = ?');
    $del->execute([$id]);
    if ($del->rowCount() === 0) {
        return false;
    }
    delete_uploaded_file($path ?: null);
    return true;
}

// Does the reported item still exist? (admins see "Removed" when it does not)
function report_target_exists(string $type, int $id): bool
{
    $table = ['artwork' => 'artworks', 'showcase' => 'showcases', 'comment' => 'comments', 'user' => 'users'][$type] ?? null;
    if ($table === null) {
        return false;
    }
    $st = db()->prepare("SELECT COUNT(*) FROM $table WHERE id = ?");
    $st->execute([$id]);
    return (int) $st->fetchColumn() > 0;
}

/*
 * Closes every waiting report about the same item (after the item was removed, etc.).
 * Returns how many reports were closed.
 */
function report_close_all_for(string $type, int $targetId, int $adminId, string $status, string $actionTaken, string $note = ''): int
{
    $st = db()->prepare(
        "UPDATE reports
            SET status = ?, action_taken = ?, handled_by = ?, handled_at = NOW(),
                admin_note = IF(? <> '', ?, admin_note)
          WHERE target_type = ? AND target_id = ? AND status IN ('open','reviewing')"
    );
    $st->execute([$status, $actionTaken, $adminId, $note, $note, $type, $targetId]);
    return $st->rowCount();
}
