<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/functions.php';
$pdo = db();

// Keep the homepage data-driven: no placeholder people, events or project claims.
$statsRow = $pdo->query("\n    SELECT\n      (SELECT COUNT(*) FROM users WHERE role='member' AND is_active=1 AND is_banned=0) AS members,\n      (SELECT COUNT(*) FROM projects WHERE " . visibleSql('projects') . ") AS projects,\n      (SELECT COUNT(*) FROM events WHERE event_date >= CURDATE() AND is_published=1) AS events,\n      (SELECT COUNT(*) FROM news WHERE is_published=1 AND published_at <= NOW()) AS news\n")->fetch() ?: [];
$stats = [
    'members' => (int)($statsRow['members'] ?? 0),
    'projects' => (int)($statsRow['projects'] ?? 0),
    'events' => (int)($statsRow['events'] ?? 0),
    'news' => (int)($statsRow['news'] ?? 0),
];

$projects = $pdo->query('SELECT * FROM projects WHERE ' . visibleSql('projects') . ' ORDER BY (status="active") DESC, id DESC LIMIT 4')->fetchAll();
$news = $pdo->query('SELECT * FROM news WHERE is_published=1 AND published_at<=NOW() ORDER BY published_at DESC LIMIT 3')->fetchAll();
$events = $pdo->query('SELECT * FROM events WHERE is_published=1 AND event_date>=CURDATE() ORDER BY event_date ASC,event_time ASC LIMIT 3')->fetchAll();
$galleryItems = $pdo->query('SELECT i.*,a.title AS album_title FROM gallery_items i LEFT JOIN gallery_albums a ON a.id=i.album_id ORDER BY i.uploaded_at DESC LIMIT 5')->fetchAll();

$featuredProject = $projects[0] ?? null;
$moreProjects = array_slice($projects, 1);
$featuredNews = $news[0] ?? null;
$moreNews = array_slice($news, 1);
$featuredEvent = $events[0] ?? null;
$moreEvents = array_slice($events, 1);

// Use the association group photograph as the primary welcome image.
// The local asset is preferred. The original ImgBB URL is only a last-resort
// browser fallback if the locally hosted copy is missing from the server.
$heroImage = APP_URL.'/assets/images/atacjl-grp.jpg';
$heroFallbackImage = 'https://i.ibb.co/JwFK3r6b/dc922e86-02f3-4384-be46-ceae3b3d1c67.jpg';

// Responsive copies (atacjl-grp-640.jpg, -1280.jpg, -1920.jpg) are created by scripts/make-image-variants.php.
// When at least two exist the browser picks the sharpest one for the screen (including high-DPI phones),
// so the photo is never stretched beyond its real resolution. Without them the single file is used as before.
$heroSrcsetParts = [];
foreach ([640, 1280, 1920] as $heroWidth) {
    if (is_file(dirname(__DIR__) . '/assets/images/atacjl-grp-' . $heroWidth . '.jpg')) {
        $heroSrcsetParts[] = APP_URL . '/assets/images/atacjl-grp-' . $heroWidth . '.jpg ' . $heroWidth . 'w';
    }
}
$heroSrcset = count($heroSrcsetParts) >= 2 ? implode(', ', $heroSrcsetParts) : '';

$homeWelcome = setting('home_welcome', 'Culture, youth and community in action.');
$homeIntro = setting('home_intro', 'Discover the projects, cultural activities and community initiatives bringing people together through ATACJL.');
$pageTitle = 'Welcome to ATACJL';
$pageDescription = $homeIntro;
$pageImage = $heroImage;

