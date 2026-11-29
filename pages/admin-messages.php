<?php
/* Admin Space - Messages: the admin's own private chats (same chats as pages/messages.php). */
require_once __DIR__ . '/../includes/init.php';
if (!is_admin()) {
    redirect(is_logged_in() ? 'user-profile.php' : 'login.php');
}
$chatBase  = 'admin-messages.php';
$chatState = chat_controller($chatBase);

$pageTitle   = 'Messages';
$adminActive = 'messages';
require __DIR__ . '/../includes/admin_top.php';
require __DIR__ . '/../includes/chat_view.php';
require __DIR__ . '/../includes/admin_bottom.php';
