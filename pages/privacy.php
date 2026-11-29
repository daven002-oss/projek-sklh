<?php
// Privacy & Policy page (opened from the footer). Not in the header menu, so no underline.
//
// This text describes what the code in this project really does. If you change a feature
// (for example add e-mail sending, analytics, password reset or "delete my account"),
// update the matching section here too, and the "Last updated" date.
require_once __DIR__ . '/../includes/init.php';
$pageTitle  = 'Privacy & Policy';
$activePage = '';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-title center">
    <h1>Privacy &amp; Policy</h1>
</div>

<section class="text-block">
    <p class="policy-updated">Last updated: 29 November 2026</p>
    <p>This page explains what <?= e($siteName) ?> Art Space stores about you, who can see it, and what you can do about it. We have tried to describe only what the website really does today.</p>
</section>

<section class="text-block">
    <h2>What we collect</h2>
    <p>When you use <?= e($siteName) ?>, the information we keep depends on what you do:</p>
    <ul>
        <li><strong>Account details:</strong> your username, email address, display name and password when you sign up. The password is stored only as a one-way hash, never as plain text. Every account also gets an artist profile with the same name as your display name.</li>
        <li><strong>Profile:</strong> your profile picture (if you upload one), your display name and username, the date you joined, and a profile visibility setting (Private or Public). A profile may also show a short title, bio and location if these have been set for the account.</li>
        <li><strong>Artworks you post:</strong> the picture file, title, medium, size, year and description. An admin reviews new artworks before they are published.</li>
        <li><strong>Events you post:</strong> the picture file, title, location, date, time, venue and description. An admin reviews new events before they are published.</li>
        <li><strong>Comments:</strong> the text of comments you write under artworks and showcases, with the date.</li>
        <li><strong>Likes, follows and scheduled events:</strong> the artworks and showcases you like (shown as Saved artworks), the users you follow, and the events you schedule.</li>
        <li><strong>Private messages:</strong> the messages you send and receive, when they were sent, whether they have been read, and which chats you chose to hide with Ignore. If you start a chat from an artwork or event, that artwork or event is attached to the message.</li>
        <li><strong>Reports:</strong> if you report an artwork, showcase, comment or account, we keep the reason, your details, the time, and a short copy of what was reported. Admins record the status of the report and an optional note.</li>
        <li><strong>Login session:</strong> a session cookie that keeps you logged in (see "Cookies and other technologies" below).</li>
    </ul>
    <p>The website's own code does not record your IP address, device or browser details, or which pages you visit, and it has no analytics or advertising tools. Whoever hosts the site may still keep ordinary server logs (see "Who can see your information").</p>
</section>

<section class="text-block">
    <h2>What other people can see</h2>
    <table class="policy-table">
        <thead><tr><th>Information</th><th>Who can see it</th></tr></thead>
        <tbody>
            <tr><td>Display name, username, profile picture, title, join date and number of followers</td><td>Everyone, including visitors who are not logged in. You appear on the Users page, in search results and on your public profile page, even if your profile is Private.</td></tr>
            <tr><td>Bio and location (if set)</td><td>Hidden from other visitors while your profile is Private (the default). Shown on your public profile when it is Public.</td></tr>
            <tr><td>Published artworks, events and the name shown with them</td><td>Everyone. Artworks show your artist name (your display name). Events show you as the publisher.</td></tr>
            <tr><td>Artworks and events waiting for review, or sent back as drafts</td><td>You and the admins. See "Uploaded pictures" below about the picture files.</td></tr>
            <tr><td>Comments</td><td>Everyone, with your display name and the date.</td></tr>
            <tr><td>Your likes, your scheduled events and who you follow</td><td>Only you. Other people only see the total number of followers of a profile, not who they are.</td></tr>
            <tr><td>Your email address</td><td>You and the admins (it appears in the admin Users list). It is not shown to other users.</td></tr>
            <tr><td>Your password</td><td>Nobody. Only a hash is stored, so admins can not read it.</td></tr>
            <tr><td>Private messages</td><td>You and the person you are chatting with. Admins can read the chats they are part of, for example when you message an admin from Contact Us. See "Private messages" below.</td></tr>
            <tr><td>Reports you send</td><td>The admins. The website does not tell the reported person who reported them.</td></tr>
        </tbody>
    </table>
</section>

<section class="text-block">
    <h2>How we use it</h2>
    <p>We use your information only to run the website:</p>
    <ul>
        <li>to create your account, log you in and show your profile;</li>
        <li>to show artworks, events and comments, and to credit them to you;</li>
        <li>to let you save artworks, follow users, schedule events and chat with other members and the admins;</li>
        <li>to let admins review new artworks and events before they go public;</li>
        <li>to let admins handle reports, remove content that breaks the rules, and warn or remove accounts when needed.</li>
    </ul>
    <p>We do not sell your personal information, and the website does not send marketing emails.</p>
</section>

<section class="text-block">
    <h2>Who can see your information</h2>
    <ul>
        <li><strong>Authorized <?= e($siteName) ?> admins:</strong> admins can open the admin pages, which list every account (username, email, join date), every artwork and event including those under review, and all reports. They can approve or remove content and delete accounts. Only the main admin can make someone an admin or delete another admin. An admin can read only the private chats they take part in through the website. People who run the server and the database can technically see everything stored in it.</li>
        <li><strong>Other users and visitors:</strong> whatever you choose to make public, as listed in the table above.</li>
        <li><strong>Hosting and fonts:</strong> the company or person hosting the website may keep standard server logs (such as IP address, time and the pages requested), and we do not control their settings from the website. The site's pages also load fonts from Google Fonts, so your browser contacts Google when you open a page. Google may receive your IP address and browser details when this happens.</li>
        <li><strong>Social media links:</strong> the icons in the footer take you to other websites. Their own privacy policies apply once you leave <?= e($siteName) ?>.</li>
        <li><strong>Legal requests:</strong> we may share information if the law requires it or to protect the safety of our users.</li>
    </ul>
