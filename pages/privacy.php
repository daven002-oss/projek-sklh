<?php
// Privacy & Policy page (opened from the footer). Not in the header menu, so no underline.
require_once __DIR__ . '/../includes/init.php';
$pageTitle  = 'Privacy & Policy';
$activePage = '';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-title center">
    <h1>Privacy &amp; Policy</h1>
</div>

<section class="text-block">
    <h2>What we collect</h2>
    <p>When you visit or interact with VELA, we collect information to provide, improve, and secure our services. The types of information we collect include:</p>
    <ul>
        <li><strong>Account Details:</strong> When you create an account, we collect your name, email address, username, password, and any optional profile information you choose to add.</li>
        <li><strong>Messages and Communications:</strong> If you contact us directly, submit a form, or send messages through the platform, we collect the contents of those messages along with your contact details and any attachments you provide.</li>
        <li><strong>Usage and Technical Data:</strong> We automatically collect basic technical information when you browse VELA, such as your IP address, browser type, device information, pages visited, and the date and time of your visit.</li>
        <li><strong>Cookies and Preferences:</strong> We use cookies and similar technologies to remember your settings, keep you signed in, and understand how visitors use the site.</li>
    </ul>
</section>

<section class="text-block">
    <h2>How we use it</h2>
    <p>We do not sell your personal information. Access to your data is limited to:</p>
    <ul>
        <li><strong>Authorized VELA Team Members:</strong> Staff who need the information to provide support, maintain the platform, or manage operations.</li>
        <li><strong>Trusted Service Providers:</strong> Third-party partners (such as hosting, analytics, or email providers) who help us run VELA and are bound to keep your information confidential.</li>
        <li><strong>Other Users (When Applicable):</strong> Any profile details, posts, or messages you choose to share publicly or directly with other users on the platform.</li>
        <li><strong>Legal Authorities:</strong> When required by law, regulation, or valid legal request, or to protect the rights and safety of VELA and its users.</li>
    </ul>
</section>

<section class="text-block">
    <h2>Your choices</h2>
    <p>You have control over the personal information VELA holds about you. Depending on where you live, you may request to:</p>
    <ul>
        <li><strong>Access Your Information:</strong> Ask for a copy of the personal data we have collected about you.</li>
        <li><strong>Update or Correct Your Information:</strong> Edit inaccurate or outdated details directly in your account settings, or ask us to update them for you.</li>
        <li><strong>Delete Your Information:</strong> Request that we permanently delete your account and associated personal data, subject to any legal obligations that require us to retain certain records.</li>
    </ul>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