$copy = [
    'en' => [
        'hero_kicker'=>'Hammam Sousse · Tunisia', 'intro_kicker'=>'A place to take part',
        'intro_title'=>'Community is not something we watch. It is something we make.',
        'intro_text'=>'ATACJL brings people, ideas and experiences into the same room. The work is cultural, social and practical — shaped by the people who choose to get involved.',
        'pillar_one'=>'Culture & creativity', 'pillar_one_text'=>'Make space for expression, discovery and exchange.',
        'pillar_two'=>'Youth & initiative', 'pillar_two_text'=>'Give ideas room to grow and people a way to lead.',
        'pillar_three'=>'Shared experience', 'pillar_three_text'=>'Build connections through doing things together.',
        'work_kicker'=>'The work, up close', 'work_title'=>'Projects with people at their centre.',
        'work_text'=>'A look at the initiatives shaped by the association and its community.',
        'feature_label'=>'In focus', 'project_empty'=>'The next project story is taking shape.',
        'project_empty_text'=>'When a project is published, its story and photographs will find a place here.',
        'more_projects'=>'More projects', 'project_link'=>'Explore the project',
        'stories_kicker'=>'Notes from the community', 'stories_title'=>'Stories worth spending time with.',
        'stories_text'=>'Updates, moments and ideas from the life of ATACJL.', 'read_story'=>'Read the story',
        'news_empty'=>'New stories will appear here.', 'news_empty_text'=>'Check back for news and updates from the association.',
        'events_kicker'=>'On the calendar', 'events_title'=>'A reason to come together.',
        'events_text'=>'Workshops, gatherings and activities open to the community.',
        'next_up'=>'Next up', 'event_details'=>'Event details', 'all_events'=>'All events',
        'events_empty'=>'Nothing scheduled just now.', 'events_empty_text'=>'New activities will be listed here when dates are confirmed.',
        'gallery_kicker'=>'A view of the people and places', 'gallery_title'=>'Small moments. Shared memories.',
        'gallery_text'=>'A growing collection of activities and encounters from the association.',
        'view_gallery'=>'Visit the gallery', 'gallery_empty'=>'The photo archive is being built.',
        'join_kicker'=>'There is room for you here', 'join_title'=>'Bring an idea. Bring your energy. Be part of it.',
        'join_text'=>'Whether you want to join, volunteer or simply learn more, the first step is a conversation.',
        'join_button'=>'Become a member', 'contact_button'=>'Start a conversation',
        'date_tba'=>'Date to be announced', 'location_tba'=>'Location to be announced',
        'photo'=>'Photo', 'photos'=>'Photos', 'published'=>'Published',
    ],
];
$j = static fn(string $key): string => $copy['en'][$key] ?? $key;
$monthNames = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$month = static fn(string $date): string => $monthNames[(int)date('n', strtotime($date))-1] ?? date('M', strtotime($date));
$galleryCaption = static fn(array $item): string => function_exists('localGalleryCaption') ? localGalleryCaption($item) : (string)($item['caption_en'] ?? '');

require dirname(__DIR__).'/includes/header.php';
?>
<!-- Classic hero (shown when data-style="classic") -->
<section class="journal-hero hero-scroll-scene<?= $heroImage !== '' ? ' has-hero-photo' : ' no-hero-photo' ?>" data-scroll-hero aria-label="ATACJL welcome">
  <div data-hero-sticky class="hero-scroll-sticky">
    <div aria-hidden="true" class="hero-photo-backdrop">
      <img class="hero-photo-image" src="<?=e($heroImage)?>"<?= $heroSrcset !== '' ? ' srcset="'.e($heroSrcset).'" sizes="100vw"' : '' ?><?= $heroFallbackImage !== '' ? ' data-fallback-src="'.e($heroFallbackImage).'"' : '' ?> alt="" fetchpriority="high" decoding="async" width="640" height="480" loading="eager">
      <span class="hero-photo-wash"></span>
      <span class="journal-hero-grain"></span>
    </div>
    <div class="container journal-hero-inner">
      <div class="journal-hero-copy hero-scroll-copy">
        <p class="journal-overline"><span class="journal-overline-mark"></span><?=e($j('hero_kicker'))?></p>
        <p class="hero-welcome-label"><?=e($t('welcome_to'))?></p>
        <h1 class="journal-hero-title"><?=e($homeWelcome)?></h1>
        <p class="journal-hero-lead"><?=e($homeIntro)?></p>
        <div class="journal-hero-actions">
          <a class="journal-button journal-button-light" href="<?=APP_URL?>/our-projects"><?=e(setting('home_cta_primary','Explore our projects'))?> <span aria-hidden="true">↗</span></a>
          <a class="journal-text-link" href="<?=APP_URL?>/volunteer"><?=e(setting('home_cta_secondary','Get involved'))?> <span aria-hidden="true">→</span></a>
        </div>
        <div class="journal-hero-footnote"><span>ATACJL</span><i aria-hidden="true"></i><span><?=e(setting('site_tagline','Culture · Youth · Community'))?></span></div>
      </div>
      <aside class="journal-hero-aside">
        <span class="journal-aside-index">01 / 03</span>
        <div class="journal-aside-rule"></div>
        <p><?=e(setting('home_hero_note_one_title','Culture & creativity'))?></p>
        <p><?=e(setting('home_hero_note_two_title','Youth & participation'))?></p>
        <span class="journal-aside-location">Sousse · Tunisia</span>
      </aside>
    </div>
    <a href="#journal-introduction" aria-label="Scroll to explore ATACJL" class="hero-scroll-cue journal-scroll-cue"><span></span><small><?=e($t('scroll_to_explore'))?></small></a>
  </div>
