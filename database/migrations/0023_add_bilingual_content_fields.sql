ALTER TABLE programs
  ADD COLUMN category_label_en VARCHAR(40) NULL AFTER category_label,
  ADD COLUMN title_en VARCHAR(160) NULL AFTER title,
  ADD COLUMN summary_en VARCHAR(400) NULL AFTER summary,
  ADD COLUMN tagline_en VARCHAR(220) NULL AFTER tagline,
  ADD COLUMN body_en MEDIUMTEXT NULL AFTER body,
  ADD COLUMN activities_en TEXT NULL AFTER activities;

ALTER TABLE program_photos
  ADD COLUMN caption_en VARCHAR(160) NULL AFTER caption;

ALTER TABLE posts
  ADD COLUMN title_en VARCHAR(190) NULL AFTER title,
  ADD COLUMN excerpt_en VARCHAR(300) NULL AFTER excerpt,
  ADD COLUMN content_en MEDIUMTEXT NULL AFTER content;

ALTER TABLE post_photos
  ADD COLUMN caption_en VARCHAR(160) NULL AFTER caption;

ALTER TABLE about_content
  ADD COLUMN story_en MEDIUMTEXT NULL AFTER story,
  ADD COLUMN vision_en TEXT NULL AFTER vision,
  ADD COLUMN mission_en TEXT NULL AFTER mission;

ALTER TABLE faqs
  ADD COLUMN question_en VARCHAR(300) NULL AFTER question,
  ADD COLUMN answer_en TEXT NULL AFTER answer;

ALTER TABLE about_gallery_photos
  ADD COLUMN caption_en VARCHAR(160) NULL AFTER caption;

ALTER TABLE batches
  ADD COLUMN registration_details_en TEXT NULL AFTER registration_details;

ALTER TABLE team_members
  ADD COLUMN role_en VARCHAR(120) NULL AFTER role,
  ADD COLUMN bio_en VARCHAR(400) NULL AFTER bio,
  ADD COLUMN long_bio_en TEXT NULL AFTER long_bio;
