<?php
declare(strict_types=1);
require_once __DIR__.'/functions.php';
$lang = 'en';
$u = currentUser();
$title=$pageTitle??APP_NAME;
$rtl = false;
$script=(string)($_SERVER['SCRIPT_NAME']??'/welcome');
$isAdminArea=str_contains($script,'/admin/');
$isMemberArea=str_contains($script,'/member/');
$isHomePage=!$isAdminArea&&!$isMemberArea&&in_array(basename($script),['index.php','home.php'],true);
$name=trim((string)($u['full_name']??''));
$parts=preg_split('/\s+/',$name);
$initials=strtoupper(substr($parts[0]??'U',0,1).substr($parts[1]??'',0,1));
if($initials==='')$initials='U';
$avatar=(string)($u['profile_photo']??'');
$currentPath=(string)($_SERVER['REQUEST_URI']??'/welcome');
if(!str_starts_with($currentPath,'/')||str_starts_with($currentPath,'//'))$currentPath='/welcome';
$labels = [
    'home'=>'Home','about'=>'About','projects'=>'Projects','news'=>'News','events'=>'Events','gallery'=>'Gallery','contact'=>'Contact',
    'search'=>'Search','all'=>'All','join'=>'Join the community','signin'=>'Sign in','admin'=>'Administration','member'=>'Member space',
    'dashboard'=>'Dashboard','profile'=>'My profile','directory'=>'Member community','documents'=>'Documents','logout'=>'Sign out',
    'visit'=>'View public website','overview'=>'Admin overview','content'=>'Projects & content','memberships'=>'Memberships','users'=>'Users & members',
    'participation'=>'Participation','volunteers'=>'Volunteers','team'=>'Team','messages'=>'Contact inbox','settings'=>'Site settings',
    'audit'=>'Audit history','event_members'=>'Event assignments','welcome_to'=>'Welcome to ATACJL','scroll_to_explore'=>'Scroll to explore',
    'explore'=>'Explore','take_part'=>'Take part'
];
$t = static fn(string $key): string => $labels[$key] ?? $key;
$navActive=static function(string $file)use($script):string{return basename($script)===$file?' aria-current="page"':'';};
$flashItems=flashes();
$verifyNoticeHtml='';
try{$cuv=currentUser();if($cuv&&($isMemberArea||in_array(basename($script),['article.php','project-detail.php','event-detail.php','gallery.php'],true)))$verifyNoticeHtml=unverifiedNotice($cuv);}catch(Throwable $e){}
?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
<?php
$seoTitle = trim($title . ' · ' . APP_NAME);
$seoDescriptionSource=(string)($pageDescription??setting('site_meta_description',setting('home_intro','Discover ATACJL: culture, youth engagement and community activities in Hammam Sousse, Tunisia.')));
$seoDescription=trim(preg_replace('/\s+/u',' ',strip_tags($seoDescriptionSource))??$seoDescriptionSource);
if($seoDescription==='')$seoDescription='Discover ATACJL: culture, youth engagement and community activities in Hammam Sousse, Tunisia.';
$seoDescription=mb_substr($seoDescription,0,180,'UTF-8');
$seoImage=trim((string)($pageImage??setting('site_share_image','')));
if($seoImage==='' )$seoImage=trim(setting('site_share_image',''));
if($seoImage!==''&&str_starts_with($seoImage,'/'))$seoImage=APP_URL.$seoImage;
if(!filter_var($seoImage,FILTER_VALIDATE_URL))$seoImage=APP_URL.'/assets/images/logo-transparent-25.png';
$canonicalSlugs=['index.php'=>'/welcome','about.php'=>'/about-atacjl','projects.php'=>'/our-projects','news.php'=>'/latest-news','events.php'=>'/upcoming-events','gallery.php'=>'/photo-gallery','contact.php'=>'/contact-us','membership.php'=>'/become-a-member','volunteer.php'=>'/volunteer','login.php'=>'/sign-in','register.php'=>'/create-account','search.php'=>'/search','project-detail.php'=>'/project','article.php'=>'/story','event-detail.php'=>'/event'];
$canonicalPath=($isAdminArea||$isMemberArea)?'':($canonicalSlugs[basename($script)]??(string)(parse_url((string)($_SERVER['REQUEST_URI']??'/welcome'),PHP_URL_PATH)?:'/welcome'));
$canonicalQuery='';
if($canonicalPath!==''&&in_array(basename($script),['project-detail.php','article.php','event-detail.php'],true)&&(int)($_GET['id']??0)>0)$canonicalQuery='?id='.(int)$_GET['id'];
$canonicalUrl=$canonicalPath!==''?APP_URL.$canonicalPath.$canonicalQuery:'';
$ogUrl=$canonicalUrl!==''?$canonicalUrl:APP_URL.'/welcome';
$privatePage=$isAdminArea||$isMemberArea||in_array(basename($script),['login.php','register.php','search.php','forgot-password.php','reset-password.php','verify-email.php','resend-verification.php','404.php'],true);
$robotsValue=$privatePage?'noindex,nofollow':'index,follow';
$ogLocale = 'en_US';
$ogType=basename($script)==='article.php'?'article':'website';
$organizationSocial=[];
foreach(['facebook','instagram','youtube'] as $socialName){
    $socialUrl=trim(setting('social_'.$socialName,''));
    if($socialUrl!==''&&filter_var($socialUrl,FILTER_VALIDATE_URL))$organizationSocial[]=$socialUrl;
}
$organizationSchema=[
    '@context'=>'https://schema.org',
    '@type'=>'Organization',
    'name'=>APP_NAME,
    'alternateName'=>setting('site_full_name',APP_NAME),
    'url'=>APP_URL,
    'logo'=>APP_URL.'/assets/images/logo-transparent-25.png',
    'description'=>$seoDescription,
    'address'=>[
        '@type'=>'PostalAddress',
        'streetAddress'=>setting('address','Hammam Sousse, Sousse, Tunisia'),
        'addressLocality'=>'Hammam Sousse',
        'addressRegion'=>'Sousse',
        'addressCountry'=>'TN'
    ]
];
if($organizationSocial)$organizationSchema['sameAs']=$organizationSocial;
?>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($seoTitle)?></title>
<meta name="description" content="<?=e($seoDescription)?>">
<meta name="robots" content="<?=e($robotsValue)?>">
<meta name="author" content="ATACJL">
<?php if($canonicalUrl!==''):?><link rel="canonical" href="<?=e($canonicalUrl)?>"><?php endif;?>
<meta property="og:type" content="<?=e($ogType)?>"><meta property="og:site_name" content="<?=e(APP_NAME)?>">
<meta property="og:title" content="<?=e($seoTitle)?>"><meta property="og:description" content="<?=e($seoDescription)?>">
<meta property="og:url" content="<?=e($ogUrl)?>"><meta property="og:locale" content="<?=e($ogLocale)?>">
<meta property="og:image" content="<?=e($seoImage)?>"><meta property="og:image:alt" content="ATACJL community in Hammam Sousse, Tunisia">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="<?=e($seoTitle)?>"><meta name="twitter:description" content="<?=e($seoDescription)?>"><meta name="twitter:image" content="<?=e($seoImage)?>">
<script type="application/ld+json" nonce="<?=e(CSP_NONCE)?>"><?=json_encode($organizationSchema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?></script>
<meta name="theme-color" content="#173B59"><link rel="icon" type="image/svg+xml" href="<?=APP_URL?>/assets/images/favicon.svg">
<link rel="preload" href="<?=APP_URL?>/assets/fonts/dm-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<?php $styleDefault = in_array(setting('default_style', 'classic'), ['classic', 'cartoon'], true) ? setting('default_style', 'classic') : 'classic'; ?>
<script nonce="<?=e(CSP_NONCE)?>">
(function () {
  var preference = 'system';
  try { preference = localStorage.getItem('atacjl-theme') || 'system'; } catch (error) { /* Storage can be disabled. */ }
  if (['light', 'dark', 'system'].indexOf(preference) === -1) preference = 'system';
  var dark = preference === 'dark' || (preference === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
  document.documentElement.dataset.theme = dark ? 'dark' : 'light';
  document.documentElement.dataset.themePreference = preference;
  // Visual style: saved choice first; otherwise the site default. Visitors who ask their device for reduced motion start on the calmer classic style.
  var visualStyle = <?=json_encode($styleDefault, JSON_HEX_TAG | JSON_HEX_AMP)?>, savedStyle = null;
  try { savedStyle = localStorage.getItem('atacjl-style'); } catch (error) { /* Storage can be disabled. */ }
  if (savedStyle === 'classic' || savedStyle === 'cartoon') visualStyle = savedStyle;
  else if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) visualStyle = 'classic';
  document.documentElement.dataset['style'] = visualStyle;
  try {
    document.documentElement.dataset.sidebarCollapsed = localStorage.getItem('atacjl-sidebar-collapsed') === 'true' ? 'true' : 'false';
  } catch (error) {
    document.documentElement.dataset.sidebarCollapsed = 'false';
  }
})();
</script>
<link rel="alternate" type="application/rss+xml" title="ATACJL — Latest news" href="<?=APP_URL?>/feed.xml">
<link rel="stylesheet" href="<?=APP_URL?>/assets/css/site.min.css?v=18105">
<link rel="stylesheet" href="<?=APP_URL?>/assets/css/navbar.css?v=1">
<link rel="stylesheet" href="<?=APP_URL?>/assets/css/theme-style.css?v=3">
<link rel="stylesheet" href="<?=APP_URL?>/assets/css/motion.css?v=2">
<?php if($isAdminArea||$isMemberArea): ?><link rel="stylesheet" href="<?=APP_URL?>/assets/css/workspace-polish.css?v=1"><link rel="stylesheet" href="<?=APP_URL?>/assets/css/workspace-refinement.css?v=4"><link rel="stylesheet" href="<?=APP_URL?>/assets/css/workspace-actions.css?v=2"><link rel="stylesheet" href="<?=APP_URL?>/assets/css/workspace-cartoon.css?v=1"><?php endif; ?>
</head>
<body class="<?=$rtl?'rtl ':''?><?= $isAdminArea?'admin-area':($isMemberArea?'member-area':'public-area')?><?=$isHomePage?' home-editorial':''?>">
<a href="#main-content" class="skip-link">Skip to main content</a>
<?php if($isAdminArea): ?>
<div class="app-shell admin-app-shell">
  <aside class="app-sidebar" id="appSidebar" aria-label="<?=e($t('admin'))?> navigation">
    <a class="app-brand" href="<?=APP_URL?>/admin/index.php"><span class="app-brand-mark">A</span><span><strong>ATACJL</strong><small><?=e($t('admin'))?></small></span></a>

    <div class="sidebar-label">MY SPACE</div>
    <a class="sidebar-link" href="<?=APP_URL?>/member/index.php" title="My member dashboard"><span class="nav-glyph">◉</span>My dashboard</a>
    <a class="sidebar-link" href="<?=APP_URL?>/member/profile.php" title="My profile"><span class="nav-glyph">♙</span><?=e($t('profile'))?></a>
    <a class="sidebar-link" href="<?=APP_URL?>/member/events.php" title="Events"><span class="nav-glyph">▦</span><?=e($t('events'))?></a>
    <a class="sidebar-link" href="<?=APP_URL?>/member/directory.php" title="Member community"><span class="nav-glyph">♧</span><?=e($t('directory'))?></a>

    <div class="sidebar-label">ADMINISTRATION</div>
    <a class="sidebar-link<?=(basename($script)==='index.php' && $isAdminArea)?' is-active':''?>" href="<?=APP_URL?>/admin/index.php" title="Admin overview"><span class="nav-glyph">◫</span><?=e($t('overview'))?></a>
    <details class="sidebar-nav-group"<?=in_array(basename($script),['pages.php','content.php','gallery.php','memberships.php','users.php','participation.php','volunteers.php','team.php'],true)?' open':''?>>
      <summary><span class="nav-glyph">▤</span><span>Content &amp; community</span><span class="sidebar-group-chevron">⌄</span></summary>
      <a class="sidebar-link<?=basename($script)==='pages.php'?' is-active':''?>" href="<?=APP_URL?>/admin/pages.php" title="Page content"><span class="nav-glyph">▧</span>Page content</a>
      <a class="sidebar-link<?=basename($script)==='content.php'?' is-active':''?>" href="<?=APP_URL?>/admin/content.php?type=projects" title="Projects &amp; content"><span class="nav-glyph">▤</span><?=e($t('content'))?></a>
      <a class="sidebar-link<?=basename($script)==='gallery.php'?' is-active':''?>" href="<?=APP_URL?>/admin/gallery.php" title="Gallery"><span class="nav-glyph">▧</span><?=e($t('gallery'))?></a>
      <a class="sidebar-link<?=basename($script)==='memberships.php'?' is-active':''?>" href="<?=APP_URL?>/admin/memberships.php" title="Memberships"><span class="nav-glyph">◎</span><?=e($t('memberships'))?></a>
      <a class="sidebar-link<?=basename($script)==='users.php'?' is-active':''?>" href="<?=APP_URL?>/admin/users.php" title="Users &amp; members"><span class="nav-glyph">♙</span><?=e($t('users'))?></a>
      <a class="sidebar-link<?=basename($script)==='participation.php'?' is-active':''?>" href="<?=APP_URL?>/admin/participation.php" title="Participation"><span class="nav-glyph">✓</span><?=e($t('participation'))?></a>
      <a class="sidebar-link<?=basename($script)==='volunteers.php'?' is-active':''?>" href="<?=APP_URL?>/admin/volunteers.php" title="Volunteers"><span class="nav-glyph">♡</span><?=e($t('volunteers'))?></a>
      <a class="sidebar-link<?=basename($script)==='team.php'?' is-active':''?>" href="<?=APP_URL?>/admin/team.php" title="Team"><span class="nav-glyph">♧</span><?=e($t('team'))?></a>
    </details>
    <details class="sidebar-nav-group"<?=in_array(basename($script),['event-members.php','messages.php','comments.php','activity.php','export.php','email-log.php','system.php','settings.php'],true)?' open':''?>>
      <summary><span class="nav-glyph">⚙</span><span>Operations &amp; settings</span><span class="sidebar-group-chevron">⌄</span></summary>
      <a class="sidebar-link<?=basename($script)==='event-members.php'?' is-active':''?>" href="<?=APP_URL?>/admin/index.php#event-management" title="Event assignments"><span class="nav-glyph">▦</span><?=e($t('event_members'))?></a>
      <a class="sidebar-link<?=basename($script)==='messages.php'?' is-active':''?>" href="<?=APP_URL?>/admin/messages.php" title="Contact inbox"><span class="nav-glyph">✉</span><?=e($t('messages'))?></a>
      <a class="sidebar-link<?=basename($script)==='comments.php'?' is-active':''?>" href="<?=APP_URL?>/admin/comments.php" title="Comments"><span class="nav-glyph">✎</span>Comments</a>
      <a class="sidebar-link<?=basename($script)==='activity.php'?' is-active':''?>" href="<?=APP_URL?>/admin/activity.php" title="Activity log"><span class="nav-glyph">⌛</span>Activity log</a>
      <a class="sidebar-link<?=basename($script)==='export.php'?' is-active':''?>" href="<?=APP_URL?>/admin/export.php" title="Export data"><span class="nav-glyph">⇩</span>Export data</a>
      <a class="sidebar-link<?=basename($script)==='email-log.php'?' is-active':''?>" href="<?=APP_URL?>/admin/email-log.php" title="Email log"><span class="nav-glyph">✉</span>Email log</a>
      <a class="sidebar-link<?=basename($script)==='system.php'?' is-active':''?>" href="<?=APP_URL?>/admin/system.php" title="System health"><span class="nav-glyph">✚</span>System health</a>
      <a class="sidebar-link<?=basename($script)==='settings.php'?' is-active':''?>" href="<?=APP_URL?>/admin/settings.php" title="Site settings"><span class="nav-glyph">⚙</span><?=e($t('settings'))?></a>
    </details>

    <div class="sidebar-spacer"></div>
    <a class="sidebar-link" href="<?=APP_URL?>/welcome" title="View public website"><span class="nav-glyph">↗</span><?=e($t('visit'))?></a>
    <div class="sidebar-user"><span class="sidebar-avatar"><?=e($initials)?></span><span><strong><?=e($name?:'Administrator')?></strong><small><?=e($t('admin'))?></small></span></div>
  </aside>
  <div class="app-workspace">
    <header class="workspace-topbar">
      <button type="button" data-sidebar-toggle aria-controls="appSidebar" aria-expanded="true" aria-label="Collapse sidebar" title="Collapse sidebar" class="sidebar-toggle"><span data-sidebar-toggle-icon aria-hidden="true">‹</span></button>
      <div class="workspace-breadcrumb"><span class="workspace-brand">ATACJL</span><span aria-hidden="true" class="workspace-divider">/</span><strong><?=e($title)?></strong></div>
      <div class="topbar-tools">
        <button type="button" data-search-open aria-controls="globalSearchOverlay" aria-expanded="false" aria-label="Open search" title="Search ATACJL" class="workspace-search-trigger"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg></button>
        <span class="topbar-user"><span class="sidebar-avatar"><?=e($initials)?></span><span><?=e($name?:'Administrator')?></span></span>
        <button type="button" data-theme-toggle aria-label="Color theme: System" title="Color theme: System" class="theme-toggle theme-toggle-icon"><svg class="theme-glyph theme-glyph-light" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4"></path></svg><svg class="theme-glyph theme-glyph-dark" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 13.2A8.5 8.5 0 1 1 10.8 3.5a6.8 6.8 0 0 0 9.7 9.7z"></path></svg><svg class="theme-glyph theme-glyph-system" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"></circle><path d="M12 3.5a8.5 8.5 0 0 1 0 17z" fill="currentColor"></path></svg><span data-theme-icon hidden></span><span data-theme-label class="sr-only">System</span></button>
        <button type="button" role="switch" aria-checked="false" data-style-switch class="style-switch" aria-label="New look" title="Try the new look">
        <span class="style-switch-text">New look</span>
        <span class="style-switch-track" aria-hidden="true">
          <span class="style-switch-on">ON</span>
          <span class="style-switch-knob">
            <svg class="style-switch-icon style-switch-icon-classic" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/></svg>
            <svg class="style-switch-icon style-switch-icon-new" viewBox="0 0 24 24"><path d="M12 2.5l2.6 6.4 6.9.5-5.3 4.4 1.7 6.7L12 16.7l-5.9 3.8 1.7-6.7-5.3-4.4 6.9-.5z"/></svg>
          </span>
          <span class="style-switch-burst"><i></i><i></i><i></i></span>
        </span>
      </button>
        <form method="post" action="<?=APP_URL?>/logout" class="topbar-logout"><?=csrfField()?><button type="submit" class="text-action"><?=e($t('logout'))?></button></form>
      </div>
    </header>
    <main id="main-content" tabindex="-1" class="admin-main">
      <?=$previewNotice??''?><?=$verifyNoticeHtml?><?php if($flashItems):?><div aria-live="polite" class="flash-stack"><?php foreach($flashItems as $f):$flashType=in_array((string)($f[0]??''),['success','error','info'],true)?(string)$f[0]:'info';?><div class="inline-flash <?=e($flashType)?>" role="<?=$flashType==='error'?'alert':'status'?>" aria-live="<?=$flashType==='error'?'assertive':'polite'?>"><?=e((string)($f[1]??''))?></div><?php endforeach;?></div><?php endif;?>
<?php elseif($isMemberArea): ?>
<div class="app-shell member-app-shell">
  <aside class="app-sidebar member-sidebar" id="appSidebar" aria-label="<?=e($t('member'))?> navigation">
    <a class="app-brand" href="<?=APP_URL?>/member/index.php"><span class="app-brand-mark">A</span><span><strong>ATACJL</strong><small><?=e($t('member'))?></small></span></a>

    <div class="sidebar-label">YOUR SPACE</div>
    <a class="sidebar-link<?=(basename($script)==='index.php' && $isMemberArea)?' is-active':''?>" href="<?=APP_URL?>/member/index.php" title="Dashboard"><span class="nav-glyph">◉</span><?=e($t('dashboard'))?></a>
    <a class="sidebar-link<?=basename($script)==='profile.php'?' is-active':''?>" href="<?=APP_URL?>/member/profile.php" title="My profile"><span class="nav-glyph">♙</span><?=e($t('profile'))?></a>
    <a class="sidebar-link<?=basename($script)==='events.php'?' is-active':''?>" href="<?=APP_URL?>/member/events.php" title="Events"><span class="nav-glyph">▦</span><?=e($t('events'))?></a>
    <?php if(in_array((string)($u['role']??'user'),['member','admin'],true)):?>
    <a class="sidebar-link<?=basename($script)==='directory.php'?' is-active':''?>" href="<?=APP_URL?>/member/directory.php" title="Member community"><span class="nav-glyph">♧</span><?=e($t('directory'))?></a>
    <?php endif;?>

    <?php if(($u['role']??'')==='admin'):?>
    <div class="sidebar-label">ADMINISTRATION</div>
    <a class="sidebar-link<?=basename($script)==='index.php' && $isAdminArea?' is-active':''?>" href="<?=APP_URL?>/admin/index.php" title="Overview"><span class="nav-glyph">◫</span><?=e($t('overview'))?></a>
    <details class="sidebar-nav-group"<?=in_array(basename($script),['pages.php','content.php','gallery.php','memberships.php','users.php','participation.php','volunteers.php','team.php'],true)?' open':''?>>
      <summary><span class="nav-glyph">▤</span><span>Content &amp; community</span><span class="sidebar-group-chevron">⌄</span></summary>
      <a class="sidebar-link<?=basename($script)==='pages.php'?' is-active':''?>" href="<?=APP_URL?>/admin/pages.php" title="Page content"><span class="nav-glyph">▧</span>Page content</a>
      <a class="sidebar-link<?=basename($script)==='content.php'?' is-active':''?>" href="<?=APP_URL?>/admin/content.php?type=projects" title="Projects &amp; content"><span class="nav-glyph">▤</span><?=e($t('content'))?></a>
      <a class="sidebar-link<?=basename($script)==='gallery.php'?' is-active':''?>" href="<?=APP_URL?>/admin/gallery.php" title="Gallery"><span class="nav-glyph">▧</span><?=e($t('gallery'))?></a>
      <a class="sidebar-link<?=basename($script)==='memberships.php'?' is-active':''?>" href="<?=APP_URL?>/admin/memberships.php" title="Memberships"><span class="nav-glyph">◎</span><?=e($t('memberships'))?></a>
      <a class="sidebar-link<?=basename($script)==='users.php'?' is-active':''?>" href="<?=APP_URL?>/admin/users.php" title="Users &amp; members"><span class="nav-glyph">♙</span><?=e($t('users'))?></a>
      <a class="sidebar-link<?=basename($script)==='participation.php'?' is-active':''?>" href="<?=APP_URL?>/admin/participation.php" title="Participation"><span class="nav-glyph">✓</span><?=e($t('participation'))?></a>
      <a class="sidebar-link<?=basename($script)==='volunteers.php'?' is-active':''?>" href="<?=APP_URL?>/admin/volunteers.php" title="Volunteers"><span class="nav-glyph">♡</span><?=e($t('volunteers'))?></a>
      <a class="sidebar-link<?=basename($script)==='team.php'?' is-active':''?>" href="<?=APP_URL?>/admin/team.php" title="Team"><span class="nav-glyph">♧</span><?=e($t('team'))?></a>
    </details>
    <details class="sidebar-nav-group"<?=in_array(basename($script),['event-members.php','messages.php','comments.php','activity.php','export.php','email-log.php','system.php','settings.php'],true)?' open':''?>>
      <summary><span class="nav-glyph">⚙</span><span>Operations &amp; settings</span><span class="sidebar-group-chevron">⌄</span></summary>
      <a class="sidebar-link<?=basename($script)==='event-members.php'?' is-active':''?>" href="<?=APP_URL?>/admin/index.php#event-management" title="Event assignments"><span class="nav-glyph">▦</span><?=e($t('event_members'))?></a>
      <a class="sidebar-link<?=basename($script)==='messages.php'?' is-active':''?>" href="<?=APP_URL?>/admin/messages.php" title="Contact inbox"><span class="nav-glyph">✉</span><?=e($t('messages'))?></a>
      <a class="sidebar-link<?=basename($script)==='comments.php'?' is-active':''?>" href="<?=APP_URL?>/admin/comments.php" title="Comments"><span class="nav-glyph">✎</span>Comments</a>
      <a class="sidebar-link<?=basename($script)==='activity.php'?' is-active':''?>" href="<?=APP_URL?>/admin/activity.php" title="Activity log"><span class="nav-glyph">⌛</span>Activity log</a>
      <a class="sidebar-link<?=basename($script)==='export.php'?' is-active':''?>" href="<?=APP_URL?>/admin/export.php" title="Export data"><span class="nav-glyph">⇩</span>Export data</a>
      <a class="sidebar-link<?=basename($script)==='email-log.php'?' is-active':''?>" href="<?=APP_URL?>/admin/email-log.php" title="Email log"><span class="nav-glyph">✉</span>Email log</a>
      <a class="sidebar-link<?=basename($script)==='system.php'?' is-active':''?>" href="<?=APP_URL?>/admin/system.php" title="System health"><span class="nav-glyph">✚</span>System health</a>
      <a class="sidebar-link<?=basename($script)==='settings.php'?' is-active':''?>" href="<?=APP_URL?>/admin/settings.php" title="Site settings"><span class="nav-glyph">⚙</span><?=e($t('settings'))?></a>
    </details>
    <?php endif;?>

    <div class="sidebar-spacer"></div>
    <a class="sidebar-link" href="<?=APP_URL?>/welcome" title="View public website"><span class="nav-glyph">↗</span><?=e($t('visit'))?></a>
    <div class="sidebar-user"><span class="sidebar-avatar"><?=e($initials)?></span><span><strong><?=e($name?:'Member')?></strong><small><?=e(ucfirst((string)($u['role']??'user')))?></small></span></div>
  </aside>
  <div class="app-workspace">
    <header class="workspace-topbar">
      <button type="button" data-sidebar-toggle aria-controls="appSidebar" aria-expanded="true" aria-label="Collapse sidebar" title="Collapse sidebar" class="sidebar-toggle"><span data-sidebar-toggle-icon aria-hidden="true">‹</span></button>
      <div class="workspace-breadcrumb"><span class="workspace-brand">ATACJL</span><span aria-hidden="true" class="workspace-divider">/</span><strong><?=e($title)?></strong></div>
      <div class="topbar-tools">
        <button type="button" data-search-open aria-controls="globalSearchOverlay" aria-expanded="false" aria-label="Open search" title="Search ATACJL" class="workspace-search-trigger"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg></button>
        <span class="topbar-user"><span class="sidebar-avatar"><?=e($initials)?></span><span><?=e($name?:'Member')?></span></span>
        <button type="button" data-theme-toggle aria-label="Color theme: System" title="Color theme: System" class="theme-toggle theme-toggle-icon"><svg class="theme-glyph theme-glyph-light" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4"></path></svg><svg class="theme-glyph theme-glyph-dark" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 13.2A8.5 8.5 0 1 1 10.8 3.5a6.8 6.8 0 0 0 9.7 9.7z"></path></svg><svg class="theme-glyph theme-glyph-system" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"></circle><path d="M12 3.5a8.5 8.5 0 0 1 0 17z" fill="currentColor"></path></svg><span data-theme-icon hidden></span><span data-theme-label class="sr-only">System</span></button>
        <button type="button" role="switch" aria-checked="false" data-style-switch class="style-switch" aria-label="New look" title="Try the new look">
        <span class="style-switch-text">New look</span>
        <span class="style-switch-track" aria-hidden="true">
          <span class="style-switch-on">ON</span>
          <span class="style-switch-knob">
            <svg class="style-switch-icon style-switch-icon-classic" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/></svg>
            <svg class="style-switch-icon style-switch-icon-new" viewBox="0 0 24 24"><path d="M12 2.5l2.6 6.4 6.9.5-5.3 4.4 1.7 6.7L12 16.7l-5.9 3.8 1.7-6.7-5.3-4.4 6.9-.5z"/></svg>
          </span>
          <span class="style-switch-burst"><i></i><i></i><i></i></span>
        </span>
      </button>
        <form method="post" action="<?=APP_URL?>/logout" class="topbar-logout"><?=csrfField()?><button type="submit" class="text-action"><?=e($t('logout'))?></button></form>
      </div>
    </header>
    <main id="main-content" tabindex="-1" class="member-main">
      <?=$previewNotice??''?><?=$verifyNoticeHtml?><?php if($flashItems):?><div aria-live="polite" class="flash-stack"><?php foreach($flashItems as $f):$flashType=in_array((string)($f[0]??''),['success','error','info'],true)?(string)$f[0]:'info';?><div class="inline-flash <?=e($flashType)?>" role="<?=$flashType==='error'?'alert':'status'?>" aria-live="<?=$flashType==='error'?'assertive':'polite'?>"><?=e((string)($f[1]??''))?></div><?php endforeach;?></div><?php endif;?>
<?php else: ?>
<header class="site-header">
  <div class="container nav">
    <a class="brand" href="<?=APP_URL?>/welcome"><img src="<?=APP_URL?>/assets/images/logo-transparent-25.png" alt="<?=e(APP_NAME)?> logo" width="192" height="192" loading="eager" decoding="async"><span><?=e(APP_NAME)?><small><?=e(setting('site_tagline','Culture · Youth · Community'))?></small></span></a>
    <button data-nav-toggle aria-controls="publicNavigation" aria-expanded="false" aria-label="Open navigation" class="nav-toggle">☰</button>
    <nav id="publicNavigation" data-nav aria-label="Primary navigation">
      <a href="<?=APP_URL?>/welcome"<?=$navActive('index.php')?>><?=e($t('home'))?></a><a href="<?=APP_URL?>/about-atacjl"<?=$navActive('about.php')?>><?=e($t('about'))?></a><a href="<?=APP_URL?>/our-projects"<?=$navActive('projects.php')?>><?=e($t('projects'))?></a><a href="<?=APP_URL?>/latest-news"<?=$navActive('news.php')?>><?=e($t('news'))?></a><a href="<?=APP_URL?>/upcoming-events"<?=$navActive('events.php')?>><?=e($t('events'))?></a><a href="<?=APP_URL?>/photo-gallery"<?=$navActive('gallery.php')?>><?=e($t('gallery'))?></a><a href="<?=APP_URL?>/contact-us"<?=$navActive('contact.php')?>><?=e($t('contact'))?></a>
      <button type="button" data-search-open aria-controls="globalSearchOverlay" aria-expanded="false" aria-label="Search ATACJL" title="Search ATACJL" class="nav-search-trigger"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg><span class="sr-only">Search</span></button>
      <button type="button" data-theme-toggle aria-label="Color theme: System" title="Color theme: System" class="nav-search-trigger nav-theme-trigger"><svg class="theme-glyph theme-glyph-light" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4"></path></svg><svg class="theme-glyph theme-glyph-dark" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 13.2A8.5 8.5 0 1 1 10.8 3.5a6.8 6.8 0 0 0 9.7 9.7z"></path></svg><svg class="theme-glyph theme-glyph-system" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"></circle><path d="M12 3.5a8.5 8.5 0 0 1 0 17z" fill="currentColor"></path></svg><span data-theme-icon hidden></span><span data-theme-label class="sr-only">System</span></button>
      <button type="button" role="switch" aria-checked="false" data-style-switch class="style-switch" aria-label="New look" title="Try the new look">
        <span class="style-switch-text">New look</span>
        <span class="style-switch-track" aria-hidden="true">
          <span class="style-switch-on">ON</span>
          <span class="style-switch-knob">
            <svg class="style-switch-icon style-switch-icon-classic" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/></svg>
            <svg class="style-switch-icon style-switch-icon-new" viewBox="0 0 24 24"><path d="M12 2.5l2.6 6.4 6.9.5-5.3 4.4 1.7 6.7L12 16.7l-5.9 3.8 1.7-6.7-5.3-4.4 6.9-.5z"/></svg>
          </span>
          <span class="style-switch-burst"><i></i><i></i><i></i></span>
        </span>
      </button>
      <?php if($u):?><div class="user-menu"><button type="button" aria-label="Open account menu" aria-expanded="false" class="user-menu-toggle"><?php if($avatar):?><img class="user-avatar" src="<?=e($avatar)?>" alt="" width="400" height="400" loading="lazy" decoding="async"><?php else:?><span class="user-avatar-initials"><?=e($initials)?></span><?php endif;?></button><div class="user-menu-panel"><div class="user-menu-header"><?php if($avatar):?><img class="user-avatar user-avatar-large" src="<?=e($avatar)?>" alt="" width="400" height="400" loading="lazy" decoding="async"><?php else:?><span class="user-avatar-initials user-avatar-large"><?=e($initials)?></span><?php endif;?><div><strong><?=e($name?:'User')?></strong><small><?=e(ucfirst((string)$u['role']))?></small></div></div><a href="<?=APP_URL?>/member/index.php"><?=e($t('dashboard'))?></a><a href="<?=APP_URL?>/member/profile.php"><?=e($t('profile'))?></a><?php if($u['role']==='admin'):?><a href="<?=APP_URL?>/admin/index.php"><?=e($t('admin'))?></a><?php endif;?><form method="post" action="<?=APP_URL?>/logout" class="inline"><?=csrfField()?><button type="submit" class="link-btn"><?=e($t('logout'))?></button></form></div></div><?php else:?><a class="nav-join" href="<?=APP_URL?>/sign-in"><?=e($t('signin'))?></a><?php endif;?>
    </nav>
  </div>
</header>
<main id="main-content" tabindex="-1" class="site-main">
<?=$previewNotice??''?><?=$verifyNoticeHtml?>
<?php if($flashItems):?>
  <div aria-live="polite" class="flash-stack global-flash-stack container">
    <?php foreach($flashItems as $f): $flashType=in_array((string)($f[0]??''),['success','error','info'],true)?(string)$f[0]:'info'; ?>
      <div class="inline-flash <?=e($flashType)?>" role="<?=$flashType==='error'?'alert':'status'?>" aria-live="<?=$flashType==='error'?'assertive':'polite'?>"><?=e((string)($f[1]??''))?></div>
    <?php endforeach;?>
  </div>
<?php endif;?>
<?php endif; ?>

<div class="search-overlay" id="globalSearchOverlay" data-search-overlay
     data-search-endpoint="<?=APP_URL?>/api/search-suggest"
     data-search-url="<?=APP_URL?>/search"
     aria-hidden="true" hidden>
  <div data-search-close class="search-overlay-scrim"></div>
  <section role="dialog" aria-modal="true" aria-labelledby="globalSearchTitle" class="search-overlay-panel">
    <header class="search-overlay-topbar">
      <a class="search-overlay-brand" href="<?=APP_URL?>/welcome" aria-label="ATACJL home">
        <img src="<?=APP_URL?>/assets/images/logo-transparent-25.png" alt="" width="192" height="192" loading="eager" decoding="async">
        <span>ATACJL</span>
      </a>
      <form class="search-overlay-form" id="globalSearchForm" action="<?=APP_URL?>/search" method="get" role="search">
        <svg viewBox="0 0 24 24" aria-hidden="true" class="search-overlay-icon"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
        <label for="globalSearchInput" class="sr-only">Search ATACJL</label>
        <input id="globalSearchInput" type="search" name="q" value="<?=e((string)($_GET['q']??''))?>" placeholder="Search projects, news, events and more…" autocomplete="off" spellcheck="false" minlength="2">
        <input type="hidden" name="type" id="globalSearchType" value="all">
        <button type="submit" class="search-overlay-submit">Search</button>
      </form>
      <button type="button" data-search-close aria-label="Close search" title="Close search" class="search-overlay-close">×</button>
    </header>
    <div class="search-overlay-content">
      <div class="search-overlay-intro"><div><p class="eyebrow">ATACJL DISCOVERY</p><h2 id="globalSearchTitle">What are you looking for?</h2><p>Search across the association's activities, updates and community.</p></div><span class="search-key-hint"><kbd>ESC</kbd> to close</span></div>
      <div role="group" aria-label="Filter search results" class="search-filter-row">
        <button type="button" data-search-filter="all" aria-pressed="true" class="search-filter is-active">All</button>
        <button type="button" data-search-filter="projects" aria-pressed="false" class="search-filter">Projects</button>
        <button type="button" data-search-filter="news" aria-pressed="false" class="search-filter">News</button>
        <button type="button" data-search-filter="events" aria-pressed="false" class="search-filter">Events</button>
        <button type="button" data-search-filter="gallery" aria-pressed="false" class="search-filter">Gallery</button>
        <?php if($u&&in_array((string)($u['role']??''),['member','admin'],true)):?><button type="button" data-search-filter="members" aria-pressed="false" class="search-filter">Members</button><?php endif;?>
      </div>
      <div data-search-status aria-live="polite" class="search-results-status">Type at least two characters to start searching.</div>
      <div data-search-results aria-live="polite" aria-busy="false" class="search-results-live"></div>
      <div class="search-overlay-bottom"><span data-search-count></span><a data-search-see-all href="<?=APP_URL?>/search" hidden>See all results <span aria-hidden="true">→</span></a></div>
    </div>
  </section>
</div>

