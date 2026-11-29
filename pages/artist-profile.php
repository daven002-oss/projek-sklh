<?php
// Old address (artist-profile.php?id=ARTIST_ID). Every artist now has an account, so we send you to their profile.
require_once __DIR__ . '/../includes/init.php';
$url = artist_profile_url((int) ($_GET['id'] ?? 0));
redirect($url !== '' ? $url : 'users.php');
