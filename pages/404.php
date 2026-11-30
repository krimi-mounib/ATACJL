<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
http_response_code(404);
$pageTitle = 'Page not found';
$pageDescription = 'The page you were looking for could not be found. Explore ATACJL projects, news, events and the gallery.';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="section"><div class="container empty-state">
  <span aria-hidden="true" class="empty-icon">⌁</span>
  <h1>We couldn’t find that page</h1>
  <p>The address may be mistyped, or the page may have moved. Try one of these instead:</p>
  <p class="empty-actions">
    <a class="btn primary" href="<?=APP_URL?>/welcome">Go to the home page</a>
    <a class="btn" href="<?=APP_URL?>/our-projects">Our projects</a>
    <a class="btn" href="<?=APP_URL?>/upcoming-events">Upcoming events</a>
    <a class="btn" href="<?=APP_URL?>/contact-us">Contact us</a>
  </p>
</div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
