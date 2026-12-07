-- News: editorial workflow, as the posts of a CMS.
--
-- status: draft, pending (waiting for review), published (scheduled while
-- published_at is in the future) or private (published, only by its link).
-- trashed_at: in the trash (recoverable; emptied after News.trashDays); the
-- status stays, for the restore.
-- featured: shown large at the top of the highlights of the home page (one
-- at a time).
-- category_id: one of the tenant's news categories (news_categories).
-- author_id, updated_by: who created it and who changed it last.
-- The text becomes formatted (HTML, cleaned by App\Core\Content\RichText):
-- the existing plain text is converted into paragraphs.

CREATE TABLE `news_categories` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `name` varchar(80) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `position` int unsigned NOT NULL DEFAULT 0,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `news_categories_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `news_categories_tenant_id_slug` (`tenant_id`, `slug`),
  UNIQUE KEY `news_categories_tenant_id_name` (`tenant_id`, `name`),
  CONSTRAINT `news_categories_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `news_items`
  ADD COLUMN `status` varchar(20) NOT NULL DEFAULT 'draft' AFTER `body`,
  ADD COLUMN `trashed_at` datetime DEFAULT NULL AFTER `published_at`,
  ADD COLUMN `featured` tinyint(1) NOT NULL DEFAULT 0 AFTER `trashed_at`,
  ADD COLUMN `category_id` int unsigned DEFAULT NULL AFTER `featured`,
  ADD COLUMN `author_id` int unsigned DEFAULT NULL AFTER `category_id`,
  ADD COLUMN `updated_by` int unsigned DEFAULT NULL AFTER `author_id`,
  ADD KEY `news_items_tenant_id_status_published_at` (`tenant_id`, `status`, `published_at`),
  ADD KEY `news_items_tenant_id_category_id` (`tenant_id`, `category_id`),
  ADD KEY `news_items_tenant_id_author_id` (`tenant_id`, `author_id`),
  ADD KEY `news_items_tenant_id_updated_by` (`tenant_id`, `updated_by`),
  ADD CONSTRAINT `news_items_category` FOREIGN KEY (`tenant_id`, `category_id`) REFERENCES `news_categories` (`tenant_id`, `id`),
  ADD CONSTRAINT `news_items_author` FOREIGN KEY (`tenant_id`, `author_id`) REFERENCES `users` (`tenant_id`, `id`),
  ADD CONSTRAINT `news_items_updated_by` FOREIGN KEY (`tenant_id`, `updated_by`) REFERENCES `users` (`tenant_id`, `id`);

UPDATE `news_items` SET `status` = 'published' WHERE `published_at` IS NOT NULL;

UPDATE `news_items`
  SET `body` = CONCAT('<p>', REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(`body`), '\r\n', '\n'), '&', '&amp;'), '<', '&lt;'), '>', '&gt;'), '\n\n', '</p><p>'), '\n', '<br>'), '</p>')
  WHERE `body` IS NOT NULL AND TRIM(`body`) <> '';
