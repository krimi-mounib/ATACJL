<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/functions.php';
$pageTitle='About ATACJL';
$pageDescription=setting('about_intro','A community-oriented association in Hammam Sousse, bringing culture, youth engagement and recreation together through participation.');
$history=setting('about_history','ATACJL brings people together through cultural animation, youth engagement and recreational activities in Hammam Sousse. Its story is shaped by the people, partnerships and initiatives built over time.');
if($history==='Tell the story of the organization here.')$history='ATACJL brings people together through cultural animation, youth engagement and recreational activities in Hammam Sousse. Its story is shaped by the people, partnerships and initiatives built over time.';
$mission=setting('about_mission','Build inclusive cultural, youth and recreational opportunities with the community.');
$values=setting('about_values','Culture, youth development, participation, inclusion and recreation.');
$aboutImage='';
try{$aboutImage=(string)(db()->query("SELECT featured_image FROM projects WHERE ".visibleSql('projects')." AND featured_image IS NOT NULL AND featured_image<>'' ORDER BY (status='active') DESC,id DESC LIMIT 1")->fetchColumn()?:'');}catch(Throwable $error){error_log('About feature image: '.$error->getMessage());}
$pageImage=$aboutImage;
require dirname(__DIR__).'/includes/header.php';
?>
<section class="journal-page journal-about-page">
  <div class="container journal-page-head">
    <p class="eyebrow"><?=e(setting('about_eyebrow','WHO WE ARE'))?> <span class="journal-head-rule"></span> ATACJL / 02</p>
    <h1><?=e(setting('site_full_name',APP_NAME))?></h1>
    <p class="journal-page-deck"><?=e(setting('about_intro','A community-oriented association in Hammam Sousse, bringing culture, youth engagement and recreation together through participation.'))?></p>
  </div>

  <div class="container about-opening">
    <div class="about-opening-copy">
      <span class="journal-index">01 / THE ASSOCIATION</span>
      <h2><?=e(setting('about_purpose_title','Creating space for people, ideas and shared experiences.'))?></h2>
      <p><?=nl2br(e(setting('about_purpose_text','ATACJL is a place to connect, contribute and take part in activities that strengthen community life.')))?></p>
      <a class="journal-text-action" href="<?=APP_URL?>/our-projects"><?=e(setting('about_cta_projects_link','Explore our projects'))?> <span aria-hidden="true">↗</span></a>
    </div>
    <figure class="about-opening-image">
      <?php if($aboutImage!==''):?><img src="<?=e($aboutImage)?>" alt="ATACJL project and community activity" loading="lazy" width="1200" height="800" decoding="async"><?php else:?><div class="journal-photo-placeholder"><span>ATACJL</span><small>Culture · Youth · Community</small></div><?php endif;?>
      <figcaption><span>ATACJL / HAMMAM SOUSSE</span><span><?=e(setting('site_tagline','Culture · Youth · Community'))?></span></figcaption>
    </figure>
  </div>

  <section class="about-story-band">
    <div class="container about-story-grid">
      <div><p class="eyebrow">02 / <?=e(setting('about_story_title','OUR STORY'))?></p><h2><?=e(setting('about_story_heading','A story shaped by people and participation.'))?></h2></div>
      <div class="about-story-copy"><p><?=nl2br(e($history))?></p><p class="about-location-note"><span aria-hidden="true">✳</span> <?=e(setting('footer_location','Hammam Sousse · Sousse · Tunisia'))?></p></div>
    </div>
  </section>

  <section class="container about-practice-section">
    <div class="about-section-intro"><p class="eyebrow">03 / WHAT GUIDES US</p><h2><?=e(setting('about_mission_title','Our mission, in practice.'))?></h2><p><?=e($mission)?></p></div>
    <div class="about-principle-list">
      <article class="about-principle"><span>01</span><div><h3><?=e(setting('about_value_one_title','Culture & creativity'))?></h3><p><?=e(setting('about_value_one_text','Making room for expression, discovery and exchange.'))?></p></div></article>
      <article class="about-principle"><span>02</span><div><h3><?=e(setting('about_value_two_title','Youth & initiative'))?></h3><p><?=e(setting('about_value_two_text','Supporting young people as they shape ideas and lead activities.'))?></p></div></article>
      <article class="about-principle"><span>03</span><div><h3><?=e(setting('about_value_three_title','Participation & inclusion'))?></h3><p><?=e($values)?></p></div></article>
    </div>
  </section>

  <section class="container about-closing">
    <div><p class="eyebrow">04 / TAKE PART</p><h2><?=e(setting('about_cta_title','Interested in what we do?'))?></h2><p><?=e(setting('about_cta_text','Explore current projects or speak with the association about joining in.'))?></p></div>
    <div class="journal-action-stack"><a class="journal-button journal-button-red" href="<?=APP_URL?>/become-a-member"><?=e(setting('about_cta_member_link','Become a member'))?> <span>↗</span></a><a class="journal-text-action" href="<?=APP_URL?>/contact-us"><?=e(setting('about_cta_contact_link','Contact ATACJL'))?> <span>↗</span></a></div>
  </section>
</section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
