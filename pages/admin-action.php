<?php
/*
 * Handles every button on the Admin Space pages (all are POST forms with a CSRF token).
 * Who may do what is decided HERE, not in the page:
 *   - any admin: delete artworks and events, review submissions, delete normal users
 *   - any admin: handle reports (status, remove content, unpublish, warn, delete the poster's account)
 *   - only SUPER_ADMIN_EMAIL (admin@vela.test): make users admin / normal, delete other admins
 */
require_once __DIR__ . '/../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin.php');
}
if (!is_logged_in()) {
    redirect('login.php');
}
if (!is_admin()) {
    http_response_code(403);
    redirect('user-profile.php');
}

// Where to go back to: only our own admin pages.
$back = (string) ($_POST['return'] ?? 'admin.php');
if (!preg_match('/^admin(-[a-z]+)?\.php(\?[A-Za-z0-9=&_%.-]*)?$/', $back)) {
    $back = 'admin.php';
}
if (!csrf_valid($_POST['csrf'] ?? null)) {
    flash_set('Your session expired. Please try again.', 'error');
    admin_log($action, $action === 'review' ? (string) ($_POST['kind'] ?? 'content') : (str_contains($action, 'user') ? 'user' : (str_contains($action, 'event') ? 'event' : (str_contains($action, 'artwork') ? 'artwork' : 'admin'))), $id > 0 ? $id : null, 'Admin action: ' . $action);
redirect($back);
}

$me     = current_user();
$pdo    = db();
$action = (string) ($_POST['action'] ?? '');
$id     = (int) ($_POST['id'] ?? 0);

