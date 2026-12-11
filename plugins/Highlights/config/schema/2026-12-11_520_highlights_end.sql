-- Highlights: an optional end (after it the highlight leaves the site by
-- itself and stays in the management as ended), when it was published (for
-- the review of the ones published for a long time without an end) and when
-- someone chose to keep it (the review comes back after the same time).
ALTER TABLE `highlights`
  ADD COLUMN `ends_at` datetime DEFAULT NULL AFTER `featured`,
  ADD COLUMN `published_at` datetime DEFAULT NULL AFTER `ends_at`,
  ADD COLUMN `kept_at` datetime DEFAULT NULL AFTER `published_at`,
  ADD KEY `highlights_tenant_id_published_ends_at` (`tenant_id`, `published`, `ends_at`);

-- The ones already published count from their creation.
UPDATE `highlights` SET `published_at` = COALESCE(`created`, UTC_TIMESTAMP()) WHERE `published` = 1;
