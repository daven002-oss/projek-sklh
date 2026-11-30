<?php
/*
 * Artwork detail page.
 *   artwork-detail.php        -> shows artwork #1 (this is what the header link opens)
 *   artwork-detail.php?id=5   -> shows artwork #5
 * To change the words or picture of an artwork, edit it in the database (phpMyAdmin).
 */
require_once __DIR__ . '/../includes/init.php';

$id  = isset($_GET['id']) ? (int) $_GET['id'] : 1;
$art = find_by_id($artworks, $id);
if ($art) {
    handle_comment_post('artwork', (int) $art['id']);   // saves a new comment, if one was just sent
}

if (!$art) {
    http_response_code(404);
}

$pageTitle  = $art ? $art['title'] : 'Artwork not found';
$activePage = '';   // not in the header menu any more, so nothing is underlined
require __DIR__ . '/../includes/header.php';
echo flash_html();
?>

<div class="page-title">
    <h1>Artwork</h1>
</div>

<?php if ($art): ?>
    <section class="detail">
        <div class="media r-34"><?= render_image($art['image'], $art['title']) ?></div>

        <div class="detail-info">
            <p class="by">
                <?= artist_link((int) $art['artist_id'], $art['artist']) ?>
            </p>
            <h2><?= e($art['title']) ?></h2>
            <p class="specs">
                Size: <?= e($art['size'] !== '' ? $art['size'] : '-') ?><br>
                Medium: <?= e($art['medium'] !== '' ? $art['medium'] : '-') ?><br>
                Year: <?= e($art['year'] !== '' ? $art['year'] : '-') ?><br>
                Location: <?= e($art['location'] !== '' ? $art['location'] : '-') ?>
            </p>
            <p class="desc"><?= e($art['description']) ?></p>
            <p class="price"><?= e($art['price']) ?></p>
            <?php
            // "Contact owner" opens a private chat with the artist (the account behind this artwork's artist profile).
            $ownerId = artist_user_id((int) $art['artist_id']);
            $meNow   = current_user();
            ?>
            <?php if ($ownerId !== null && (!$meNow || $meNow['id'] !== $ownerId)): ?>
                <a class="btn" href="<?= $meNow ? 'messages.php?with=' . $ownerId . '&amp;artwork=' . (int) $art['id'] : 'login.php' ?>">Contact owner</a>
            <?php endif; ?>
            <?= report_button('artwork', (int) $art['id'], 'the artwork "' . $art['title'] . '"', $ownerId) ?>
        </div>
    </section>

    <?php
    $comments      = get_comments('artwork', (int) $art['id']);
    $commentAction = 'artwork-detail.php?id=' . (int) $art['id'];
    require __DIR__ . '/../includes/comments.php';
    ?>
<?php else: ?>
    <p class="empty-state">We couldn't find that artwork. <a href="new.php"><u>Back to New</u></a></p>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
