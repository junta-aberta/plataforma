-- The caption of the photo at the top of the home page: optional, written by
-- the junta and shown over the photo. The description (cover_alt) is only the
-- alternative text, never shown on the screen.
ALTER TABLE `tenants`
  ADD COLUMN `cover_caption` varchar(200) DEFAULT NULL AFTER `cover_alt`;
