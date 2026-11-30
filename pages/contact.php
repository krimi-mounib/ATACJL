<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/functions.php';
$error = '';
if (post()) {
    verifyCsrf();
    if (formHoneypotTriggered()) {
        flash('success', setting('contact_success_message', 'Your message has been received.'));
        redirect('contact-us');
    }
    if (formRateLimitExceeded('contact', 5, 60)) {
        $error = 'Too many message attempts from this connection. Please try again later.';
    } else {
        recordFormAttempt('contact');
        $name = clean('name', 150);
        $email = emailField('email');
        $subject = clean('subject', 190);
        $message = clean('message', 5000);
        if (!$name || !$email || !$subject || mb_strlen($message) < 5) {
            $error = setting('contact_validation_error', 'Please complete all fields with valid information.');
        } else {
            try {
                db()->prepare('INSERT INTO contact_submissions(name,email,subject,message,ip_address) VALUES(?,?,?,?,?)')->execute([$name, $email, $subject, $message, formClientFingerprint()]);
                notifyAdmin('New contact message: ' . mb_substr($subject, 0, 80), "From: $name <$email>\nSubject: $subject\n\n$message\n\nOpen the inbox: " . APP_URL . '/admin/messages.php', $email);
                flash('success', setting('contact_success_message', 'Your message has been received.'));
                redirect('contact-us');
            } catch (Throwable $exception) {
                error_log('ATACJL contact submission failed: ' . $exception->getMessage());
                $error = setting('contact_failure_message', 'The message could not be sent right now. Please try again later.');
            }
        }
    }
}
$pageTitle='Contact ATACJL';$pageDescription=setting('contact_intro','Have a question about a project, event, membership or volunteering? Send us a message.');
require dirname(__DIR__).'/includes/header.php';
?>
<section class="journal-page journal-contact-page">
  <div class="container journal-page-head journal-page-head-wide"><p class="eyebrow"><?=e(setting('contact_eyebrow','GET IN TOUCH'))?> <span class="journal-head-rule"></span> ATACJL / 07</p><h1><?=e(setting('contact_title','Talk to ATACJL.'))?></h1><p class="journal-page-deck"><?=e(setting('contact_intro','Have a question about a project, event, membership or volunteering? Send us a message and the team will review it.'))?></p></div>
  <div class="container contact-journal-layout">
    <aside class="contact-journal-aside"><p class="eyebrow"><?=e(setting('contact_info_eyebrow','CONTACT DETAILS'))?></p><h2><?=e(setting('contact_info_title',"We're here to help."))?></h2><p class="contact-aside-copy">A question, an idea, or a project you would like to discuss? Choose the way that works best for you.</p>
      <div class="contact-journal-details">
        <?php $contactNo=0; $address=trim(setting('address','Hammam Sousse, Sousse, Tunisia'));if($address!==''):?><div class="contact-journal-detail"><span>0<?=++$contactNo?></span><div><small><?=e(setting('contact_address_label','Address'))?></small><strong><?=nl2br(e($address))?></strong></div></div><?php endif;?>
        <?php $phone=trim(setting('phone',''));if($phone!==''):?><div class="contact-journal-detail"><span>0<?=++$contactNo?></span><div><small><?=e(setting('contact_phone_label','Phone'))?></small><strong><a href="tel:<?=e(preg_replace('/[^+0-9]/','',$phone)??$phone)?>"><?=e($phone)?></a></strong></div></div><?php endif;?>
        <?php $email=trim(setting('email','contact@atacjl.tn'));if($email!==''):?><div class="contact-journal-detail"><span>0<?=++$contactNo?></span><div><small><?=e(setting('contact_email_info_label','Email'))?></small><strong><a href="mailto:<?=e($email)?>"><?=e($email)?></a></strong></div></div><?php endif;?>
      </div>
      <?php $socialLinks=[];foreach(['facebook'=>'Facebook','instagram'=>'Instagram','youtube'=>'YouTube'] as $key=>$label){$url=trim(setting('social_'.$key,''));if($url!==''&&filter_var($url,FILTER_VALIDATE_URL))$socialLinks[$label]=$url;}if($socialLinks):?><div class="contact-journal-social"><span>FOLLOW THE ASSOCIATION</span><?php foreach($socialLinks as $label=>$url):?><a href="<?=e($url)?>" target="_blank" rel="noopener noreferrer"><?=e($label)?> ↗</a><?php endforeach;?></div><?php endif;?>
    </aside>
    <div class="contact-journal-form-wrap"><div class="contact-form-heading"><p class="eyebrow">SEND A NOTE</p><h2><?=e(setting('contact_form_title','Send a message'))?></h2><p><?=e(setting('contact_form_hint','Fields marked as required must be completed.'))?></p></div>
      <?php if($error):?><div role="alert" class="inline-flash error"><?=e($error)?></div><?php endif;?>
      <form method="post" class="contact-journal-form"><?=csrfField()?><?=formHoneypotField('contact-website')?>
        <div class="contact-journal-field-row"><div class="field"><label for="contact-name"><?=e(setting('contact_name_label','Name'))?></label><input id="contact-name" name="name" value="<?=e((string)($_POST['name']??''))?>" autocomplete="name" maxlength="150" required></div><div class="field"><label for="contact-email"><?=e(setting('contact_email_label','Email'))?></label><input id="contact-email" type="email" name="email" value="<?=e((string)($_POST['email']??''))?>" autocomplete="email" maxlength="190" required></div></div>
        <div class="field"><label for="contact-subject"><?=e(setting('contact_subject_label','Subject'))?></label><input id="contact-subject" name="subject" value="<?=e((string)($_POST['subject']??''))?>" maxlength="190" required></div>
        <div class="field"><label for="contact-message"><?=e(setting('contact_message_label','Message'))?></label><textarea id="contact-message" name="message" minlength="5" maxlength="5000" rows="7" required><?=e((string)($_POST['message']??''))?></textarea><small class="contact-field-note">Your message will be sent to the ATACJL team.</small></div>
        <button type="submit" class="journal-button journal-button-red"><?=e(setting('contact_submit_label','Send message'))?> <span aria-hidden="true">↗</span></button>
      </form>
    </div>
  </div>
  <?php if(setting('map_embed_url')):?><div class="container contact-map-editorial"><iframe src="<?=e(setting('map_embed_url'))?>" title="Map showing ATACJL location" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div><?php endif;?>
</section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
