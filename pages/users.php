<?php
/*
 * Users - everyone who has an account on Artspace (this replaces the old "Artists" page).
 * Every user has a public profile page: profile.php?id=...
 */
require_once __DIR__ . '/../includes/init.php';
$pageTitle  = 'Users';
$activePage = 'users';
require __DIR__ . '/../includes/header.php';

$users = load_users('', [], 'u.created_at, u.id');
?>

<div class="page-title">
    <h1>Users</h1>
    <p><?= count($users) ?> people on Artspace. Open a profile to see their artworks, follow them, or send a message.</p>
</div>

<section class="row-list">
    <?php foreach ($users as $user): ?>
        <?php $profileUrl = 'profile.php?id=' . (int) $user['id']; ?>
        <article class="artist-row">
            <a href="<?= e($profileUrl) ?>" class="media r-11" aria-label="Open <?= e($user['name']) ?>'s profile">
                <?= $user['avatar'] !== '' ? render_image($user['avatar'], $user['name']) : '<span class="user-initials">' . avatar_html(['name' => $user['name'], 'avatar' => '']) . '</span>' ?>
            </a>
            <div>
                <h3><a href="<?= e($profileUrl) ?>"><?= e($user['name']) ?></a><?php if ($user['is_admin']): ?> <span class="pill pill-admin">Admin</span><?php endif; ?></h3>
                <p>@<?= e($user['username']) ?> &middot; Joined <?= e($user['joined']) ?> &middot; <?= (int) $user['followers'] ?> follower<?= $user['followers'] === 1 ? '' : 's' ?></p>
            </div>
            <a class="btn" href="<?= e($profileUrl) ?>">Go to Profile</a>
        </article>
    <?php endforeach; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