</section>

<!-- Cartoon hero (shown when data-style="cartoon") -->
<?php
// Highlight the last word of the welcome headline with a hand-drawn underline (pure CSS).
$welcomeWords = preg_split('/\s+/u', trim((string)$homeWelcome)) ?: [];
$welcomeLast = (string)array_pop($welcomeWords);
$welcomeHead = implode(' ', $welcomeWords);
$tickerWords = array_values(array_filter(array_map('trim', preg_split('/[·•|,]+/u', (string)setting('site_tagline','Culture · Youth · Community')) ?: [])));
if (!$tickerWords) $tickerWords = ['Culture', 'Youth', 'Community'];
?>
<section class="yh-hero<?= $heroImage !== '' ? ' has-hero-photo' : ' no-hero-photo' ?>" data-scroll-hero aria-label="ATACJL welcome">
  <div class="container yh-hero-grid">
    <div class="yh-hero-copy">
      <p class="yh-sticker"><?=e($j('hero_kicker'))?></p>
      <h1 class="yh-hero-title"><?= $welcomeHead !== '' ? e($welcomeHead).' ' : '' ?><span class="yh-mark"><?=e($welcomeLast)?></span></h1>
      <p class="yh-hero-lead"><?=e($homeIntro)?></p>
      <div class="yh-actions">
        <a class="yh-btn yh-btn-coral" href="<?=APP_URL?>/our-projects"><?=e(setting('home_cta_primary','Explore our projects'))?> <span aria-hidden="true">↗</span></a>
        <a class="yh-btn yh-btn-ghost" href="<?=APP_URL?>/volunteer"><?=e(setting('home_cta_secondary','Get involved'))?></a>
      </div>
    </div>
    <div class="yh-hero-art">
      <figure class="yh-photo">
        <img class="hero-photo-image" src="<?=e($heroImage)?>"<?= $heroSrcset !== '' ? ' srcset="'.e($heroSrcset).'" sizes="(max-width: 900px) 92vw, 560px"' : '' ?><?= $heroFallbackImage !== '' ? ' data-fallback-src="'.e($heroFallbackImage).'"' : '' ?> alt="Members of ATACJL together" decoding="async" width="640" height="480" loading="lazy">
      </figure>
      <span class="yh-badge yh-badge-a"><?=e(setting('home_hero_note_one_title','Culture & creativity'))?></span>
      <span class="yh-badge yh-badge-b"><?=e(setting('home_hero_note_two_title','Youth & participation'))?></span>
      <span class="yh-sun" aria-hidden="true"></span>
    </div>
  </div>
  <div class="yh-ticker" aria-hidden="true"><div class="yh-ticker-track"><?php for ($tickerRound = 0; $tickerRound < 6; $tickerRound++): foreach ($tickerWords as $tickerWord): ?><span><?=e($tickerWord)?></span><i>✺</i><?php endforeach; endfor; ?></div></div>
</section>

<section aria-label="ATACJL at a glance" class="journal-stats">
  <div class="container journal-stats-inner">
    <div class="journal-stats-label"><span class="journal-section-index">ATACJL / 01</span><span><?=e($j('intro_kicker'))?></span></div>
    <div class="journal-stat"><strong><?=number_format($stats['members'])?></strong><span><?=e(setting('home_stats_label_members','Active members'))?></span></div>
    <div class="journal-stat"><strong><?=number_format($stats['projects'])?></strong><span><?=e(setting('home_stats_label_projects','Projects'))?></span></div>
    <div class="journal-stat"><strong><?=number_format($stats['events'])?></strong><span><?=e(setting('home_stats_label_events','Upcoming events'))?></span></div>
    <div class="journal-stat"><strong><?=number_format($stats['news'])?></strong><span><?=e(setting('home_stats_label_news','Published stories'))?></span></div>
  </div>
