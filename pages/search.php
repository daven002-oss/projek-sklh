<?php
/*
 * Search results (the header search box sends you here).   search.php?q=green
 * Looks through artwork titles, users (display name or username) and showcase titles.
 * Not part of the header menu, so no menu item is underlined.
 */
require_once __DIR__ . '/../includes/init.php';

$q = trim((string) ($_GET['q'] ?? ''));

$foundArtworks = $foundUsers = $foundShowcases = [];
if ($q !== '') {
    $foundArtworks = array_filter($artworks, function ($a) use ($q) {
        return $a['section'] !== 'profile'
            && (stripos($a['title'], $q) !== false || stripos($a['artist'], $q) !== false);
    });
    $foundUsers = load_users('WHERE u.display_name LIKE ? OR u.username LIKE ?', [like_term($q), like_term($q)], 'u.display_name, u.id');
    $foundShowcases = array_filter($showcases, function ($s) use ($q) {
        return stripos($s['title'], $q) !== false || stripos($s['by'], $q) !== false;
    });
}
$total = count($foundArtworks) + count($foundUsers) + count($foundShowcases);

$pageTitle  = 'Search';
$activePage = '';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-title">
    <h1>Search</h1>
    <p><?= $q === '' ? 'Type something in the search box above.' : $total . ' result(s) for "' . e($q) . '"' ?></p>
</div>

<?php if ($q !== '' && $total === 0): ?>
    <p class="empty-state">Nothing matched your search.</p>
<?php endif; ?>

<?php if ($foundArtworks): ?>
    <h2 class="result-head">Artworks</h2>
    <section class="grid-3">
        <?php foreach ($foundArtworks as $art): ?>
            <?php art_card($art); ?>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php if ($foundShowcases): ?>
    <h2 class="result-head">Artwork showcase</h2>
    <section class="grid-3">
        <?php foreach ($foundShowcases as $show): ?>
            <?php showcase_card($show); ?>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php if ($foundUsers): ?>
    <h2 class="result-head">Users</h2>
    <section class="row-list">
        <?php foreach ($foundUsers as $user): ?>
            <?php $profileUrl = 'profile.php?id=' . (int) $user['id']; ?>
            <article class="artist-row">
                <a href="<?= e($profileUrl) ?>" class="media r-11" aria-label="Open <?= e($user['name']) ?>'s profile">
                    <?= $user['avatar'] !== '' ? render_image($user['avatar'], $user['name']) : '<span class="user-initials">' . avatar_html(['name' => $user['name'], 'avatar' => '']) . '</span>' ?>
                </a>
                <div>
                    <h3><a href="<?= e($profileUrl) ?>"><?= e($user['name']) ?></a></h3>
                    <p>@<?= e($user['username']) ?> &middot; Joined <?= e($user['joined']) ?></p>
                </div>
                <a class="btn" href="<?= e($profileUrl) ?>">Go to Profile</a>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
