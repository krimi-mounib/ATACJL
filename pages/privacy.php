<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
$pageTitle = 'Privacy Policy';
$pageDescription = 'How ATACJL collects, uses and protects personal data on this website, and the choices you have.';
$contactEmail = trim(setting('email', 'contact@atacjl.tn'));
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="section"><div class="container"><article class="legal-prose">
  <p class="eyebrow">Legal</p>
  <h1>Privacy Policy</h1>
  <p class="legal-updated">Last updated: 5 November 2026</p>
  <p>ATACJL (Association Tunisienne d’Animation Culturelle, Jeunesse et Loisirs, Hammam Sousse) respects your privacy. This page explains what this website collects, why, and the choices you have.</p>

  <h2>What we collect</h2>
  <ul>
    <li><strong>Account details</strong> — name, username, email address and a securely hashed password when you create an account. Optional profile details (occupation, short bio, photo) if you add them.</li>
    <li><strong>Forms you send us</strong> — contact messages, membership applications, volunteer applications, event registrations, comments and likes.</li>
    <li><strong>Technical data</strong> — a hashed, non-reversible connection fingerprint used only to limit spam and repeated sign-in attempts.</li>
  </ul>

  <h2>Why we use it</h2>
  <p>To run your account, answer your messages, process membership and volunteering requests, manage events, keep the site secure, and prevent abuse. We do not sell your data and we do not use advertising or analytics trackers.</p>

  <h2>Cookies and local storage</h2>
  <p>The site sets one essential session cookie so you can stay signed in and so forms are protected against forgery. Your light/dark theme choice is stored in your browser’s local storage. Neither is used for tracking.</p>

  <h2>Services that handle data for us</h2>
  <ul>
    <li><strong>Image hosting (ImgBB)</strong> — photographs uploaded to the gallery and content are stored on ImgBB and are publicly viewable once published.</li>
    <li><strong>Embedded map</strong> — if a map is shown on the Contact page, loading it contacts the map provider.</li>
    <li><strong>Email delivery</strong> — password-reset and notification emails are sent through the mail service configured for the site.</li>
  </ul>

  <h2>What is public</h2>
  <p>Comments you post under news, projects or events show your name. Photographs in the gallery are visible to everyone. Your email address and other account details are visible only to ATACJL administrators.</p>

  <h2>Your choices</h2>
  <p>You can ask to see, correct or delete the personal data we hold about you, or ask us to remove a photograph or comment, by writing to <a href="mailto:<?=e($contactEmail)?>"><?=e($contactEmail)?></a>. We will answer within a reasonable time.</p>

  <h2>Retention</h2>
  <p>We keep account and form data while it is needed for the association’s activities, then delete or anonymise it. Security connection fingerprints are deleted automatically after a short period.</p>

  <h2>Changes</h2>
  <p>If this policy changes, the date above will be updated.</p>
</article></div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
