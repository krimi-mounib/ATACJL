-- ATACJL v18.1.3 consolidated fresh-install SQL
-- Select your assigned ATACJL database in phpMyAdmin BEFORE importing this file.
-- Database creation/selection is intentionally left to phpMyAdmin because shared hosts assign database names.
-- No DROP/TRUNCATE statements are included. Existing records are never intentionally deleted.
-- This file creates the current application schema and seeds editable public-page defaults.
-- It does NOT contain live users, projects, news, events, comments, RSVPs or gallery records:
-- those records were not present in the uploaded project ZIP/database source files.
-- Create the first administrator through scripts/create-admin.php (CLI) after installation.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(80) NULL UNIQUE,
 full_name VARCHAR(150) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('user','member','admin') NOT NULL DEFAULT 'user',
 email_verified TINYINT(1) NOT NULL DEFAULT 0,
 phone VARCHAR(40) NULL,
 occupation VARCHAR(150) NULL,
 bio TEXT NULL,
 profile_photo VARCHAR(1000) NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 is_banned TINYINT(1) NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 last_login DATETIME NULL,
 INDEX idx_users_role (role), INDEX idx_users_status (is_active,is_banned,email_verified)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS membership_applications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 motivation TEXT NOT NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 reviewed_by BIGINT UNSIGNED NULL,
 reviewed_at DATETIME NULL,
 admin_note TEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_membership_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS projects (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title_en VARCHAR(255) NOT NULL, title_fr VARCHAR(255) NOT NULL, title_ar VARCHAR(255) NOT NULL,
 title_de VARCHAR(255) NOT NULL, title_it VARCHAR(255) NOT NULL, title_es VARCHAR(255) NOT NULL,
 description_en LONGTEXT NOT NULL, description_fr LONGTEXT NOT NULL, description_ar LONGTEXT NOT NULL,
 description_de LONGTEXT NOT NULL, description_it LONGTEXT NOT NULL, description_es LONGTEXT NOT NULL,
 category VARCHAR(80) NOT NULL, status ENUM('active','completed') NOT NULL DEFAULT 'active',
 featured_image VARCHAR(1000) NULL, start_date DATE NULL, end_date DATE NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_projects_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS news (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title_en VARCHAR(255) NOT NULL, title_fr VARCHAR(255) NOT NULL, title_ar VARCHAR(255) NOT NULL,
 title_de VARCHAR(255) NOT NULL, title_it VARCHAR(255) NOT NULL, title_es VARCHAR(255) NOT NULL,
 body_en LONGTEXT NOT NULL, body_fr LONGTEXT NOT NULL, body_ar LONGTEXT NOT NULL,
 body_de LONGTEXT NOT NULL, body_it LONGTEXT NOT NULL, body_es LONGTEXT NOT NULL,
 category VARCHAR(80) NOT NULL, featured_image VARCHAR(1000) NULL, author_id BIGINT UNSIGNED NULL,
 published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, is_published TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_news_published (is_published,published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title_en VARCHAR(255) NOT NULL, title_fr VARCHAR(255) NOT NULL, title_ar VARCHAR(255) NOT NULL,
 title_de VARCHAR(255) NOT NULL, title_it VARCHAR(255) NOT NULL, title_es VARCHAR(255) NOT NULL,
 description_en LONGTEXT NOT NULL, description_fr LONGTEXT NOT NULL, description_ar LONGTEXT NOT NULL,
 description_de LONGTEXT NOT NULL, description_it LONGTEXT NOT NULL, description_es LONGTEXT NOT NULL,
 location VARCHAR(255) NOT NULL, event_date DATE NOT NULL, event_time TIME NOT NULL, capacity INT NULL,
 featured_image VARCHAR(1000) NULL, is_published TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS event_rsvps (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, event_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NULL,
 name VARCHAR(150) NOT NULL, email VARCHAR(190) NOT NULL, registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
 UNIQUE KEY uniq_event_user (event_id,user_id), INDEX idx_rsvp_event(event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS event_members (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, event_id BIGINT UNSIGNED NOT NULL, member_id BIGINT UNSIGNED NOT NULL,
 assigned_by BIGINT UNSIGNED NULL, assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE, FOREIGN KEY (member_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL, UNIQUE KEY uniq_event_member(event_id,member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gallery_albums (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255) NOT NULL, category VARCHAR(80) NOT NULL DEFAULT 'General',
 description TEXT NULL, featured_item_id BIGINT UNSIGNED NULL, created_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gallery_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, album_id BIGINT UNSIGNED NULL, image_path VARCHAR(1000) NOT NULL,
 caption_en VARCHAR(255) NULL, caption_fr VARCHAR(255) NULL, caption_ar VARCHAR(255) NULL, category VARCHAR(80) NOT NULL DEFAULT 'General',
 uploaded_by BIGINT UNSIGNED NULL, uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (album_id) REFERENCES gallery_albums(id) ON DELETE SET NULL, FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_gallery_album(album_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET @atacjl_gallery_fk_exists := (
  SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'fk_gallery_featured'
);
SET @atacjl_gallery_fk_sql := IF(
  @atacjl_gallery_fk_exists = 0,
  'ALTER TABLE gallery_albums ADD CONSTRAINT fk_gallery_featured FOREIGN KEY (featured_item_id) REFERENCES gallery_items(id) ON DELETE SET NULL',
  'SELECT 1'
);
PREPARE atacjl_gallery_fk_stmt FROM @atacjl_gallery_fk_sql;
EXECUTE atacjl_gallery_fk_stmt;
DEALLOCATE PREPARE atacjl_gallery_fk_stmt;

CREATE TABLE IF NOT EXISTS likes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
 content_type ENUM('project','news','event','gallery') NOT NULL, content_id BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uniq_like (user_id,content_type,content_id), FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_like_content (content_type,content_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
 content_type ENUM('project','news','event','gallery') NOT NULL, content_id BIGINT UNSIGNED NOT NULL,
 body TEXT NOT NULL, status ENUM('visible','hidden','pending') NOT NULL DEFAULT 'visible',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NULL,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, INDEX idx_comments_content (content_type,content_id,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS participation_claims (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, member_id BIGINT UNSIGNED NOT NULL, event_id BIGINT UNSIGNED NOT NULL,
 participation_date DATE NOT NULL, details TEXT NULL,
 status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending', verified_by BIGINT UNSIGNED NULL, verified_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (member_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
 FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL, UNIQUE KEY uniq_member_event (member_id,event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_submissions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL, email VARCHAR(190) NOT NULL,
 subject VARCHAR(190) NOT NULL, message TEXT NOT NULL, status ENUM('new','read','replied') NOT NULL DEFAULT 'new',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_contact_status_created (status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS volunteer_applications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(150) NOT NULL, email VARCHAR(190) NOT NULL,
 phone VARCHAR(40) NOT NULL, age INT NOT NULL, area_of_interest VARCHAR(120) NOT NULL, availability VARCHAR(120) NOT NULL,
 motivation TEXT NOT NULL, status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_volunteer_status_created (status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS team (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(150) NOT NULL,
 role VARCHAR(100) NOT NULL,
 bio TEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_team_name (full_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_settings (
 setting_key VARCHAR(100) PRIMARY KEY, setting_value LONGTEXT NOT NULL, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, admin_id BIGINT UNSIGNED NULL, action VARCHAR(100) NOT NULL, entity VARCHAR(100) NOT NULL,
 entity_id BIGINT UNSIGNED NULL, details JSON NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL, INDEX idx_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Administrator accounts are created securely with scripts/create-admin.php (CLI only).

INSERT INTO site_settings(setting_key,setting_value) VALUES
('site_name','ATACJL'),
('site_tagline','Culture · Youth · Community'),
('site_full_name','Tunisian Association for Cultural Animation, Youth and Recreation in Hammam Sousse'),
('address','Hammam Sousse, Sousse, Tunisia'),
('phone',''),
('email',''),
('social_facebook',''),('social_instagram',''),('social_youtube',''),('map_embed_url',''),
('home_welcome','Culture, youth and community in action.'),
('home_intro','Discover the projects, cultural activities and community initiatives bringing people together through ATACJL.'),
('about_history','ATACJL brings people together through cultural animation, youth engagement and recreational activities in Hammam Sousse. Its story is shaped by the people, partnerships and initiatives built over time.'),
('about_mission','Build inclusive cultural, youth and recreational opportunities with the community.'),
('about_values','Culture, youth development, participation, inclusion and recreation.'),
('home_eyebrow','ATACJL · Hammam Sousse, Tunisia'),
('home_cta_primary','Explore our projects'),
('home_cta_secondary','Get involved'),
('home_trust_line','A local community. Shared ideas. Meaningful participation.'),
('home_hero_note_one_title','Culture & creativity'),
('home_hero_note_one_text','Ideas brought to life together'),
('home_hero_note_two_title','Youth & participation'),
('home_hero_note_two_text','Make room for every voice'),
('home_stats_label_members','Active members'),
('home_stats_label_projects','Projects'),
('home_stats_label_events','Upcoming events'),
('home_stats_label_news','Published stories'),
('home_projects_eyebrow','Our work'),
('home_projects_title','Projects shaped by community.'),
('home_projects_intro','Explore initiatives and activities that create opportunities for culture, youth and shared experiences.'),
('home_projects_link','All projects'),
('home_news_eyebrow','Latest stories'),
('home_news_title','News from our community.'),
('home_news_intro','Updates, highlights and stories from the work taking place around ATACJL.'),
('home_news_link','All news'),
('home_events_eyebrow','Come together'),
('home_events_title','Be part of what''s next.'),
('home_events_intro','Take part in an event, meet the community, or contribute your time and ideas.'),
('home_events_link','View all events'),
('home_cta_eyebrow','Participate'),
('home_cta_title','Bring your time, skills and ideas.'),
('home_cta_intro','Communities grow when people take part. Find a way to contribute that fits you.'),
('home_cta_member_link','Become a member'),
('home_cta_volunteer_link','Volunteer with us'),
('about_intro','A community-oriented association in Hammam Sousse, bringing culture, youth engagement and recreation together through participation.'),
('about_purpose_eyebrow','OUR PURPOSE'),
('about_purpose_title','Creating space for people, ideas and shared experiences.'),
('about_purpose_text','ATACJL is a place to connect, contribute and take part in activities that strengthen community life.'),
('about_story_title','Our story'),
('about_mission_title','Our mission'),
('about_values_title','Our values'),
('about_cta_title','Interested in what we do?'),
('about_cta_text','Explore current projects or speak with the association about joining in.'),
('about_cta_projects_link','Explore projects'),
('about_cta_contact_link','Contact ATACJL'),
('projects_eyebrow','OUR WORK'),
('projects_title','Projects and initiatives.'),
('projects_intro','Discover initiatives creating opportunities for culture, youth and shared experiences.'),
('news_eyebrow','STORIES & UPDATES'),
('news_title','News from ATACJL.'),
('news_intro','Highlights, announcements and stories from the people and activities that make our community.'),
('events_eyebrow','MEET · LEARN · PARTICIPATE'),
('events_title','Events and activities.'),
('events_intro','Find a workshop, gathering or community activity and discover how to take part.'),
('gallery_eyebrow','MOMENTS & MEMORIES'),
('gallery_title','ATACJL in pictures.'),
('gallery_intro','A look at the people, gatherings and activities that bring the community together.'),
('contact_eyebrow','GET IN TOUCH'),
('contact_title','Talk to ATACJL.'),
('contact_intro','Have a question about a project, event, membership or volunteering? Send us a message and the team will review it.'),
('contact_form_title','Send a message'),
('contact_form_hint','Fields marked as required must be completed.'),
('contact_info_eyebrow','CONTACT DETAILS'),
('contact_info_title','We''re here to help.')
ON DUPLICATE KEY UPDATE setting_value = CASE WHEN TRIM(COALESCE(site_settings.setting_value,'')) = '' THEN VALUES(setting_value) ELSE site_settings.setting_value END;

-- Full public page copy defaults. Non-empty custom site_settings values are preserved.

-- ATACJL public page copy seed (data only; no CREATE/ALTER/DROP statements).
-- Safe to import more than once. Existing non-empty administrator edits are preserved.
-- Only missing or blank site_settings values are populated.
-- Import using phpMyAdmin after selecting the ATACJL database.
SET NAMES utf8mb4;

INSERT INTO site_settings (setting_key, setting_value) VALUES
  ('site_full_name', 'Tunisian Association for Cultural Animation, Youth and Recreation in Hammam Sousse'),
  ('site_tagline', 'Culture · Youth · Community'),
  ('footer_location', 'Hammam Sousse · Sousse · Tunisia'),
  ('footer_explore_title', 'Explore'),
  ('footer_about_link', 'About ATACJL'),
  ('footer_projects_link', 'Projects'),
  ('footer_events_link', 'Events'),
  ('footer_news_link', 'News & stories'),
  ('footer_gallery_link', 'Gallery'),
  ('footer_participate_title', 'Take part'),
  ('footer_member_link', 'Become a member'),
  ('footer_volunteer_link', 'Volunteer with us'),
  ('footer_contact_link', 'Contact ATACJL'),
  ('footer_register_link', 'Create an account'),
  ('footer_member_access_link', 'Member access'),
  ('home_eyebrow', 'ATACJL · HAMMAM SOUSSE, TUNISIA'),
  ('home_welcome', 'Welcome to ATACJL'),
  ('home_intro', 'A community platform connecting culture, youth, recreation and civic participation in Hammam Sousse.'),
  ('home_cta_primary', 'Explore our projects'),
  ('home_cta_secondary', 'Get involved'),
  ('home_trust_line', 'A local community. Shared ideas. Meaningful participation.'),
  ('home_hero_note_one_title', 'Culture & creativity'),
  ('home_hero_note_one_text', 'Ideas brought to life together'),
  ('home_hero_note_two_title', 'Youth & participation'),
  ('home_hero_note_two_text', 'Make room for every voice'),
  ('home_hero_art_caption', 'HAMMAM SOUSSE · TUNISIA'),
  ('home_stats_label_members', 'Active members'),
  ('home_stats_label_projects', 'Projects and initiatives'),
  ('home_stats_label_events', 'Upcoming activities'),
  ('home_stats_label_news', 'Published stories'),
  ('home_projects_eyebrow', 'OUR WORK'),
  ('home_projects_title', 'Projects shaped by community.'),
  ('home_projects_intro', 'Explore initiatives and activities that create opportunities for culture, youth and shared experiences.'),
  ('home_projects_link', 'All projects'),
  ('home_projects_card_link', 'Discover project'),
  ('home_projects_empty_title', 'Projects are on the way'),
  ('home_projects_empty_text', 'Check back soon to explore ATACJL''s latest community initiatives.'),
  ('home_news_card_link', 'Read story'),
  ('home_news_empty_title', 'Stories coming soon'),
  ('home_news_empty_text', 'New updates from ATACJL will appear here.'),
  ('home_news_eyebrow', 'LATEST STORIES'),
  ('home_news_title', 'News from our community.'),
  ('home_news_intro', 'Updates, highlights and stories from the people and activities around ATACJL.'),
  ('home_news_link', 'All news'),
  ('home_events_card_link', 'Event details'),
  ('home_events_empty_title', 'No upcoming events listed'),
  ('home_events_empty_text', 'Follow ATACJL updates and return to discover future activities.'),
  ('home_events_eyebrow', 'COME TOGETHER'),
  ('home_events_title', 'Be part of what''s next.'),
  ('home_events_intro', 'Take part in an event, meet the community, or contribute your time and ideas.'),
  ('home_events_link', 'View all events'),
  ('home_cta_eyebrow', 'PARTICIPATE'),
  ('home_cta_title', 'Bring your time, skills and ideas.'),
  ('home_cta_intro', 'Communities grow when people take part. Find a way to contribute that fits you.'),
  ('home_cta_member_link', 'Become a member'),
  ('home_cta_volunteer_link', 'Volunteer with us'),
  ('about_eyebrow', 'WHO WE ARE'),
  ('about_intro', 'A community-oriented association in Hammam Sousse, bringing culture, youth engagement and recreation together through participation.'),
  ('about_purpose_eyebrow', 'OUR PURPOSE'),
  ('about_purpose_title', 'Creating space for people, ideas and shared experiences.'),
  ('about_purpose_text', 'ATACJL is a place to connect, contribute and take part in activities that strengthen community life.'),
  ('about_story_title', 'Our story'),
  ('about_history', 'ATACJL is a community association based in Hammam Sousse. Through cultural animation, youth engagement and recreational activities, it creates opportunities for people to meet, share ideas and take part in community life. Its work is built through local participation and cooperation with partners.'),
  ('about_mission_title', 'Our mission'),
  ('about_mission', 'To encourage cultural expression, youth participation and inclusive recreational activities by creating spaces where community members can connect and contribute.'),
  ('about_values_title', 'Our values'),
  ('about_values', 'Culture, youth development, participation, inclusion, creativity, cooperation and recreation.'),
  ('about_cta_title', 'Interested in what we do?'),
  ('about_cta_text', 'Explore current projects or speak with the association about joining in.'),
  ('about_cta_projects_link', 'Explore projects'),
  ('about_cta_contact_link', 'Contact ATACJL'),
  ('projects_eyebrow', 'OUR WORK'),
  ('projects_title', 'Projects built with the community.'),
  ('projects_intro', 'Explore ATACJL''s cultural, youth and recreational initiatives. Each project starts with people, ideas and a shared desire to take part.'),
  ('projects_card_link', 'Explore project'),
  ('projects_started_label', 'Started'),
  ('projects_empty_title', 'Projects are on the way'),
  ('projects_empty_text', 'ATACJL''s project stories will appear here as they are published.'),
  ('projects_empty_link', 'Contact the association'),
  ('news_eyebrow', 'STORIES & UPDATES'),
  ('news_title', 'News from ATACJL.'),
  ('news_intro', 'Highlights, announcements and stories from the people and activities that make our community.'),
  ('news_card_link', 'Read story'),
  ('news_empty_title', 'Stories coming soon'),
  ('news_empty_text', 'When ATACJL publishes updates and community stories, you''ll find them here.'),
  ('news_empty_link', 'Explore our projects'),
  ('events_eyebrow', 'MEET · LEARN · PARTICIPATE'),
  ('events_title', 'Events and activities.'),
  ('events_intro', 'Find a workshop, gathering or community activity and discover how to take part.'),
  ('events_upcoming_title', 'Coming up'),
  ('events_upcoming_intro', 'Discover published activities and upcoming opportunities to meet.'),
  ('events_details_link', 'Event details'),
  ('events_capacity_label', 'Places available'),
  ('events_empty_title', 'No upcoming events'),
  ('events_empty_text', 'There are no published events scheduled right now. Explore past activities below and check back for future announcements.'),
  ('events_empty_link', 'Ask us about activities'),
  ('events_past_eyebrow', 'FROM THE ARCHIVE'),
  ('events_past_title', 'Past activities'),
  ('events_past_intro', 'A look back at published ATACJL events and community moments.'),
  ('gallery_eyebrow', 'MOMENTS & MEMORIES'),
  ('gallery_title', 'ATACJL in pictures.'),
  ('gallery_intro', 'A look at the people, gatherings and activities that bring the community together.'),
  ('gallery_empty_title', 'Our gallery is growing'),
  ('gallery_empty_text', 'Photos from ATACJL activities will appear here as albums and images are added.'),
  ('gallery_empty_link', 'Explore activities'),
  ('gallery_more_eyebrow', 'MORE MOMENTS'),
  ('gallery_more_title', 'More from ATACJL'),
  ('gallery_photo_singular', 'photo'),
  ('gallery_photo_plural', 'photos'),
  ('gallery_album_empty_title', 'No photos in this album yet'),
  ('gallery_album_empty_text', 'Images added to this album will be shown here.'),
  ('contact_eyebrow', 'GET IN TOUCH'),
  ('contact_title', 'Talk to ATACJL.'),
  ('contact_intro', 'Have a question about a project, event, membership or volunteering? Send us a message and the team will review it.'),
  ('contact_form_title', 'Send a message'),
  ('contact_form_hint', 'Complete the required fields and the ATACJL team will receive your message.'),
  ('contact_name_label', 'Full name'),
  ('contact_email_label', 'Email address'),
  ('contact_subject_label', 'Subject'),
  ('contact_message_label', 'Your message'),
  ('contact_submit_label', 'Send message'),
  ('contact_info_eyebrow', 'CONTACT DETAILS'),
  ('contact_info_title', 'We''re here to help.'),
  ('contact_address_label', 'Address'),
  ('contact_phone_label', 'Phone'),
  ('contact_email_info_label', 'Email'),
  ('contact_validation_error', 'Please complete all fields with valid information.'),
  ('contact_success_message', 'Your message has been received. Thank you for contacting ATACJL.'),
  ('contact_failure_message', 'The message could not be sent right now. Please try again later.')
ON DUPLICATE KEY UPDATE
  setting_value = CASE
    WHEN TRIM(COALESCE(site_settings.setting_value, '')) = '' THEN VALUES(setting_value)
    ELSE site_settings.setting_value
  END;

-- Repair only the exact temporary/test labels visible in the supplied screenshots.
-- Other custom administrator values are deliberately left untouched.
UPDATE site_settings
 SET setting_value = CASE setting_key
   WHEN 'home_stats_label_members' THEN 'Active members'
   WHEN 'home_stats_label_projects' THEN 'Projects and initiatives'
   WHEN 'home_stats_label_events' THEN 'Upcoming activities'
   WHEN 'home_stats_label_news' THEN 'Published stories'
   ELSE setting_value END
 WHERE (setting_key = 'home_stats_label_members' AND setting_value = 'Ahmed is the boss')
    OR (setting_key = 'home_stats_label_projects' AND setting_value = 'toi')
    OR (setting_key = 'home_stats_label_events' AND setting_value = 'eux')
    OR (setting_key = 'home_stats_label_news' AND setting_value = 'nos');

-- Restore the two exact temporary numeric headings shown on the Projects page screenshot.
-- This does not touch any differently worded custom titles.
UPDATE site_settings SET setting_value = 'OUR WORK' WHERE setting_key = 'projects_eyebrow' AND setting_value = '2000001';
UPDATE site_settings SET setting_value = 'Projects built with the community.' WHERE setting_key = 'projects_title' AND setting_value = '159159';

-- End of data-only seed.


-- Shared web/mobile sign-in throttling. Stores only SHA-256 fingerprints, never raw IPs or identifiers.
CREATE TABLE IF NOT EXISTS app_api_login_attempts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 identity_hash CHAR(64) NOT NULL,
 client_hash CHAR(64) NOT NULL,
 attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_app_api_login_window (identity_hash,client_hash,attempted_at),
 KEY idx_app_api_attempted (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Adds per-form spam throttling for contact, registration and volunteer submissions.
-- Safe to import repeatedly; does not modify existing application records.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS app_form_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  form_key VARCHAR(32) NOT NULL,
  client_hash CHAR(64) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_app_form_rate_window (form_key, client_hash, attempted_at),
  KEY idx_app_form_attempted (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- V18.6.0: link tokens (also created by Admin > System health > Repair database on older databases)
CREATE TABLE IF NOT EXISTS email_verification_tokens (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT(11) NOT NULL, token_hash VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL, used_at DATETIME NULL DEFAULT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_email_verification_tokens_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS password_reset_tokens (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT(11) NOT NULL, token_hash VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL, used_at DATETIME NULL DEFAULT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_password_reset_tokens_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- V18.7.0: content tools (summary, SEO description, project drafts/scheduling, gallery thumbnails)
ALTER TABLE news ADD COLUMN summary VARCHAR(400) NULL, ADD COLUMN meta_description VARCHAR(200) NULL;
ALTER TABLE projects ADD COLUMN summary VARCHAR(400) NULL, ADD COLUMN meta_description VARCHAR(200) NULL, ADD COLUMN is_published TINYINT(1) NOT NULL DEFAULT 1, ADD COLUMN published_at DATETIME NULL DEFAULT NULL;
ALTER TABLE events ADD COLUMN summary VARCHAR(400) NULL, ADD COLUMN meta_description VARCHAR(200) NULL;
ALTER TABLE gallery_items ADD COLUMN thumb_path VARCHAR(1000) NULL;
INSERT INTO site_settings(setting_key, setting_value) VALUES('content_tools_ready','1') ON DUPLICATE KEY UPDATE setting_value = '1';
