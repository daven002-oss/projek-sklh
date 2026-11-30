<?php
/*
 * VELA - small helper functions used by every page.
 */

// Safely print text inside HTML.
function e($text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Find one item (artwork, artist, event, showcase) in an array by its 'id'.
function find_by_id(array $items, $id): ?array
{
    foreach ($items as $item) {
        if ((int) $item['id'] === (int) $id) {
            return $item;
        }
    }
    return null;
}

// Show a picture if the file exists, otherwise a grey placeholder box.
// $src is relative to the project root, e.g. 'images/artworks/art1.jpg'
function render_image(string $src, string $alt = 'Image'): string
{
    $file = dirname(__DIR__) . '/' . ltrim($src, '/');
    if ($src !== '' && is_file($file)) {
        return '<img src="../' . e(ltrim($src, '/')) . '" alt="' . e($alt) . '">';
    }
    return '<div class="placeholder" role="img" aria-label="' . e($alt) . '"><span>' . e($alt) . '</span></div>';
}

// Card used on the New page, search results and artist profiles.
function art_card(array $art, ?bool $liked = null): void
{
    $liked = $liked ?? is_saved('artwork', (int) $art['id']); ?>
    <article class="art-card">
        <a class="art-link" href="artwork-detail.php?id=<?= (int) $art['id'] ?>">
            <div class="media r-53"><?= render_image($art['image'], $art['title']) ?></div>
            <div class="art-meta">
                <strong><?= e($art['title']) ?></strong>
                <span>By : <?= e($art['artist']) ?></span>
            </div>
        </a>
        <button class="heart<?= $liked ? ' liked' : '' ?>" type="button" data-like="artwork" data-id="<?= (int) $art['id'] ?>" aria-pressed="<?= $liked ? 'true' : 'false' ?>" aria-label="Save <?= e($art['title']) ?>"><?= $liked ? '&#9829;' : '&#9825;' ?></button>
    </article>
<?php }

// Card used on the Artwork showcase page.
function showcase_card(array $show, ?bool $liked = null): void
{
    $liked = $liked ?? is_saved('showcase', (int) $show['id']); ?>
    <article class="art-card">
        <a class="art-link" href="showcase-detail.php?id=<?= (int) $show['id'] ?>">
            <div class="media r-53"><?= render_image($show['image'], $show['title']) ?></div>
            <div class="art-meta">
                <strong><?= e($show['title']) ?></strong>
                <span>By : <?= e($show['by']) ?></span>
            </div>
        </a>
        <button class="heart<?= $liked ? ' liked' : '' ?>" type="button" data-like="showcase" data-id="<?= (int) $show['id'] ?>" aria-pressed="<?= $liked ? 'true' : 'false' ?>" aria-label="Save <?= e($show['title']) ?>"><?= $liked ? '&#9829;' : '&#9825;' ?></button>
    </article>
<?php }

// Small card used in the home page scroller.
function mini_card(array $art, bool $hidden = false): void
{ ?>
    <a class="mini-card" href="artwork-detail.php?id=<?= (int) $art['id'] ?>"<?= $hidden ? ' aria-hidden="true" tabindex="-1"' : '' ?>>
        <div class="media r-34"><?= render_image($art['image'], $art['title']) ?></div>
        <strong><?= e($art['title']) ?></strong>
        <span>By : <?= e($art['artist']) ?></span>
    </a>
<?php }

// A person's profile picture for small round buttons: their photo, or their initials if they have none.
function avatar_html(array $user): string
{
    $src  = (string) ($user['avatar'] ?? '');
    $file = dirname(__DIR__) . '/' . ltrim($src, '/');
    if ($src !== '' && is_file($file)) {
        return '<img src="../' . e(ltrim($src, '/')) . '" alt="">';
    }
    $initials = '';
    foreach (array_slice(preg_split('/\s+/', trim($user['name'])), 0, 2) as $word) {
        $initials .= strtoupper(substr($word, 0, 1));
    }
    return '<span class="avatar-initials" aria-hidden="true">' . e($initials) . '</span>';
}

// ---------- What the logged-in person saved ----------
// $type: 'artwork' (liked), 'showcase' (liked), 'artist' (followed), 'event' (scheduled)
function is_saved(string $type, int $id): bool
{
    $user = current_user();
    if ($user === null) {
        return false;
    }
    $key = ['artwork' => 'saved', 'showcase' => 'saved_showcases', 'artist' => 'following', 'event' => 'scheduled'][$type] ?? null;
    return $key !== null && in_array($id, $user[$key], true);
}

// Pick items out of a list (artworks, artists...) in the order of $ids.
function pick_by_ids(array $items, array $ids): array
{
    $out = [];
    foreach ($ids as $id) {
        $item = find_by_id($items, $id);
        if ($item !== null) {
            $out[] = $item;
        }
    }
    return $out;
}

// ---------- Comments (under an artwork or a showcase) ----------
// $type: 'artwork' or 'showcase'
function get_comments(string $type, int $id): array
{
    $column = $type === 'showcase' ? 'showcase_id' : 'artwork_id';
    $stmt = db()->prepare(
        "SELECT c.id, c.user_id, u.display_name AS name, c.created_at, c.body
           FROM comments c JOIN users u ON u.id = c.user_id
          WHERE c.$column = ?
          ORDER BY c.created_at, c.id"
    );
    $stmt->execute([$id]);
    $out = [];
    foreach ($stmt->fetchAll() as $r) {
        $out[] = ['id' => (int) $r['id'], 'user_id' => (int) $r['user_id'], 'name' => $r['name'], 'date' => date('M j, Y', strtotime($r['created_at'])), 'text' => $r['body']];
    }
    return $out;
}

// Call this near the top of a page that shows comments. If a comment was just posted,
// it saves it and reloads the page (so refreshing does not post it twice).
function handle_comment_post(string $type, int $id): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['comment'])) {
        return;
    }
    $user = current_user();
    $body = trim((string) $_POST['comment']);
    if ($user !== null && csrf_valid($_POST['csrf'] ?? null) && $body !== '' && mb_strlen($body) <= 1000) {
        $column = $type === 'showcase' ? 'showcase_id' : 'artwork_id';
        $stmt = db()->prepare("INSERT INTO comments (user_id, $column, body) VALUES (?, ?, ?)");
        try {
            $stmt->execute([$user['id'], $id, $body]);
        } catch (PDOException $e) {
            // the artwork/showcase does not exist: ignore
        }
    }
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '#') . '#comments-title');
    exit;
}

