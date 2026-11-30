<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/functions.php';
$allProjects=db()->query('SELECT * FROM projects WHERE '.visibleSql('projects').' ORDER BY (status="active") DESC,COALESCE(start_date,"1000-01-01") DESC,id DESC')->fetchAll();
$categories=[];foreach($allProjects as $item){$category=trim((string)($item['category']??''));if($category!=='')$categories[$category]=displayCategory($category);}
$selectedCategory=trim((string)($_GET['category']??''));
if($selectedCategory!==''&&!array_key_exists($selectedCategory,$categories))$selectedCategory='';
$projects=$selectedCategory!==''?array_values(array_filter($allProjects,static fn($item)=>(string)$item['category']===$selectedCategory)):$allProjects;
$featuredProject=$projects[0]??null;$archiveAll=array_slice($projects,1);$perPage=12;$pages=max(1,(int)ceil(count($archiveAll)/$perPage));$page=min($pages,max(1,(int)($_GET['page']??1)));$archiveProjects=array_slice($archiveAll,($page-1)*$perPage,$perPage);
$pageTitle='Projects';$pageDescription=setting('projects_intro',"Explore ATACJL's cultural, youth and recreational initiatives.");
$pageImage=(string)($featuredProject['featured_image']??'');
require dirname(__DIR__).'/includes/header.php';
?>
<section class="journal-page journal-projects-page">
  <div class="container journal-page-head journal-page-head-wide">
    <p class="eyebrow"><?=e(setting('projects_eyebrow','OUR WORK'))?> <span class="journal-head-rule"></span> ATACJL / 03</p>
    <h1><?=e(setting('projects_title','Projects built with the community.'))?></h1>
    <div class="journal-head-bottom"><p class="journal-page-deck"><?=e(setting('projects_intro',"Explore ATACJL's cultural, youth and recreational initiatives. Each project starts with people, ideas and a shared desire to take part."))?></p><span class="journal-page-count"><strong><?=count($allProjects)?></strong><small><?=count($allProjects)===1?'PROJECT':'PROJECTS IN THE ARCHIVE'?></small></span></div>
  </div>

  <?php if($categories):?><div class="container journal-filter-bar"><a class="journal-filter<?= $selectedCategory===''?' is-active':''?>" href="<?=APP_URL?>/our-projects">All projects</a><?php foreach($categories as $key=>$label):?><a class="journal-filter<?= $selectedCategory===$key?' is-active':''?>" href="<?=APP_URL?>/our-projects?category=<?=rawurlencode($key)?>"><?=e($label)?></a><?php endforeach;?></div><?php endif;?>

  <?php if($featuredProject):?>
    <div class="container journal-feature-lead project-feature-lead">
      <a class="journal-feature-image" href="<?=APP_URL?>/project?id=<?=(int)$featuredProject['id']?>" aria-label="<?=e(localTitle($featuredProject))?>">
        <?php if(!empty($featuredProject['featured_image'])):?><img src="<?=e($featuredProject['featured_image'])?>" alt="<?=e(localTitle($featuredProject))?>" fetchpriority="high" width="1200" height="800" loading="eager" decoding="async"><?php else:?><span class="journal-photo-placeholder"><span>ATACJL</span><small><?=e(displayCategory((string)$featuredProject['category']))?></small></span><?php endif;?>
        <span class="journal-image-note"><span>IN FOCUS</span><span><?=e(displayCategory((string)$featuredProject['category']))?></span></span>
      </a>
      <article class="journal-feature-copy"><p class="eyebrow">FEATURED PROJECT <span class="journal-head-rule"></span> 01</p><h2><?=e(localTitle($featuredProject))?></h2><p><?=e(contentSummary($featuredProject,'description',430))?></p><div class="journal-feature-meta"><span><?=e(ucfirst((string)$featuredProject['status']))?></span><?php if(!empty($featuredProject['start_date'])):?><span><?=e(date('Y',strtotime($featuredProject['start_date'])))?><?php if(!empty($featuredProject['end_date'])):?> — <?=e(date('Y',strtotime($featuredProject['end_date'])))?><?php endif;?></span><?php endif;?></div><a class="journal-text-action" href="<?=APP_URL?>/project?id=<?=(int)$featuredProject['id']?>"><?=e(setting('projects_card_link','Explore project'))?> <span>↗</span></a></article>
    </div>
    <?php if($archiveProjects):?><div class="container journal-archive-block"><div class="journal-archive-heading"><p class="eyebrow">THE PROJECT ARCHIVE</p><h2>More work, more stories.</h2></div><div class="journal-project-archive"><?php foreach($archiveProjects as $index=>$project):?><article class="journal-project-archive-row"><span class="journal-archive-number"><?=str_pad((string)($index+2),2,'0',STR_PAD_LEFT)?></span><a class="journal-archive-thumb" tabindex="-1" aria-hidden="true" href="<?=APP_URL?>/project?id=<?=(int)$project['id']?>"><?php if(!empty($project['featured_image'])):?><img src="<?=e($project['featured_image'])?>" loading="lazy" alt="" width="1200" height="800" decoding="async"><?php else:?><span>ATACJL</span><?php endif;?></a><div class="journal-archive-copy"><span class="journal-meta-line"><?=e(displayCategory((string)$project['category']))?><?php if(!empty($project['start_date'])):?> · <?=e(date('Y',strtotime($project['start_date'])))?><?php endif;?></span><h3><a href="<?=APP_URL?>/project?id=<?=(int)$project['id']?>"><?=e(localTitle($project))?></a></h3><p><?=e(contentSummary($project,'description',210))?></p></div><a class="journal-row-open" href="<?=APP_URL?>/project?id=<?=(int)$project['id']?>" aria-label="Explore <?=e(localTitle($project))?>">↗</a></article><?php endforeach;?></div><?=publicPager($page,$pages,['category'=>$selectedCategory])?></div><?php endif;?>
  <?php else:?>
    <div class="container journal-empty-panel"><span class="journal-empty-index">03 / PROJECTS</span><div><h2><?=e(setting('projects_empty_title','Projects are on the way'))?></h2><p><?=e(setting('projects_empty_text',"ATACJL's project stories will appear here as they are published."))?></p><a class="journal-text-action" href="<?=APP_URL?>/contact-us"><?=e(setting('projects_empty_link','Contact the association'))?> ↗</a></div></div>
  <?php endif;?>
</section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
