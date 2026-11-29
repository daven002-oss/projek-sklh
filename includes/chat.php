<?php
/*
 * Private chats (tables: conversations, chat_messages, chat_hidden).
 * A chat is always between exactly two users, e.g. a visitor and one admin, or a buyer and an artist.
 */

// The id of the chat between two users, or null if they have not written to each other yet.
function chat_find(int $a, int $b): ?int
{
    [$one, $two] = $a < $b ? [$a, $b] : [$b, $a];
    $stmt = db()->prepare('SELECT id FROM conversations WHERE user_one = ? AND user_two = ?');
    $stmt->execute([$one, $two]);
    $id = $stmt->fetchColumn();
    return $id === false ? null : (int) $id;
}

// Is this person one of the two people in chat $conversationId?
function chat_member(int $conversationId, int $userId): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM conversations WHERE id = ? AND (user_one = ? OR user_two = ?)');
    $stmt->execute([$conversationId, $userId, $userId]);
    return (bool) $stmt->fetchColumn();
}

/*
 * Sends a message from $from to $to (the chat is created on the first message).
 * $artworkId / $eventId: optional "Related artwork / event" card. Returns the chat id.
 */
function chat_send(int $from, int $to, string $body, ?int $artworkId = null, ?int $eventId = null): int
{
    $pdo = db();
    $id  = chat_find($from, $to);
    if ($id === null) {
        [$one, $two] = $from < $to ? [$from, $to] : [$to, $from];
        $pdo->prepare('INSERT INTO conversations (user_one, user_two) VALUES (?, ?)')->execute([$one, $two]);
        $id = (int) $pdo->lastInsertId();
    }
    $pdo->prepare('INSERT INTO chat_messages (conversation_id, sender_id, body, artwork_id, event_id) VALUES (?, ?, ?, ?, ?)')
        ->execute([$id, $from, $body, $artworkId, $eventId]);
    $pdo->prepare('DELETE FROM chat_hidden WHERE conversation_id = ?')->execute([$id]);   // a new message un-ignores the chat
    return $id;
}

// Number of messages sent TO this person that they have not read yet (hidden chats do not count).
function chat_unread_count(int $userId): int
{
    $stmt = db()->prepare(
        'SELECT COUNT(*)
           FROM chat_messages m
           JOIN conversations c ON c.id = m.conversation_id
          WHERE (c.user_one = :u OR c.user_two = :u)
            AND m.sender_id <> :u AND m.read_at IS NULL
            AND NOT EXISTS (SELECT 1 FROM chat_hidden h WHERE h.conversation_id = c.id AND h.user_id = :u)'
    );
    $stmt->execute(['u' => $userId]);
    return (int) $stmt->fetchColumn();
}

/*
 * The inbox: this person's chats, newest first. Each row: id, other (id, name, username, avatar),
 * last (body, created_at, mine), unread (number).
 */
function chat_inbox(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT c.id, o.id AS other_id, o.display_name, o.username,
                COALESCE(o.avatar_path, prof.path, thumb.path) AS photo,
                lm.body, lm.created_at, lm.sender_id,
                (SELECT COUNT(*) FROM chat_messages x
                  WHERE x.conversation_id = c.id AND x.sender_id <> :u AND x.read_at IS NULL) AS unread
           FROM conversations c
           JOIN users o ON o.id = IF(c.user_one = :u, c.user_two, c.user_one)
           LEFT JOIN pictures prof  ON prof.owner_type  = \'artist_profile\' AND prof.owner_id  = o.artist_id
           LEFT JOIN pictures thumb ON thumb.owner_type = \'artist_thumb\'   AND thumb.owner_id = o.artist_id
           JOIN chat_messages lm ON lm.id = (SELECT MAX(y.id) FROM chat_messages y WHERE y.conversation_id = c.id)
          WHERE (c.user_one = :u OR c.user_two = :u)
            AND NOT EXISTS (SELECT 1 FROM chat_hidden h WHERE h.conversation_id = c.id AND h.user_id = :u)
          ORDER BY lm.created_at DESC, lm.id DESC'
    );
    $stmt->execute(['u' => $userId]);
    $out = [];
    foreach ($stmt->fetchAll() as $r) {
        $out[] = [
            'id'     => (int) $r['id'],
            'other'  => ['id' => (int) $r['other_id'], 'name' => $r['display_name'], 'username' => $r['username'], 'avatar' => (string) $r['photo']],
            'last'   => ['body' => $r['body'], 'created_at' => $r['created_at'], 'mine' => (int) $r['sender_id'] === $userId],
            'unread' => (int) $r['unread'],
        ];
    }
    return $out;
}

// All messages of one chat, oldest first, with the related artwork / event (if any).
function chat_thread(int $conversationId): array
{
    $stmt = db()->prepare(
        "SELECT m.id, m.sender_id, m.body, m.created_at,
                w.id AS artwork_id, w.title AS artwork_title, w.status AS artwork_status, aa.name AS artwork_artist, wp.path AS artwork_image,
                e.id AS event_id, e.title AS event_title, e.location AS event_location, e.status AS event_status, ep.path AS event_image
           FROM chat_messages m
           LEFT JOIN artworks w  ON w.id = m.artwork_id
           LEFT JOIN artists aa  ON aa.id = w.artist_id
           LEFT JOIN pictures wp ON wp.owner_type = 'artwork' AND wp.owner_id = w.id
           LEFT JOIN events e    ON e.id = m.event_id
           LEFT JOIN pictures ep ON ep.owner_type = 'event' AND ep.owner_id = e.id
          WHERE m.conversation_id = ?
          ORDER BY m.id"
    );
    $stmt->execute([$conversationId]);
    return $stmt->fetchAll();
}

