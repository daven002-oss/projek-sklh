<?php
/*
 * The chat screen (inbox on the left, the chat on the right). Shared by pages/messages.php (everyone)
 * and pages/admin-messages.php (inside the Admin Space).
 * Needs: $chatBase (this page's file name) and $chatState (what chat_controller() returned).
 */
$me      = current_user();
$inbox   = chat_inbox($me['id']);
$openId  = $chatState['open'];
$compose = $chatState['compose'];
$about   = $chatState['about'];

$thread = [];
$other  = null;
if ($openId !== null) {
    chat_mark_read($openId, $me['id']);
    foreach ($inbox as &$row) { if ($row['id'] === $openId) { $row['unread'] = 0; $other = $row['other']; } } unset($row);
    if ($other === null) {                       // an ignored chat opened by its link
        $stmt = db()->prepare('SELECT IF(user_one = ?, user_two, user_one) FROM conversations WHERE id = ?');
        $stmt->execute([$me['id'], $openId]);
        $u = load_user((int) $stmt->fetchColumn());
        $other = $u ? ['id' => $u['id'], 'name' => $u['name'], 'username' => $u['username'], 'avatar' => $u['avatar']] : null;
    }
    $thread = chat_thread($openId);
} elseif ($compose) {
    $other = ['id' => $compose['to']['id'], 'name' => $compose['to']['name'], 'username' => $compose['to']['username'], 'avatar' => $compose['to']['avatar']];
}
?>
<div class="admin-title-row">
    <div>
        <h1 class="admin-title">Messages</h1>
        <p class="muted-sm">Private chats with other members, artists and the admins.</p>
    </div>
    <form method="post" action="<?= e($chatBase) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="read_all">
        <button class="btn-outline-sm" type="submit">Mark all as read</button>
    </form>
</div>

<section class="admin-card inbox">
    <aside class="inbox-list">
        <h2>Inbox</h2>
        <input class="inbox-search" type="search" placeholder="Search messages" aria-label="Search messages" data-inbox-search>
        <p class="inbox-count">All chats (<?= count($inbox) ?>)</p>
        <?php foreach ($inbox as $c): ?>
            <a class="inbox-item<?= $openId === $c['id'] ? ' on' : '' ?>" href="<?= e($chatBase) ?>?c=<?= (int) $c['id'] ?>" data-text="<?= e(strtolower($c['other']['name'] . ' ' . $c['other']['username'] . ' ' . $c['last']['body'])) ?>">
                <span class="inbox-top"><strong><?= e($c['other']['name']) ?></strong><time><?= e(date('d M', strtotime($c['last']['created_at']))) ?></time></span>
                <span class="inbox-subject">@<?= e($c['other']['username']) ?><?= $c['unread'] ? ' <i class="dot" aria-label="unread"></i>' : '' ?></span>
                <span class="inbox-preview"><?= $c['last']['mine'] ? 'You: ' : '' ?><?= e(mb_strimwidth($c['last']['body'], 0, 60, '...')) ?></span>
            </a>
        <?php endforeach; ?>
        <?php if (!$inbox): ?><p class="muted-sm">No chats yet. Use <strong>Contact owner</strong> on an artwork or <strong>Chat with an admin</strong> on the Contact page.</p><?php endif; ?>
    </aside>

    <div class="inbox-view">
    <?php if ($other): ?>
        <div class="inbox-head">
            <div class="chat-who">
                <span class="avatar-sm"><?= avatar_html(['name' => $other['name'], 'avatar' => $other['avatar']]) ?></span>
                <div>
                    <h2><a href="profile.php?id=<?= (int) $other['id'] ?>"><?= e($other['name']) ?></a></h2>
                    <p class="muted-sm">@<?= e($other['username']) ?></p>
                </div>
            </div>
            <?php if ($openId !== null): ?>
            <form method="post" action="<?= e($chatBase) ?>" data-confirm="Ignore this chat? It is hidden from your inbox until they write to you again." data-confirm-yes="Yes, ignore" data-confirm-title="Ignore chat?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="ignore"><input type="hidden" name="conversation" value="<?= (int) $openId ?>">
                <button class="btn-outline-sm" type="submit">Ignore</button>
            </form>
            <?php endif; ?>
        </div>

        <div class="thread">
            <?php if (!$thread): ?><p class="thread-date">Say hello to <?= e($other['name']) ?>.</p><?php endif; ?>
            <?php $lastDay = ''; foreach ($thread as $m): $mine = (int) $m['sender_id'] === $me['id']; $day = date('Y-m-d', strtotime($m['created_at'])); ?>
                <?php if ($day !== $lastDay): $lastDay = $day; ?>
                    <p class="thread-date"><?= e(strtoupper(date('d F Y', strtotime($m['created_at'])))) ?></p>
                <?php endif; ?>
                <div class="bubble <?= $mine ? 'out' : 'in' ?>">
                    <strong><?= e($mine ? 'You' : $other['name']) ?></strong>
                    <p><?= nl2br(e($m['body'])) ?></p>
                    <time><?= e(date('H:i', strtotime($m['created_at']))) ?><?= $mine ? ' &middot; Sent' : '' ?></time>
                </div>
                <?php if ($m['artwork_id'] && $m['artwork_title']): ?>
                    <div class="related<?= $mine ? ' right' : '' ?>">
                        <span class="thumb"><?= render_image((string) $m['artwork_image'], $m['artwork_title']) ?></span>
                        <div><small>RELATED ARTWORK</small><strong><?= e($m['artwork_title']) ?></strong><span><?= e((string) $m['artwork_artist']) ?> &middot; <?= e(status_label($m['artwork_status'])) ?></span></div>
                        <?php if ($m['artwork_status'] === 'published'): ?><a class="link-small" href="artwork-detail.php?id=<?= (int) $m['artwork_id'] ?>">View artwork &rarr;</a><?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php if ($m['event_id'] && $m['event_title']): ?>
                    <div class="related<?= $mine ? ' right' : '' ?>">
                        <span class="thumb"><?= render_image((string) $m['event_image'], $m['event_title']) ?></span>
                        <div><small>RELATED EVENT</small><strong><?= e($m['event_title']) ?></strong><span><?= e($m['event_location']) ?> &middot; <?= e(status_label($m['event_status'])) ?></span></div>
                        <?php if ($m['event_status'] === 'published'): ?><a class="link-small" href="event-schedule.php?id=<?= (int) $m['event_id'] ?>">View event &rarr;</a><?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <form class="reply-form" method="post" action="<?= e($chatBase) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="send"><input type="hidden" name="to" value="<?= (int) $other['id'] ?>">
            <?php if ($about): ?>
                <input type="hidden" name="<?= e($about['type']) ?>_id" value="<?= (int) $about['id'] ?>">
                <p class="about-chip">About: <strong><?= e($about['title']) ?></strong></p>
            <?php endif; ?>
            <textarea name="body" rows="3" maxlength="2000" placeholder="Write a message..." aria-label="Write a message" required></textarea>
            <button class="btn-black-sm" type="submit">Send &rarr;</button>
        </form>
    <?php else: ?>
        <p class="empty-state">Select a chat on the left.</p>
    <?php endif; ?>
    </div>
</section>
