<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
$pageTitle = 'Terms of Use';
$pageDescription = 'The terms of use for the ATACJL website: accounts, respectful content, photographs and intellectual property.';
$contactEmail = trim(setting('email', 'contact@atacjl.tn'));
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="section"><div class="container"><article class="legal-prose">
  <p class="eyebrow">Legal</p>
  <h1>Terms of Use</h1>
  <p class="legal-updated">Last updated: 5 November 2026</p>
  <p>By using this website you agree to these terms. They are short on purpose.</p>

  <h2>Using the site</h2>
  <p>You may browse the public pages freely. Some features (comments, likes, event registration, the member area) need an account, which an ATACJL administrator may need to verify before it is fully active.</p>

  <h2>Your account</h2>
  <p>Keep your password private and give us accurate details. You are responsible for activity under your account. We may suspend accounts that are abused or used to harm others.</p>

  <h2>Respectful content</h2>
  <p>Comments and messages must be respectful and lawful. Do not post hateful, abusive, misleading or private content about others, and do not upload material you do not have the right to share. We may hide or delete content that breaks these rules.</p>

  <h2>Photographs and media</h2>
  <p>Photographs published by ATACJL show association activities. If you appear in a photograph and would like it removed, write to us and we will act promptly.</p>

  <h2>Intellectual property</h2>
  <p>Texts, logos and photographs on this site belong to ATACJL or its contributors. Please ask before reusing them outside normal sharing of links.</p>

  <h2>No guarantees</h2>
  <p>We do our best to keep the site accurate and available, but it is provided “as is”. Event details can change; please check with us before travelling.</p>

  <h2>Contact</h2>
  <p>Questions about these terms: <a href="mailto:<?=e($contactEmail)?>"><?=e($contactEmail)?></a>. See also our <a href="<?=APP_URL?>/privacy">Privacy Policy</a>.</p>
</article></div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
