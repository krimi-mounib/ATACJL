<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/search.php';

$q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100, 'UTF-8');
$type = (string)($_GET['type'] ?? 'all');
$allowed = ['all', 'projects', 'news', 'events', 'gallery', 'members'];
if (!in_array($type, $allowed, true)) $type = 'all';
$user = currentUser();
$canSearchMembers = $user && in_array((string)($user['role'] ?? ''), ['member', 'admin'], true);
$results = $q !== '' ? searchSiteContent($q, $type, 25) : [];
$pageTitle = 'Search';
$pageDescription = 'Search ATACJL projects, news, events, gallery albums and the member community.';
require dirname(__DIR__).'/includes/header.php';
?>
<section class="section search-page-section">
  <div class="container">
    <div class="search-page-heading">
      <p class="eyebrow">ATACJL DISCOVERY</p>
      <h1 class="section-title">Find what matters.</h1>
      <p class="copy">Explore projects, community stories, events and photographs from ATACJL.</p>
    </div>
    <form class="search-large search-results-form" method="get" action="<?=APP_URL?>/search" role="search">
      <label for="full-search-query" class="sr-only">Search ATACJL</label>
      <input id="full-search-query" type="search" name="q" value="<?=e($q)?>" placeholder="Try a project name, activity or keyword…" required minlength="2">
      <label for="full-search-type" class="sr-only">Filter by type</label>
      <select id="full-search-type" name="type">
        <option value="all" <?=$type==='all'?'selected':''?>>All results</option>
        <option value="projects" <?=$type==='projects'?'selected':''?>>Projects</option>
        <option value="news" <?=$type==='news'?'selected':''?>>News</option>
        <option value="events" <?=$type==='events'?'selected':''?>>Events</option>
        <option value="gallery" <?=$type==='gallery'?'selected':''?>>Gallery</option>
        <?php if($canSearchMembers):?><option value="members" <?=$type==='members'?'selected':''?>>Members</option><?php endif;?>
      </select>
      <button type="submit" class="btn primary">Search</button>
    </form>

    <?php if($q===''):?>
      <div class="search-page-empty"><span aria-hidden="true" class="search-empty-icon">⌕</span><h2>Start with a keyword</h2><p>Search across ATACJL's public activities and stories. Sign in as a member to search the member community.</p></div>
    <?php elseif(!$results):?>
      <div class="search-page-empty"><span aria-hidden="true" class="search-empty-icon">⌕</span><h2>No results found</h2><p>Nothing matched “<?=e($q)?>”. Try another keyword or choose a different category.</p></div>
    <?php else:?>
      <div class="search-results-heading"><p><strong><?=count($results)?></strong> result<?=count($results)===1?'':'s'?> for <strong>“<?=e($q)?>”</strong></p><a href="<?=APP_URL?>/search">Clear search</a></div>
      <div class="search-results-grid">
        <?php foreach($results as $result):?>
          <article class="search-result-card search-page-result">
            <?php if($result['image']!==''):?><a class="search-result-image" tabindex="-1" aria-hidden="true" href="<?=e($result['url'])?>"><img src="<?=e($result['image'])?>" alt="" loading="lazy" width="1200" height="800" decoding="async"></a><?php else:?><div aria-hidden="true" class="search-result-placeholder"><?=e(strtoupper(substr((string)$result['type_label'],0,1)))?></div><?php endif;?>
            <div class="search-result-copy"><span class="search-result-type type-<?=e($result['type'])?>"><?=e($result['type_label'])?></span><h2><a href="<?=e($result['url'])?>"><?=e($result['title'])?></a></h2>
              <?php if($result['meta']!==''):?><small class="search-result-meta"><?=e($result['meta'])?></small><?php endif;?>
              <p><?=e(mb_strimwidth(strip_tags((string)$result['excerpt']),0,190,'…','UTF-8'))?></p>
              <a class="text-link" href="<?=e($result['url'])?>"><?=e($result['type']==='member'?'View profile':'Explore')?><span aria-hidden="true"> →</span></a>
            </div>
          </article>
        <?php endforeach;?>
      </div>
    <?php endif;?>
  </div>
</section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