switch ($action) {

    case 'delete_artwork':
        if (delete_artwork($id)) {
            flash_set('Artwork deleted.');
        } else {
            flash_set('That artwork no longer exists.', 'error');
        }
        break;

    case 'delete_event':
        if (delete_event($id)) {
            flash_set('Event deleted.');
        } else {
            flash_set('That event no longer exists.', 'error');
        }
        break;

    case 'delete_user':
        $stmt = $pdo->prepare('SELECT id, email, is_admin, avatar_path FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $target = $stmt->fetch();
        if (!$target) {
            flash_set('That user no longer exists.', 'error');
        } elseif ((int) $target['id'] === $me['id']) {
            flash_set("You can't delete your own account here.", 'error');
        } elseif (strcasecmp($target['email'], SUPER_ADMIN_EMAIL) === 0) {
            flash_set("The main admin account can't be deleted.", 'error');
        } elseif ($target['is_admin'] && !is_super_admin()) {
            flash_set('Only ' . SUPER_ADMIN_EMAIL . ' can delete another admin.', 'error');
        } else {
            delete_user_account($id);          // also removes their posts, chats, likes, follows and comments
            flash_set('User deleted.');
        }
        break;

    case 'set_admin':
        $make = !empty($_POST['make_admin']);
        $stmt = $pdo->prepare('SELECT id, email FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $target = $stmt->fetch();
        if (!is_super_admin()) {
            flash_set('Only ' . SUPER_ADMIN_EMAIL . ' can change who is an admin.', 'error');
        } elseif (!$target) {
            flash_set('That user no longer exists.', 'error');
        } elseif ((int) $target['id'] === $me['id'] || strcasecmp($target['email'], SUPER_ADMIN_EMAIL) === 0) {
            flash_set("The main admin's role can't be changed.", 'error');
        } else {
            $pdo->prepare('UPDATE users SET is_admin = ? WHERE id = ?')->execute([$make ? 1 : 0, $id]);
            flash_set($make ? 'User is now an admin.' : 'User is now a normal user.');
        }
        break;

    case 'review':
        $decision  = (string) ($_POST['decision'] ?? '');
        $newStatus = ['approve' => 'published', 'changes' => 'draft', 'unpublish' => 'draft'][$decision] ?? null;
        $table     = ($_POST['kind'] ?? '') === 'events' ? 'events' : 'artworks';      // never user input in the SQL
        $noun      = $table === 'events' ? 'Event' : 'Artwork';
        if ($newStatus === null) {
            flash_set('Unknown decision.', 'error');
            break;
        }
        $pdo->prepare("UPDATE $table SET status = ? WHERE id = ?")->execute([$newStatus, $id]);
        $exists = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE id = ?");
        $exists->execute([$id]);
        if (!$exists->fetchColumn()) {
            flash_set($noun . ' no longer exists.', 'error');
        } else {
            $feedbackDecision = $decision === 'approve' ? 'approved' : ($decision === 'changes' ? 'changes_requested' : 'unpublished');
            $feedbackNote = trim((string) ($_POST['feedback_note'] ?? ''));
            $pdo->prepare('INSERT INTO submission_feedback (content_type, content_id, admin_id, decision, note) VALUES (?, ?, ?, ?, ?)')
                ->execute([$table === 'events' ? 'event' : 'artwork', $id, $me['id'], $feedbackDecision, mb_substr($feedbackNote, 0, 1000)]);
            $ownerQuery = $pdo->prepare("SELECT submitted_by, title FROM $table WHERE id = ?");
            $ownerQuery->execute([$id]);
            $owner = $ownerQuery->fetch();
            if ($owner && $owner['submitted_by']) {
                $notice = $feedbackDecision === 'approved' ? 'Your submission was approved.' : 'Your submission needs changes before it can be published.';
                notification_create((int) $owner['submitted_by'], $me['id'], 'review', $notice . ' ' . $owner['title'], 'user-profile.php?tab=' . ($table === 'events' ? 'events' : 'artworks'));
            }
            flash_set($newStatus === 'published' ? $noun . ' approved and published.' : $noun . ' moved to drafts (changes requested).');
        }
        break;

    // ---------- Reports (admin-reports.php) ----------
    case 'report_status':
    case 'report_remove':
    case 'report_unpublish':
    case 'report_warn':
    case 'report_delete_user':
        $stmt = $pdo->prepare('SELECT * FROM reports WHERE id = ?');
        $stmt->execute([$id]);
        $rep = $stmt->fetch();
        if (!$rep) {
            flash_set('That report no longer exists.', 'error');
            break;
        }
        $rType = $rep['target_type'];
        $rId   = (int) $rep['target_id'];

        if ($action === 'report_status') {
            $new  = (string) ($_POST['status'] ?? '');
            $note = trim((string) ($_POST['note'] ?? ''));
            if (!in_array($new, ['open', 'reviewing', 'resolved', 'dismissed'], true)) {
                flash_set('Unknown status.', 'error');
                break;
            }
            if (mb_strlen($note) > 500) {
                flash_set('Please keep the note under 500 characters.', 'error');
                break;
            }
            $closed = in_array($new, ['resolved', 'dismissed'], true);
            $pdo->prepare('UPDATE reports SET status = ?, admin_note = ?, action_taken = ?, handled_by = ?, handled_at = ? WHERE id = ?')
                ->execute([
                    $new, $note,
                    $closed ? ($new === 'dismissed' ? 'Dismissed, no action needed' : ($rep['status'] === 'resolved' && $rep['action_taken'] !== '' ? $rep['action_taken'] : 'Marked resolved')) : ($new === 'reviewing' && $rep['action_taken'] === 'Warning sent' ? 'Warning sent' : ''),
                    $new === 'open' ? null : $me['id'],
                    $new === 'open' ? null : date('Y-m-d H:i:s'),
                    $id,
                ]);
            flash_set('Report marked as ' . strtolower(report_status_label($new)) . '.');
            break;
        }

        if ($action === 'report_remove') {
            $done = false;
            if ($rType === 'artwork') {
                $done = delete_artwork($rId);
            } elseif ($rType === 'showcase') {
                $done = delete_showcase($rId);
            } elseif ($rType === 'comment') {
                $del = $pdo->prepare('DELETE FROM comments WHERE id = ?');
                $del->execute([$rId]);
                $done = $del->rowCount() > 0;
            }
            if (!$done) {
                flash_set('That item was already removed (or can not be removed here).', 'error');
                break;
            }
            $n = report_close_all_for($rType, $rId, $me['id'], 'resolved', 'Content removed');
            flash_set('Removed. ' . $n . ' report' . ($n === 1 ? '' : 's') . ' marked as resolved.');
            break;
        }

        if ($action === 'report_unpublish') {
            if ($rType !== 'artwork') {
                flash_set('Only artworks can be unpublished.', 'error');
                break;
            }
            $up = $pdo->prepare("UPDATE artworks SET status = 'draft' WHERE id = ? AND status = 'published'");
            $up->execute([$rId]);
            if ($up->rowCount() === 0) {
                flash_set('That artwork is not published any more.', 'error');
                break;
            }
            $n = report_close_all_for($rType, $rId, $me['id'], 'resolved', 'Artwork unpublished (back to draft)');
            flash_set('Artwork unpublished. ' . $n . ' report' . ($n === 1 ? '' : 's') . ' marked as resolved.');
            break;
        }

        if ($action === 'report_warn') {
            $to   = (int) ($rep['target_user_id'] ?? 0);
            $text = trim((string) ($_POST['message'] ?? ''));
            $chk  = $pdo->prepare('SELECT COUNT(*) FROM users WHERE id = ?');
            $chk->execute([$to]);
            if ($to < 1 || !$chk->fetchColumn()) {
                flash_set('That account no longer exists.', 'error');
            } elseif ($to === $me['id']) {
                flash_set("You can't warn yourself.", 'error');
            } elseif ($text === '' || mb_strlen($text) > 1000) {
                flash_set('Write a message of up to 1000 characters.', 'error');
            } else {
                chat_send($me['id'], $to, $text);
                $pdo->prepare("UPDATE reports SET status = IF(status = 'open', 'reviewing', status), action_taken = 'Warning sent', handled_by = ?, handled_at = IF(status IN ('resolved','dismissed'), handled_at, NOW()) WHERE id = ?")
                    ->execute([$me['id'], $id]);
                flash_set('Warning sent as a private message.');
            }
            break;
        }

        if ($action === 'report_delete_user') {
            $to = (int) ($rep['target_user_id'] ?? 0);
            $st = $pdo->prepare('SELECT id, email, is_admin FROM users WHERE id = ?');
            $st->execute([$to]);
            $victim = $st->fetch();
            if (!$victim) {
                flash_set('That account no longer exists.', 'error');
            } elseif (($why = admin_cannot_delete_user($victim, $me)) !== '') {
                flash_set($why, 'error');
            } else {
                // close every waiting report that points at this person BEFORE the account is gone
                $pdo->prepare("UPDATE reports SET status = 'resolved', action_taken = 'Account deleted', handled_by = ?, handled_at = NOW() WHERE target_user_id = ? AND status IN ('open','reviewing')")
                    ->execute([$me['id'], $to]);
                delete_user_account($to);
                flash_set('Account deleted. Their waiting reports were marked as resolved.');
            }
            break;
        }
        break;

    default:
        flash_set('Unknown action.', 'error');
}

admin_log($action, $action === 'review' ? (string) ($_POST['kind'] ?? 'content') : (str_contains($action, 'user') ? 'user' : (str_contains($action, 'event') ? 'event' : (str_contains($action, 'artwork') ? 'artwork' : 'admin'))), $id > 0 ? $id : null, 'Admin action: ' . $action);
redirect($back);
