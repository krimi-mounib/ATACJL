<?php
$script=(string)($_SERVER['SCRIPT_NAME']??'');
if(str_contains($script,'/admin/')): ?>
    </main>
    <footer class="workspace-footer"><span>© <?=date('Y')?> ATACJL</span><span>Administration workspace · Hammam Sousse</span></footer>
  </div>
</div>
<?php elseif(str_contains($script,'/member/')): ?>
    </main>
    <footer class="workspace-footer"><span>© <?=date('Y')?> ATACJL</span><span>Member space · Hammam Sousse</span></footer>
  </div>
</div>
<?php else: ?>
</main>
<footer class="footer">
  <div class="container footer-grid">
    <div class="footer-about"><a class="footer-brand" href="<?=APP_URL?>/welcome"><img src="<?=APP_URL?>/assets/images/logo-transparent-25.png" alt="ATACJL logo" width="192" height="192" loading="eager" decoding="async"><span><strong>ATACJL</strong><small><?=e(setting('site_tagline','Culture · Youth · Community'))?></small></span></a><p><?=e(setting('site_full_name','Tunisian Association for Cultural Animation, Youth and Recreation in Hammam Sousse.'))?></p><p class="footer-location"><?=e(setting('footer_location','Hammam Sousse · Sousse · Tunisia'))?></p></div>
    <div><h4 role="heading" aria-level="2"><?=e(setting('footer_explore_title','Explore'))?></h4><a href="<?=APP_URL?>/about-atacjl"><?=e(setting('footer_about_link','About ATACJL'))?></a><a href="<?=APP_URL?>/our-projects"><?=e(setting('footer_projects_link','Projects'))?></a><a href="<?=APP_URL?>/upcoming-events"><?=e(setting('footer_events_link','Events'))?></a><a href="<?=APP_URL?>/latest-news"><?=e(setting('footer_news_link','News'))?></a><a href="<?=APP_URL?>/photo-gallery"><?=e(setting('footer_gallery_link','Gallery'))?></a></div>
    <div><h4 role="heading" aria-level="2"><?=e(setting('footer_participate_title','Take part'))?></h4><a href="<?=APP_URL?>/become-a-member"><?=e(setting('footer_member_link','Become a member'))?></a><a href="<?=APP_URL?>/volunteer"><?=e(setting('footer_volunteer_link','Volunteer'))?></a><a href="<?=APP_URL?>/contact-us"><?=e(setting('footer_contact_link','Contact'))?></a><a href="<?=APP_URL?>/create-account"><?=e(setting('footer_register_link','Create account'))?></a></div>
  </div>
  <div class="container footer-bottom"><span>© <?=date('Y')?> ATACJL · Hammam Sousse, Tunisia</span><span class="footer-legal"><a href="<?=APP_URL?>/privacy">Privacy</a> · <a href="<?=APP_URL?>/terms">Terms</a> · <a href="<?=APP_URL?>/feed.xml">RSS</a></span><a href="<?=APP_URL?>/sign-in"><?=e(setting('footer_member_access_link','Member access'))?></a></div>
</footer>
<?php endif; ?>
<script src="<?=APP_URL?>/assets/js/app.js?v=28" defer></script>
<script src="<?=APP_URL?>/assets/js/style-switch.js?v=2" defer></script>
<script src="<?=APP_URL?>/assets/js/motion.js?v=2" defer></script>
</body></html>
