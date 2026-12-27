ALTER TABLE batches
  ADD COLUMN registration_details TEXT NULL AFTER google_form_url,
  ADD COLUMN deadline_at DATE NULL AFTER registration_details;