// ---------- One-time messages shown after a form (saved, error...) ----------
function flash_set(string $message, string $kind = 'ok'): void
{
    $_SESSION['flash'] = ['message' => $message, 'kind' => $kind];
}

// Returns the message once, then forgets it.
function flash_html(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return '<p class="notice ' . ($f['kind'] === 'error' ? 'error' : 'success') . '" role="status">' . e($f['message']) . '</p>';
}

// "2h ago", "3d ago"...
function time_ago(string $datetime): string
{
    $diff = max(0, time() - strtotime($datetime));
    if ($diff < 3600)  { return max(1, (int) ($diff / 60)) . 'm ago'; }
    if ($diff < 86400) { return (int) ($diff / 3600) . 'h ago'; }
    return (int) ($diff / 86400) . 'd ago';
}

// Artwork status (artworks.status) as words, and its CSS class.
function status_label(string $status): string
{
    return ['published' => 'Published', 'in_review' => 'In review', 'draft' => 'Draft'][$status] ?? $status;
}

/*
 * Deletes an artwork (and its likes, comments, picture row and uploaded file).
 * Returns false if it does not exist.
 */
function delete_artwork(int $id): bool
{
    $pdo = db();
    $pic = $pdo->prepare("SELECT path FROM pictures WHERE owner_type = 'artwork' AND owner_id = ?");
    $pic->execute([$id]);
    $path = $pic->fetchColumn();

    $del = $pdo->prepare('DELETE FROM artworks WHERE id = ?');
    $del->execute([$id]);
    if ($del->rowCount() === 0) {
        return false;
    }
    delete_uploaded_file($path ?: null);     // the trigger already removed the `pictures` row
    return true;
}

// Sends the browser to a page and stops.
function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}



// ---------- Users and their artist profiles ----------
// Every account has its own artist profile (users.artist_id). These two helpers connect the two.
function artist_user_id(int $artistId): ?int
{
    static $map = null;
    if ($map === null) {
        $map = [];
        foreach (db()->query('SELECT artist_id, id FROM users WHERE artist_id IS NOT NULL')->fetchAll(PDO::FETCH_NUM) as [$a, $u]) {
            $map[(int) $a] = (int) $u;
        }
    }
    return $map[$artistId] ?? null;
}

// Link to the public profile of whoever is behind an artist profile ('' if that artist has no account).
function artist_profile_url(int $artistId): string
{
    $uid = artist_user_id($artistId);
    return $uid === null ? '' : 'profile.php?id=' . $uid;
}

// "By : name" with a link to their profile when they have an account.
function artist_link(int $artistId, string $name): string
{
    $url = artist_profile_url($artistId);
    return $url === '' ? e($name) : '<a href="' . e($url) . '">' . e($name) . '</a>';
}

// Makes a new artist profile for a person (used when an account is created). Returns the artist id.
function create_artist_for(PDO $pdo, string $name): int
{
    $pdo->prepare('INSERT INTO artists (name, joined_on, is_featured) VALUES (?, CURDATE(), 0)')->execute([$name]);
    return (int) $pdo->lastInsertId();
}

