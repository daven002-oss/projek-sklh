<?php
/*
 * Someone's public profile.   profile.php?id=7  shows user #7.
 * Reached from the Users page, from search results, and from every "By : name" link.
 * (Your own profile with your saved items is user-profile.php.)
 */
require_once __DIR__ . '/../includes/init.php';

$id     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$person = $id > 0 ? load_user($id) : null;
$me     = current_user();

if ($person && $me && $me['id'] === $person['id']) {
    redirect('user-profile.php');                   // looking at yourself: show your own profile page
}
if (!$person) {
    http_response_code(404);
}

$pageTitle  = $person ? $person['name'] . ' - Profile' : 'User not found';
$activePage = '';
require __DIR__ . '/../includes/header.php';
echo flash_html();
?>

<div class="page-title">
    <h1>Profile</h1>
</div>

<?php if ($person): ?>
    <?php
    $pdo = db();
    $private = $person['visibility'] === 'private';
    $extra = $pdo->prepare('SELECT bio, location FROM users WHERE id = ?');
    $extra->execute([$person['id']]);
    $extra = $extra->fetch();

    $works = array_filter($artworks, function ($a) use ($person) {
        return $person['artist_id'] !== null && (int) $a['artist_id'] === $person['artist_id'];
    });
    $theirEvents = array_filter($events, function ($ev) use ($person) {
        return $ev['publisher_id'] === $person['id'];
    });
    $following = $person['artist_id'] !== null && is_saved('artist', $person['artist_id']);
    ?>
    <section class="profile-head">
        <div class="media r-34">
            <?= $person['avatar'] !== '' ? render_image($person['avatar'], $person['name']) : '<span class="user-initials big">' . avatar_html(['name' => $person['name'], 'avatar' => '']) . '</span>' ?>
        </div>

        <div class="profile-info">
            <h2><?= e($person['name']) ?><?php if ($person['is_admin']): ?> <span class="pill pill-admin">Admin</span><?php endif; ?></h2>
            <p class="meta">
                @<?= e($person['username']) ?> &middot; <?= e($person['title']) ?><br>
                Joined <?= e($person['joined']) ?><br>
                Followers: <span data-followers><?= (int) $person['followers'] ?></span>
            </p>
            <?php if ($private): ?>
                <p class="profile-private">This profile is private. Their artworks and events are still public.</p>
            <?php else: ?>
                <?php if ((string) $extra['bio'] !== ''): ?><p class="profile-bio"><?= e($extra['bio']) ?></p><?php endif; ?>
                <?php if ((string) $extra['location'] !== ''): ?><p class="profile-bio"><?= e($extra['location']) ?></p><?php endif; ?>
            <?php endif; ?>

            <div class="profile-buttons">
                <?php if ($person['artist_id'] !== null): ?>
                    <button class="btn<?= $following ? ' following' : '' ?>" type="button" data-follow-artist="<?= (int) $person['artist_id'] ?>" aria-pressed="<?= $following ? 'true' : 'false' ?>"><?= $following ? 'Following' : 'Follow' ?></button>
                <?php endif; ?>
                <a class="btn btn-line" href="<?= $me ? 'messages.php?with=' . (int) $person['id'] : 'login.php' ?>">Message</a>
                <?= report_button('user', (int) $person['id'], 'the account ' . $person['display_name'], (int) $person['id'], 'btn-report') ?>
            </div>
        </div>
    </section>

    <section>
        <div class="section-head">
            <div>
                <h2>Artworks</h2>
                <p>Works by <?= e($person['name']) ?></p>
            </div>
            <a class="view-all" href="new.php">View all</a>
        </div>

        <?php if ($works): ?>
            <div class="grid-3">
                <?php foreach ($works as $art): ?>
                    <?php art_card($art); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="empty-state">No artworks yet.</p>
        <?php endif; ?>
    </section>

    <?php if ($theirEvents): ?>
        <section>
            <div class="section-head">
                <div>
                    <h2>Events</h2>
                    <p>Artspace events published by <?= e($person['name']) ?></p>
                </div>
            </div>
            <?php foreach ($theirEvents as $event): ?>
                <article class="event-row">
                    <div class="media r-169"><?= render_image($event['image'], $event['title']) ?></div>
                    <div>
                        <p class="location"><?= e($event['location']) ?></p>
                        <h2><?= e($event['title']) ?></h2>
                        <p class="desc"><?= e($event['description']) ?></p>
                    </div>
                    <a class="btn" href="event-schedule.php?id=<?= (int) $event['id'] ?>">Schedule</a>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
<?php else: ?>
    <p class="empty-state">We couldn't find that user. <a href="users.php"><u>Back to users</u></a></p>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
