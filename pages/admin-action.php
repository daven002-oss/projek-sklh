<?php
/*
 * Handles every button on the Admin Space pages (all are POST forms with a CSRF token).
 * Who may do what is decided HERE, not in the page:
 *   - any admin: delete artworks and events, review submissions, delete normal users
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
            flash_set($newStatus === 'published' ? $noun . ' approved and published.' : $noun . ' moved to drafts (changes requested).');
        }
        break;

    default:
        flash_set('Unknown action.', 'error');
}

redirect($back);