</section>

<section class="text-block">
    <h2>Private messages</h2>
    <ul>
        <li>A chat is between exactly two people. The messages are stored in the website's database, so the website can show them to you and the other person.</li>
        <li>Messages are not end-to-end encrypted. They can be seen by the two people in the chat and, as described above, by people with access to the server and database.</li>
        <li>Ignore hides a chat from your own inbox only. It does not delete the messages and the other person can still see them. A new message from them brings the chat back.</li>
        <li>There is no button to delete a single message. A chat is removed when either account in it is deleted.</li>
        <li>If you tap Contact owner or Contact publisher, the artist or publisher can see the artwork or event you asked about.</li>
    </ul>
</section>

<section class="text-block">
    <h2>Uploaded pictures</h2>
    <ul>
        <li>Profile pictures, artworks and event pictures are saved as files on the website's server, with a random file name.</li>
        <li>The file for an artwork or event is saved as soon as you upload it, before an admin has approved it. Anyone who knows the exact address of that picture file could open it, even though the artwork or event is not listed on the website yet. Do not upload anything you are not prepared to have on the server.</li>
        <li>The same picture can not be uploaded twice. To check this, the website stores a fingerprint (SHA-256 hash) of each uploaded file.</li>
        <li>Only upload pictures you have the right to share. Published artworks are visible to everyone.</li>
    </ul>
</section>

<section class="text-block">
    <h2>Cookies and other technologies</h2>
    <p>The website sets one cookie: a session cookie that keeps you logged in and protects forms against forged requests. It is marked HttpOnly (page scripts can not read it) and SameSite=Lax. There are no advertising, analytics or tracking cookies. Fonts are loaded from Google Fonts, as described above.</p>
</section>

<section class="text-block">
    <h2>Your choices</h2>
    <p>You have control over the personal information <?= e($siteName) ?> holds about you. Depending on where you live, you may also have legal rights to access or delete it. Here is what you can do today:</p>
    <ul>
        <li><strong>Update your profile:</strong> use Edit profile to change your profile picture, display name and username. Changing your display name also changes the artist name shown on your artworks.</li>
        <li><strong>Profile visibility:</strong> switch between Private and Public on your profile page. Private hides your bio and location; it does not hide your name, username, picture or published posts.</li>
        <li><strong>Likes, follows and events:</strong> you can unlike, unfollow or unschedule at any time.</li>
        <li><strong>Posts:</strong> you can delete your own artworks and events from your profile. You can not edit a post after sending it, but you can delete it and post it again.</li>
        <li><strong>Comments, email and password:</strong> the website does not yet let you delete a comment, change your email address or change or reset your password yourself. Ask an admin through the Contact Us page.</li>
        <li><strong>Get a copy, correct something or delete your account:</strong> there is no automatic export or "delete my account" button yet. Use "Chat with an admin" on the Contact Us page and tell us what you need. An admin can delete your account.</li>
    </ul>
</section>

<section class="text-block">
    <h2>How long we keep it, and what deleting removes</h2>
    <p>We keep your information while your account exists. The website has no automatic clean-up, so nothing is deleted on a timer. When an admin deletes your account:</p>
    <ul>
        <li>your account, profile picture file, likes, follows, scheduled events and comments are deleted;</li>
        <li>the artworks and events you posted are deleted, with their picture files;</li>
        <li>every private chat you were part of is deleted, including the messages the other person sent;</li>
        <li>your artist profile is deleted, unless it is still attached to artworks in the main gallery, in which case it stays;</li>
        <li>reports you sent, or that were made about you, are kept for the admins' records. They are no longer linked to your account, but they can still contain the short copy of what was reported (for example your display name or part of a comment).</li>
    </ul>
    <p>We do not describe backups here because the website does not make any. If the people running the server make backups, those copies are outside the website's control.</p>
</section>

<section class="text-block">
    <h2>How we protect it</h2>
    <p>What the website does today:</p>
    <ul>
        <li>passwords are stored as one-way hashes;</li>
        <li>forms that change data carry a security token, and the server checks it;</li>
        <li>the server checks who you are before it lets you open or change something. Only admins can open the admin pages, and only the main admin can promote users or delete other admins;</li>
        <li>uploads are limited to JPG, PNG, WEBP and GIF pictures up to 5 MB;</li>
        <li>reports are limited to one per person per item, with hourly limits, to reduce abuse.</li>
    </ul>
    <p>No website is completely secure, and we can not promise that your information will never be accessed without permission. Whether your connection to the site is encrypted (HTTPS) depends on how it is hosted. There is no automatic limit on login attempts yet, so choose a password that is long and used nowhere else.</p>
</section>

<section class="text-block">
    <h2>Changes and questions</h2>
    <p>If we change how <?= e($siteName) ?> handles your information, we will update this page and its "Last updated" date. If you have a question about your information, use "Chat with an admin" on the <a href="contact.php"><u>Contact Us</u></a> page.</p>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