// Is this name already used by an artist (other than $exceptArtistId)? Artist names are UNIQUE.
function artist_name_taken(string $name, ?int $exceptArtistId = null): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM artists WHERE name = ? AND id <> ?');
    $stmt->execute([$name, $exceptArtistId ?? 0]);
    return (bool) $stmt->fetchColumn();
}

/*
 * Users for lists (Users page, search, Following). Each row:
 * id, username, name, title, joined, followers, is_admin, visibility, photo (their own picture, or their artist photo).
 * $where is extra SQL (using the alias u) and $args its values.
 */
function load_users(string $where = '', array $args = [], string $order = 'u.created_at, u.id'): array
{
    $stmt = db()->prepare(
        "SELECT u.id, u.username, u.display_name, u.title, u.created_at, u.is_admin, u.profile_visibility, u.artist_id,
                COALESCE(u.avatar_path, prof.path, thumb.path) AS photo,
                (SELECT COUNT(*) FROM artist_follows f WHERE f.artist_id = u.artist_id) AS followers
           FROM users u
           LEFT JOIN pictures prof  ON prof.owner_type  = 'artist_profile' AND prof.owner_id  = u.artist_id
           LEFT JOIN pictures thumb ON thumb.owner_type = 'artist_thumb'   AND thumb.owner_id = u.artist_id
          $where
          ORDER BY $order"
    );
    $stmt->execute($args);
    $out = [];
    foreach ($stmt->fetchAll() as $r) {
        $out[] = [
            'id'         => (int) $r['id'],
            'username'   => $r['username'],
            'name'       => $r['display_name'],
            'title'      => $r['title'],
            'joined'     => date('d/m/Y', strtotime($r['created_at'])),
            'followers'  => (int) $r['followers'],
            'is_admin'   => (bool) $r['is_admin'],
            'visibility' => $r['profile_visibility'],
            'artist_id'  => $r['artist_id'] === null ? null : (int) $r['artist_id'],
            'avatar'     => (string) $r['photo'],
        ];
    }
    return $out;
}

// One row of load_users() by user id, or null.
function load_user(int $id): ?array
{
    return load_users('WHERE u.id = ?', [$id])[0] ?? null;
}

// The users behind a list of artist ids (the Following tab), in the same order as $artistIds.
function users_for_artists(array $artistIds): array
{
    if (!$artistIds) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($artistIds), '?'));
    $byArtist = [];
    foreach (load_users("WHERE u.artist_id IN ($marks)", array_values($artistIds)) as $u) {
        $byArtist[$u['artist_id']] = $u;
    }
    $out = [];
    foreach ($artistIds as $aid) {
        if (isset($byArtist[$aid])) {
            $out[] = $byArtist[$aid];
        }
    }
    return $out;
}

// Escapes % and _ so a search word is matched literally in LIKE.
function like_term(string $q): string
{
    return '%' . addcslashes($q, '%_\\') . '%';
}

/*
 * Deletes an event (its saved-schedule rows, picture row and uploaded file). False if it does not exist.
 */
function delete_event(int $id): bool
{
    $pdo = db();
    $pic = $pdo->prepare("SELECT path FROM pictures WHERE owner_type = 'event' AND owner_id = ?");
    $pic->execute([$id]);
    $path = $pic->fetchColumn();
    $del = $pdo->prepare('DELETE FROM events WHERE id = ?');
    $del->execute([$id]);
    if ($del->rowCount() === 0) {
        return false;
    }
    delete_uploaded_file($path ?: null);
    return true;
}

/*
 * Deletes a user account together with what only they owned: the artworks and events they posted,
 * their uploaded picture, their chats, likes, follows and comments. Their artist profile is removed
 * too unless it still has gallery artworks / showcases (an artist with works can't be deleted).
 */
function delete_user_account(int $id): bool
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT avatar_path, artist_id FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        return false;
    }
    foreach ($pdo->query('SELECT id FROM artworks WHERE submitted_by = ' . $id)->fetchAll(PDO::FETCH_COLUMN) as $artworkId) {
        delete_artwork((int) $artworkId);
    }
    foreach ($pdo->query('SELECT id FROM events WHERE submitted_by = ' . $id)->fetchAll(PDO::FETCH_COLUMN) as $eventId) {
        delete_event((int) $eventId);
    }
    $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    delete_uploaded_file($row['avatar_path']);
    if ($row['artist_id'] !== null) {
        try {
            $pdo->prepare('DELETE FROM artists WHERE id = ?')->execute([$row['artist_id']]);
        } catch (PDOException $e) {
            // the artist still has gallery artworks or showcases: keep the artist profile
        }
    }
    return true;
}