</section>

<section id="journal-introduction" class="journal-introduction section">
  <div class="container journal-intro-grid">
    <div class="journal-intro-heading">
      <p class="eyebrow journal-eyebrow"><?=e($j('intro_kicker'))?></p>
      <h2><?=e($j('intro_title'))?></h2>
      <span aria-hidden="true" class="journal-handmark">✳</span>
    </div>
    <div class="journal-intro-content">
      <p class="journal-intro-copy"><?=e($j('intro_text'))?></p>
      <div class="journal-pillars">
        <article class="journal-pillar"><span>01</span><div><h3><?=e($j('pillar_one'))?></h3><p><?=e($j('pillar_one_text'))?></p></div></article>
        <article class="journal-pillar"><span>02</span><div><h3><?=e($j('pillar_two'))?></h3><p><?=e($j('pillar_two_text'))?></p></div></article>
        <article class="journal-pillar"><span>03</span><div><h3><?=e($j('pillar_three'))?></h3><p><?=e($j('pillar_three_text'))?></p></div></article>
      </div>
    </div>
  </div>
</section>

<section class="journal-work section">
  <div class="container">
    <div class="journal-section-heading">
      <div><p class="eyebrow journal-eyebrow"><?=e($j('work_kicker'))?></p><h2><?=e(setting('home_projects_title',$j('work_title')))?></h2></div>
      <p><?=e(setting('home_projects_intro',$j('work_text')))?></p>
      <a class="journal-arrow-link" href="<?=APP_URL?>/our-projects"><?=e(setting('home_projects_link',$j('more_projects')))?><span aria-hidden="true">↗</span></a>
    </div>

    <?php if ($featuredProject): ?>
      <article class="journal-project-feature">
        <a class="journal-project-image" href="<?=APP_URL?>/project?id=<?=(int)$featuredProject['id']?>" aria-label="<?=e($j('project_link'))?>: <?=e(localTitle($featuredProject))?>">
          <?php if (!empty($featuredProject['featured_image'])): ?><img src="<?=e($featuredProject['featured_image'])?>" alt="<?=e(localTitle($featuredProject))?>" loading="lazy" width="1200" height="800" decoding="async"><?php else: ?><span class="journal-image-placeholder journal-placeholder-project"><i>ATACJL</i><small><?=e(displayCategory((string)$featuredProject['category']))?></small></span><?php endif; ?>
          <span class="journal-image-caption"><span><?=e($j('feature_label'))?></span><span><?=e(displayCategory((string)$featuredProject['category']))?></span></span>
        </a>
        <div class="journal-project-story">
          <span class="journal-story-number">01 — <?=e($j('work_kicker'))?></span>
          <h3><?=e(localTitle($featuredProject))?></h3>
          <p><?=e(contentSummary($featuredProject,'description',390))?></p>
          <?php if (!empty($featuredProject['start_date'])): ?><p class="journal-story-date"><?=e(date('Y',strtotime($featuredProject['start_date'])))?><?=!empty($featuredProject['end_date'])?' — '.e(date('Y',strtotime($featuredProject['end_date']))):''?></p><?php endif; ?>
          <a class="journal-arrow-link" href="<?=APP_URL?>/project?id=<?=(int)$featuredProject['id']?>"><?=e($j('project_link'))?><span aria-hidden="true">↗</span></a>
        </div>
      </article>
      <?php if ($moreProjects): ?><div class="journal-more-projects"><p class="journal-list-label"><?=e($j('more_projects'))?></p><?php foreach ($moreProjects as $project): ?>
        <a class="journal-project-row" href="<?=APP_URL?>/project?id=<?=(int)$project['id']?>">
          <span class="journal-row-category"><?=e(displayCategory((string)$project['category']))?></span>
          <strong><?=e(localTitle($project))?></strong>
          <span aria-hidden="true" class="journal-row-arrow">↗</span>
        </a>
      <?php endforeach; ?></div><?php endif; ?>
    <?php else: ?>
      <div class="journal-empty-state"><span>01 /</span><h3><?=e($j('project_empty'))?></h3><p><?=e($j('project_empty_text'))?></p><a class="journal-arrow-link" href="<?=APP_URL?>/our-projects"><?=e($j('more_projects'))?><span aria-hidden="true">↗</span></a></div>
    <?php endif; ?>
  </div>
