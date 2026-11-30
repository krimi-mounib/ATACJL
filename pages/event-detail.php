<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/functions.php';
$id=(int)($_GET['id']??0);
$s=db()->prepare('SELECT * FROM events WHERE id=?'.(canPreviewContent()?'':' AND '.visibleSql('events')));$s->execute([$id]);$event=$s->fetch();
if(!$event){http_response_code(404);$pageTitle='Event not found';require dirname(__DIR__).'/includes/header.php';?><section class="section"><div class="container empty-state"><span class="empty-icon">⌁</span><h1>Event not found</h1><p>This event may have been removed or is no longer published.</p><a class="btn primary" href="<?=APP_URL?>/upcoming-events">Browse events</a></div></section><?php require dirname(__DIR__).'/includes/footer.php';exit;}
$error='';
if(post()){
  verifyCsrf();
  if(isset($_POST['action'])&&$_POST['action']==='rsvp'){
    $u=requireVerifiedUser();
    $pdo=db();
    try{
      $pdo->beginTransaction();
      // Lock the event row while checking capacity to avoid oversubscribing concurrent requests.
      $locked=$pdo->prepare('SELECT capacity FROM events WHERE id=? AND is_published=1 AND event_date>=CURDATE() FOR UPDATE');
      $locked->execute([$id]);$freshEvent=$locked->fetch();
      if(!$freshEvent)throw new RuntimeException('This event is no longer available for registration.');
      $already=$pdo->prepare('SELECT id FROM event_rsvps WHERE event_id=? AND user_id=? LIMIT 1');
      $already->execute([$id,$u['id']]);
      if($already->fetch())throw new RuntimeException('You are already registered for this event.');
      if($freshEvent['capacity']!==null&&(int)$freshEvent['capacity']>0){
        $count=$pdo->prepare('SELECT COUNT(*) FROM event_rsvps WHERE event_id=?');$count->execute([$id]);
        if((int)$count->fetchColumn()>=(int)$freshEvent['capacity'])throw new RuntimeException('This event is full.');
      }
      // event_rsvps has four columns in this insert; the previous five-placeholder statement failed.
      $insert=$pdo->prepare('INSERT INTO event_rsvps(event_id,user_id,name,email) VALUES(?,?,?,?)');
      $insert->execute([$id,$u['id'],$u['full_name'],$u['email']]);
      $pdo->commit();
      sendRsvpConfirmation($id,$u);
      flash('success','Your place has been reserved. Your registration is confirmed.'.(emailIsDeliverable((string)$u['email'])?' A confirmation email is on its way.':''));
      redirect('event?id='.$id);
    }catch(Throwable $e){
      if($pdo->inTransaction())$pdo->rollBack();
      if($e instanceof RuntimeException){$error=$e->getMessage();}
      elseif($e instanceof PDOException&&((string)($e->errorInfo[0]??$e->getCode()))==='23000'){$error='You are already registered for this event.';}
      else{error_log('Event RSVP failed: '.$e->getMessage());$error='We could not complete your registration. Please try again.';}
    }
  }elseif(isset($_POST['cancel_rsvp'])){
    $u=requireVerifiedUser();
    $del=db()->prepare('DELETE FROM event_rsvps WHERE event_id=? AND user_id=? AND EXISTS(SELECT 1 FROM events WHERE id=? AND event_date>=CURDATE())');
    $del->execute([$id,$u['id'],$id]);
    flash($del->rowCount()?'success':'error',$del->rowCount()?'Your registration has been cancelled. Your place is free for someone else.':'We could not find an active registration to cancel.');
    redirect('event?id='.$id);
  }elseif(isset($_POST['like'])){
    toggleLike('event',$id);
    redirect('event?id='.$id);
  }elseif(isset($_POST['comment'])){
    $u=requireVerifiedUser();$body=clean('body',2000);
    if($body!==''){db()->prepare('INSERT INTO comments(user_id,content_type,content_id,body) VALUES(?,?,?,?)')->execute([$u['id'],'event',$id,$body]);notifyNewComment($u,'event',$id,$body);}
    redirect('event?id='.$id.'#discussion');
  }
}
$comments=commentsFor('event',$id);
$rsvpCountStmt=db()->prepare('SELECT COUNT(*) FROM event_rsvps WHERE event_id=?');$rsvpCountStmt->execute([$id]);$rsvpCount=(int)$rsvpCountStmt->fetchColumn();
$alreadyRegistered=false;
if($user=currentUser()){$mine=db()->prepare('SELECT id FROM event_rsvps WHERE event_id=? AND user_id=? LIMIT 1');$mine->execute([$id,$user['id']]);$alreadyRegistered=(bool)$mine->fetchColumn();}
$pastEvent=$event['event_date']<date('Y-m-d');
$full=$event['capacity']!==null&&(int)$event['capacity']>0&&$rsvpCount>=(int)$event['capacity'];
$pageTitle=localTitle($event);$pageDescription=contentMetaDescription($event,'description');$previewNotice=previewNoticeFor('events',$event);$pageImage=(string)($event['featured_image']??'');require dirname(__DIR__).'/includes/header.php';
?>
<section class="journal-detail-page journal-event-detail"><div class="container">
  <nav aria-label="Breadcrumb" class="journal-breadcrumb"><a href="<?=APP_URL?>/welcome">Home</a><span>/</span><a href="<?=APP_URL?>/upcoming-events">Events</a><span>/</span><span><?=e(date('M j, Y',strtotime($event['event_date'])))?></span></nav>
  <header class="journal-event-detail-heading"><p class="eyebrow">ATACJL EVENT <span class="journal-head-rule"></span> <?=e(date('l, F j, Y',strtotime($event['event_date'])))?></p><h1><?=e(localTitle($event))?></h1><p><?=e(contentSummary($event,'description',350))?></p></header>
  <?php if(!empty($event['featured_image'])):?><figure class="journal-detail-cover"><img src="<?=e($event['featured_image'])?>" alt="<?=e(localTitle($event))?>" width="1200" height="800" loading="lazy" decoding="async"><figcaption><span>ATACJL / COMMUNITY PROGRAMME</span><span><?=e((string)$event['location'])?></span></figcaption></figure><?php else:?><div class="journal-event-art"><span>ATACJL</span><small>MEET · LEARN · PARTICIPATE</small></div><?php endif;?>
  <div class="journal-event-detail-grid"><article class="journal-prose journal-event-description"><p class="journal-prose-kicker">ABOUT THIS EVENT</p><?=richText(localDescription($event))?></article>
    <aside class="journal-event-summary"><p class="eyebrow">EVENT DETAILS</p><div class="journal-event-fact"><small>DATE</small><strong><?=e(date('l, F j, Y',strtotime($event['event_date'])))?></strong></div><div class="journal-event-fact"><small>TIME</small><strong><?=e(substr((string)$event['event_time'],0,5))?></strong></div><div class="journal-event-fact"><small>LOCATION</small><strong><?=e((string)$event['location'])?></strong></div><div class="journal-event-fact"><small>AVAILABILITY</small><strong><?=$event['capacity']?max(0,(int)$event['capacity']-$rsvpCount).' places remaining':'Open registration'?></strong></div><div class="journal-capacity-track"><span class="capacity-progress-<?=($event['capacity']&&((int)$event['capacity']>0))?min(100,(int)(round(($rsvpCount/(int)$event['capacity'])*100/5)*5)):0?>"></span></div><p class="journal-summary-note"><?=$rsvpCount?> <?=($rsvpCount===1)?'person has':'people have'?> registered.</p>
      <?php if($pastEvent):?><div class="journal-registration-state is-closed"><strong>Event has ended</strong><span>Registration is closed.</span></div><?php elseif($alreadyRegistered):?><div class="journal-registration-state"><strong>✓ You're registered</strong><span>Your place is reserved.</span><form method="post" class="cancel-rsvp-form"><?=csrfField()?><input type="hidden" name="cancel_rsvp" value="1"><button type="submit" data-confirm="Cancel your registration for this event?" class="journal-text-action">Cancel my registration</button></form></div><?php elseif($full):?><div class="journal-registration-state is-closed"><strong>Event is full</strong><span>Registration has reached capacity.</span></div><?php elseif(currentUser()&&((int)currentUser()['email_verified']||currentUser()['role']==='admin')):?><form method="post" class="journal-rsvp-form"><?=csrfField()?><input type="hidden" name="action" value="rsvp"><button type="submit" class="journal-button journal-button-red">Reserve my place ↗</button><small>You'll receive an on-screen confirmation.</small></form><?php elseif(currentUser()):?><p class="journal-summary-note">Your account must be verified before you can register.</p><?php else:?><a class="journal-button journal-button-red" href="<?=APP_URL?>/sign-in">Sign in to RSVP ↗</a><p class="journal-summary-note">New to ATACJL? <a href="<?=APP_URL?>/create-account">Create an account</a>.</p><?php endif;?>
      <?php if($error):?><div role="alert" class="inline-flash error"><?=e($error)?></div><?php endif;?>
    </aside>
  </div>
  <div class="journal-detail-actions"><form method="post"><?=csrfField()?><button name="like" value="1" class="journal-like-button">♡ Like <span><?=likeCount('event',$id)?></span></button></form><a class="journal-text-action" href="<?=APP_URL?>/upcoming-events">← All events</a></div>
  <?php $shareUrl=APP_URL.'/event?id='.(int)$event['id'];
    $evStart=new DateTimeImmutable($event['event_date'].' '.(trim((string)$event['event_time'])!==''?$event['event_time']:'00:00:00'),new DateTimeZone('Africa/Tunis'));
    $evImage=trim((string)($event['featured_image']??''));
    echo jsonLdScript(array_filter(['@context'=>'https://schema.org','@type'=>'Event','name'=>localTitle($event),'startDate'=>$evStart->format('c'),'endDate'=>$evStart->modify('+2 hours')->format('c'),'eventAttendanceMode'=>'https://schema.org/OfflineEventAttendanceMode','eventStatus'=>'https://schema.org/EventScheduled','location'=>['@type'=>'Place','name'=>(string)$event['location'],'address'=>(string)$event['location']],'image'=>filter_var($evImage,FILTER_VALIDATE_URL)?[$evImage]:null,'organizer'=>['@type'=>'Organization','name'=>APP_NAME,'url'=>APP_URL],'url'=>$shareUrl])); ?>
  <div class="container"><?=shareRow($shareUrl,localTitle($event),APP_URL.'/event.ics?id='.(int)$event['id'])?></div>
  <section id="discussion" class="journal-discussion"><div class="journal-discussion-heading"><div><p class="eyebrow">COMMUNITY</p><h2>Talk about this event.</h2></div><span><?=count($comments)?> comments</span></div><?php if(currentUser()&&((int)currentUser()['email_verified']||currentUser()['role']==='admin')):?><form method="post" class="journal-comment-form"><?=csrfField()?><label for="event-comment">Leave a comment</label><textarea id="event-comment" name="body" maxlength="2000" placeholder="Share a comment or question…" required></textarea><button name="comment" value="1" class="journal-button journal-button-red">Post comment ↗</button></form><?php else:?><p class="journal-discussion-note">Sign in with a verified account to join the discussion. <a href="<?=APP_URL?>/sign-in">Sign in</a>.</p><?php endif;?><?php if($comments):?><div class="journal-comment-list"><?php foreach($comments as $comment):?><article><div class="journal-comment-author"><strong><?=e($comment['full_name'])?></strong><time><?=e(date('M j, Y',strtotime($comment['created_at'])))?></time></div><p><?=nl2br(e($comment['body']))?></p></article><?php endforeach;?></div><?php else:?><p class="journal-discussion-empty">No comments yet. Start the conversation.</p><?php endif;?></section>
</div></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