// Opening a chat marks the messages sent to you as read.
function chat_mark_read(int $conversationId, int $userId): void
{
    db()->prepare('UPDATE chat_messages SET read_at = NOW() WHERE conversation_id = ? AND sender_id <> ? AND read_at IS NULL')
        ->execute([$conversationId, $userId]);
}

function chat_mark_all_read(int $userId): void
{
    db()->prepare(
        'UPDATE chat_messages m JOIN conversations c ON c.id = m.conversation_id
            SET m.read_at = NOW()
          WHERE (c.user_one = ? OR c.user_two = ?) AND m.sender_id <> ? AND m.read_at IS NULL'
    )->execute([$userId, $userId, $userId]);
}

// "Ignore": hides the chat from this person's inbox until someone writes again.
function chat_ignore(int $conversationId, int $userId): void
{
    chat_mark_read($conversationId, $userId);
    db()->prepare('INSERT IGNORE INTO chat_hidden (conversation_id, user_id) VALUES (?, ?)')->execute([$conversationId, $userId]);
}

/*
 * Handles everything a chat page can receive. Call it at the very top of messages.php / admin-messages.php
 * (before any HTML is printed) with the page's own file name. It returns what the page should show:
 *   ['open' => chat id or null, 'compose' => ['to' => user row] or null, 'about' => ['type', 'id', 'title'] or null]
 * Not logged in -> login page.
 */
function chat_controller(string $base): array
{
    if (!is_logged_in()) {
        redirect('login.php');
    }
    $me  = current_user();
    $pdo = db();

    // ---- buttons ----
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_valid($_POST['csrf'] ?? null)) {
            flash_set('Your session expired. Please try again.', 'error');
            redirect($base);
        }
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'read_all') {
            chat_mark_all_read($me['id']);
            flash_set('All messages marked as read.');
            redirect($base);
        }
        if ($action === 'ignore') {
            $cid = (int) ($_POST['conversation'] ?? 0);
            if (chat_member($cid, $me['id'])) {
                chat_ignore($cid, $me['id']);
                flash_set('Chat ignored. It comes back if they write to you again.');
            }
            redirect($base);
        }
        if ($action === 'send') {
            $to   = (int) ($_POST['to'] ?? 0);
            $body = trim((string) ($_POST['body'] ?? ''));
            $about = '';
            $exists = $pdo->prepare('SELECT COUNT(*) FROM users WHERE id = ?');
            $exists->execute([$to]);
            if ($to === $me['id'] || !$exists->fetchColumn()) {
                flash_set("You can't write to that person.", 'error');
                redirect($base);
            }
            $artworkId = (int) ($_POST['artwork_id'] ?? 0) ?: null;
            $eventId   = (int) ($_POST['event_id'] ?? 0) ?: null;
            if ($artworkId !== null) {
                $c = $pdo->prepare('SELECT COUNT(*) FROM artworks WHERE id = ?');
                $c->execute([$artworkId]);
                $artworkId = $c->fetchColumn() ? $artworkId : null;
            }
            if ($eventId !== null) {
                $c = $pdo->prepare('SELECT COUNT(*) FROM events WHERE id = ?');
                $c->execute([$eventId]);
                $eventId = $c->fetchColumn() ? $eventId : null;
            }
            if ($body === '' || mb_strlen($body) > 2000) {
                flash_set('Write a message (up to 2000 characters).', 'error');
                redirect($base . '?with=' . $to);
            }
            $cid = chat_send($me['id'], $to, $body, $artworkId, $eventId);
            redirect($base . '?c=' . $cid);
        }
        redirect($base);
    }

    // ---- which chat to show ----
    $state = ['open' => null, 'compose' => null, 'about' => null];

    $about = null;
    if (!empty($_GET['artwork'])) {
        $s = $pdo->prepare("SELECT id, title FROM artworks WHERE id = ?");
        $s->execute([(int) $_GET['artwork']]);
        if ($r = $s->fetch()) { $about = ['type' => 'artwork', 'id' => (int) $r['id'], 'title' => $r['title']]; }
    } elseif (!empty($_GET['event'])) {
        $s = $pdo->prepare("SELECT id, title FROM events WHERE id = ?");
        $s->execute([(int) $_GET['event']]);
        if ($r = $s->fetch()) { $about = ['type' => 'event', 'id' => (int) $r['id'], 'title' => $r['title']]; }
    }
    $state['about'] = $about;

    if (!empty($_GET['with'])) {                       // "Contact owner", "Chat with an admin"...
        $with = load_user((int) $_GET['with']);
        if ($with === null || $with['id'] === $me['id']) {
            flash_set("You can't start a chat with that person.", 'error');
            redirect($base);
        }
        $cid = chat_find($me['id'], $with['id']);
        if ($cid !== null) {
            $extra = $about ? '&' . $about['type'] . '=' . $about['id'] : '';
            redirect($base . '?c=' . $cid . $extra);
        }
        $state['compose'] = ['to' => $with];
        return $state;
    }

    $cid = (int) ($_GET['c'] ?? 0);
    if ($cid > 0 && chat_member($cid, $me['id'])) {
        $state['open'] = $cid;
    } elseif ($cid === 0) {
        $first = chat_inbox($me['id'])[0] ?? null;
        $state['open'] = $first ? $first['id'] : null;
    }
    if ($state['open'] !== null) {
        chat_mark_read($state['open'], $me['id']);     // opening a chat = you have read it
    }
    return $state;
}