</section>

<section class="journal-stories section">
  <div class="container">
    <div class="journal-section-heading journal-section-heading-light">
      <div><p class="eyebrow journal-eyebrow"><?=e($j('stories_kicker'))?></p><h2><?=e(setting('home_news_title',$j('stories_title')))?></h2></div>
      <p><?=e(setting('home_news_intro',$j('stories_text')))?></p>
      <a class="journal-arrow-link" href="<?=APP_URL?>/latest-news"><?=e(setting('home_news_link','All news'))?><span aria-hidden="true">↗</span></a>
    </div>
    <?php if ($featuredNews): ?>
      <div class="journal-news-layout">
        <article class="journal-news-lead">
          <a class="journal-news-image" href="<?=APP_URL?>/story?id=<?=(int)$featuredNews['id']?>">
            <?php if (!empty($featuredNews['featured_image'])): ?><img src="<?=e($featuredNews['featured_image'])?>" alt="<?=e(localTitle($featuredNews))?>" loading="lazy" width="1200" height="800" decoding="async"><?php else: ?><span class="journal-image-placeholder journal-placeholder-news"><i>ATACJL / JOURNAL</i></span><?php endif; ?>
          </a>
          <div class="journal-news-meta"><span><?=e(displayCategory((string)$featuredNews['category']))?></span><time datetime="<?=e(date('Y-m-d',strtotime($featuredNews['published_at'])))?>"><?=e(date('d',strtotime($featuredNews['published_at'])))?> <?=e($month((string)$featuredNews['published_at']))?> <?=e(date('Y',strtotime($featuredNews['published_at'])))?></time></div>
          <h3><a href="<?=APP_URL?>/story?id=<?=(int)$featuredNews['id']?>"><?=e(localTitle($featuredNews))?></a></h3>
          <p><?=e(contentSummary($featuredNews,'body',220))?></p>
          <a class="journal-arrow-link" href="<?=APP_URL?>/story?id=<?=(int)$featuredNews['id']?>"><?=e($j('read_story'))?><span aria-hidden="true">↗</span></a>
        </article>
        <?php if ($moreNews): ?><div class="journal-news-list"><?php foreach ($moreNews as $index=>$story): ?>
          <article class="journal-news-row">
            <span class="journal-news-row-number">0<?=($index+2)?></span>
            <div><div class="journal-news-meta"><span><?=e(displayCategory((string)$story['category']))?></span><time datetime="<?=e(date('Y-m-d',strtotime($story['published_at'])))?>"><?=e(date('d',strtotime($story['published_at'])))?> <?=e($month((string)$story['published_at']))?></time></div><h3><a href="<?=APP_URL?>/story?id=<?=(int)$story['id']?>"><?=e(localTitle($story))?></a></h3><p><?=e(contentSummary($story,'body',125))?></p></div>
            <a class="journal-row-arrow" href="<?=APP_URL?>/story?id=<?=(int)$story['id']?>" aria-label="<?=e($j('read_story'))?>">↗</a>
          </article>
        <?php endforeach; ?></div><?php endif; ?>
      </div>
    <?php else: ?>
      <div class="journal-empty-state journal-empty-dark"><span>02 /</span><h3><?=e($j('news_empty'))?></h3><p><?=e($j('news_empty_text'))?></p><a class="journal-arrow-link" href="<?=APP_URL?>/latest-news"><?=e($j('read_story'))?><span aria-hidden="true">↗</span></a></div>
    <?php endif; ?>
  </div>
</section>

