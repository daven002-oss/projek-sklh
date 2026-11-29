<?php
/*
 * Messages - your private chats (opened from "Messages" on your profile, from "Contact owner",
 * and from "Chat with an admin" on the Contact Us page).
 *   messages.php?c=5            opens chat #5
 *   messages.php?with=3         opens (or starts) the chat with user #3
 *   messages.php?with=3&artwork=8   ... about artwork #8
 */
require_once __DIR__ . '/../includes/init.php';

$chatBase  = 'messages.php';
$chatState = chat_controller($chatBase);      // sends/ignores, or works out what to show

$pageTitle  = 'Messages';
$activePage = '';
require __DIR__ . '/../includes/header.php';
echo flash_html();
require __DIR__ . '/../includes/chat_view.php';
require __DIR__ . '/../includes/footer.php';
