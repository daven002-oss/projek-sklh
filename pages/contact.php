<?php
// Contact Us page (opened from the footer). Not in the header menu, so no underline.
// Change the details below. "Chat with an admin" lists every admin from the database.
require_once __DIR__ . '/../includes/init.php';
$admins = load_users('WHERE u.is_admin = 1', [], 'u.created_at, u.id');
$meNow  = current_user();
$pageTitle  = 'Contact Us';
$activePage = '';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-title center">
    <h1>Contact us</h1>
    <?php if ($meNow): ?>
        <button class="btn" type="button" data-open-dialog="choose-admin">Chat with an admin</button>
    <?php else: ?>
        <a class="btn" href="login.php">Log in to chat with an admin</a>
    <?php endif; ?>
</div>

<section class="info-rows">
    <div class="info-row">
        <h2>Our number</h2>
        <div class="info-body">
            <p>Support</p>
            <p>+62-890-679-1234</p>
        </div>
    </div>

    <div class="info-row">
        <h2>Social media</h2>
        <div class="info-body info-cols">
            <div>
                <p>Instagram</p>
                <p>@velaArts</p>
                <p>Tiktok</p>
                <p>@VelaArts</p>
            </div>
            <div>
                <p>X</p>
                <p>@VelaArts</p>
                <p>Facebook</p>
                <p>@VelaArtspace</p>
            </div>
        </div>
    </div>

    <div class="info-row">
        <h2>Our Email</h2>
        <div class="info-body">
            <p>Business</p>
            <p>VelaArts@gmail.com</p>
            <p>VeleArts@outlook.com</p>
        </div>
    </div>
</section>

<?php if ($meNow): ?>
<!-- Pick which admin you want to chat with -->
<dialog id="choose-admin" class="modal" aria-labelledby="choose-admin-title">
    <h2 id="choose-admin-title">Chat with an admin</h2>
    <p class="modal-note">Choose who you would like to talk to. It is a private chat between the two of you.</p>
    <ul class="admin-pick">
        <?php foreach ($admins as $admin): ?>
            <?php if ($admin['id'] === $meNow['id']) { continue; } ?>
            <li>
                <span class="avatar-sm"><?= avatar_html(['name' => $admin['name'], 'avatar' => $admin['avatar']]) ?></span>
                <div><strong><?= e($admin['name']) ?></strong><small>@<?= e($admin['username']) ?></small></div>
                <a class="btn-black-sm" href="messages.php?with=<?= (int) $admin['id'] ?>">Chat</a>
            </li>
        <?php endforeach; ?>
        <?php if (count($admins) === 0 || (count($admins) === 1 && $admins[0]['id'] === $meNow['id'])): ?>
            <li class="muted-sm">There are no other admins to chat with right now.</li>
        <?php endif; ?>
    </ul>
    <div class="modal-actions"><button type="button" class="btn-ghost" data-close-dialog>Close</button></div>
</dialog>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
