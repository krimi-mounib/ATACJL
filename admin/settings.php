<?php
declare(strict_types=1);
require_once __DIR__.'/_common.php';

$groups = [
 'contact'=>[
  'label'=>'Contact information',
  'description'=>'The public contact details displayed on the Contact page.',
  'fields'=>[
   'address'=>['label'=>'Address','type'=>'textarea'],
   'phone'=>['label'=>'Phone number','type'=>'text'],
   'email'=>['label'=>'Public contact email','type'=>'email'],
  ],
 ],
 'social'=>[
  'label'=>'Social links & map',
  'description'=>'Only valid links are displayed publicly. Leave a social link empty to hide it.',
  'fields'=>[
   'social_facebook'=>['label'=>'Facebook URL','type'=>'url'],
   'social_instagram'=>['label'=>'Instagram URL','type'=>'url'],
   'social_youtube'=>['label'=>'YouTube URL','type'=>'url'],
   'map_embed_url'=>['label'=>'Map embed URL','type'=>'url'],
  ],
 ],
];

if(post()){
 verifyCsrf();
 $pdo=null;
 try{
  $values=[];
  foreach($groups as $group){
   foreach($group['fields'] as $key=>$definition)$values[$key]=clean($key,10000);
  }
  if(($values['email']??'')!==''&&!filter_var($values['email'],FILTER_VALIDATE_EMAIL))throw new RuntimeException('Enter a valid public contact email address.');
  foreach(['social_facebook'=>'Facebook URL','social_instagram'=>'Instagram URL','social_youtube'=>'YouTube URL','map_embed_url'=>'Map embed URL'] as $key=>$label){
   $url=trim((string)($values[$key]??''));
   if($url==='')continue;
   $scheme=strtolower((string)parse_url($url,PHP_URL_SCHEME));
   if(!filter_var($url,FILTER_VALIDATE_URL)||!in_array($scheme,['http','https'],true))throw new RuntimeException($label.' must be a complete HTTP or HTTPS URL.');
  }
  $pdo=db();
  $pdo->beginTransaction();
  $save=$pdo->prepare('INSERT INTO site_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
  foreach($values as $key=>$value)$save->execute([$key,$value]);
  adminAudit('update','site_settings',null,['keys'=>array_keys($values)]);
  $pdo->commit();
  flash('success','Site settings saved successfully.');
  redirect('settings.php');
 }catch(Throwable $exception){
  if($pdo instanceof PDO && $pdo->inTransaction())$pdo->rollBack();
  error_log('ATACJL site settings save failed: '.$exception->getMessage());
  flash('error',$exception instanceof RuntimeException?$exception->getMessage():'Site settings could not be saved. Your previous values have been kept; please try again.');
  redirect('settings.php');
 }
}

$settings=[];
foreach(db()->query('SELECT setting_key,setting_value FROM site_settings')->fetchAll() as $row)$settings[$row['setting_key']]=$row['setting_value'];
$pageTitle='Site settings';
require dirname(__DIR__).'/includes/header.php';
?>
<section class="section"><div class="container">
 <div class="section-head"><div><p class="eyebrow">Administration</p><h1 class="section-title">Site settings</h1><p class="copy">Manage the public contact details, external links and map displayed across the website.</p></div></div>
 <form  method="post" data-disable-on-submit class="form-shell page-editor-shell atacjl-style-3">
  <?=csrfField()?>
  <?php foreach($groups as $groupKey=>$group):?>
   <section class="page-editor-group atacjl-style-4" >
    <div class="admin-panel-head"><div><p class="eyebrow"><?=e(strtoupper($groupKey))?></p><h2><?=e($group['label'])?></h2><p class="muted"><?=e($group['description'])?></p></div></div>
    <div class="grid-2">
     <?php foreach($group['fields'] as $key=>$definition):$value=(string)($settings[$key]??'');?>
      <div class="field"><label for="setting-<?=e($key)?>"><?=e($definition['label'])?></label>
       <?php if($definition['type']==='textarea'):?><textarea id="setting-<?=e($key)?>" name="<?=e($key)?>" rows="3"><?=e($value)?></textarea>
       <?php else:?><input id="setting-<?=e($key)?>" type="<?=e($definition['type'])?>" name="<?=e($key)?>" value="<?=e($value)?>" <?=in_array($definition['type'],['email','url'],true)?'inputmode="'.($definition['type']==='email'?'email':'url').'"':''?>><?php endif;?>
      </div>
     <?php endforeach;?>
    </div>
   </section>
  <?php endforeach;?>
  <button type="submit" class="btn primary">Save site settings</button>
 </form>

</div></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