<section class="journal-agenda section">
  <div class="container journal-agenda-grid">
    <div class="journal-agenda-intro"><p class="eyebrow journal-eyebrow"><?=e($j('events_kicker'))?></p><h2><?=e(setting('home_events_title',$j('events_title')))?></h2><p><?=e(setting('home_events_intro',$j('events_text')))?></p><a class="journal-arrow-link" href="<?=APP_URL?>/upcoming-events"><?=e($j('all_events'))?><span aria-hidden="true">↗</span></a></div>
    <div class="journal-agenda-list">
      <?php if ($featuredEvent): ?>
        <?php foreach (array_merge([$featuredEvent],$moreEvents) as $index=>$event): $eventDate=(string)$event['event_date']; ?>
          <article class="journal-agenda-item<?= $index===0?' is-next':'' ?>">
            <div class="journal-date-stamp"><strong><?=e(date('d',strtotime($eventDate)))?></strong><span><?=e($month($eventDate))?></span></div>
            <div class="journal-agenda-copy"><span class="journal-agenda-kicker"><?= $index===0 ? e($j('next_up')) : e(date('Y',strtotime($eventDate))) ?></span><h3><a href="<?=APP_URL?>/event?id=<?=(int)$event['id']?>"><?=e(localTitle($event))?></a></h3><p><?=e((string)$event['location'])?><?=!empty($event['event_time'])?' · '.e(substr((string)$event['event_time'],0,5)):''?></p></div>
            <a class="journal-row-arrow" href="<?=APP_URL?>/event?id=<?=(int)$event['id']?>" aria-label="<?=e($j('event_details'))?>">↗</a>
          </article>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="journal-agenda-empty"><span>—</span><h3><?=e($j('events_empty'))?></h3><p><?=e($j('events_empty_text'))?></p></div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="journal-gallery section">
  <div class="container">
    <div class="journal-section-heading">
      <div><p class="eyebrow journal-eyebrow"><?=e($j('gallery_kicker'))?></p><h2><?=e(setting('home_gallery_title',$j('gallery_title')))?></h2></div>
      <p><?=e(setting('home_gallery_intro',$j('gallery_text')))?></p>
      <a class="journal-arrow-link" href="<?=APP_URL?>/photo-gallery"><?=e($j('view_gallery'))?><span aria-hidden="true">↗</span></a>
    </div>
    <?php if ($galleryItems): ?>
      <div class="journal-photo-grid count-<?=min(count($galleryItems),5)?>">
        <?php foreach ($galleryItems as $index=>$photo): $caption=$galleryCaption($photo); $albumTitle=trim((string)($photo['album_title']??'')); ?>
          <a class="journal-photo-tile journal-photo-tile-<?=min($index+1,5)?>" href="<?=APP_URL?>/photo-gallery<?=!empty($photo['album_id'])?'#album-'.(int)$photo['album_id']:''?>" aria-label="<?=e($caption!==''?$caption:($albumTitle!==''?$albumTitle:$j('view_gallery')))?>">
            <img src="<?=e(thumbUrl($photo))?>" alt="" loading="lazy" width="1200" height="900" decoding="async">
            <span class="journal-photo-caption"><?=e($caption!==''?$caption:($albumTitle!==''?$albumTitle:displayCategory((string)$photo['category'])))?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="journal-empty-state"><span>03 /</span><h3><?=e($j('gallery_empty'))?></h3><p><?=e($j('gallery_text'))?></p><a class="journal-arrow-link" href="<?=APP_URL?>/photo-gallery"><?=e($j('view_gallery'))?><span aria-hidden="true">↗</span></a></div>
    <?php endif; ?>
  </div>
</section>

<section class="journal-invitation section">
  <div class="container">
    <div class="journal-invitation-panel">
      <div aria-hidden="true" class="journal-invitation-mark">ATACJL <span>✳</span></div>
      <div class="journal-invitation-copy"><p class="eyebrow"><?=e($j('join_kicker'))?></p><h2><?=e(setting('home_cta_title',$j('join_title')))?></h2><p><?=e(setting('home_cta_intro',$j('join_text')))?></p></div>
      <div class="journal-invitation-actions"><a class="journal-button journal-button-coral" href="<?=APP_URL?>/become-a-member"><?=e($j('join_button'))?> <span aria-hidden="true">↗</span></a><a class="journal-invitation-contact" href="<?=APP_URL?>/contact-us"><?=e($j('contact_button'))?></a></div>
    </div>
  </div>
</section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
