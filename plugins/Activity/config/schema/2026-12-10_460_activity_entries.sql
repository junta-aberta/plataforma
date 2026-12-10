-- Activity domain: the work the junta did during the year (works, cleaning,
-- support given, events...), one entry per piece of work, with the day, the
-- place, a short text and an optional photo (the same image columns as the
-- news), shown on the public page /atividade and shared on social networks.

CREATE TABLE `activity_entries` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `title` varchar(150) NOT NULL,
  -- works, cleaning, support, events, other (ActivityEntries::CATEGORIES).
  `category` varchar(20) NOT NULL,
  -- Local date the work was done (or finished).
  `done_on` date NOT NULL,
  `place` varchar(150) DEFAULT NULL,
  -- Plain text, paragraphs separated by an empty line.
  `body` text DEFAULT NULL,
  -- Public file (path relative to public/), optional.
  `image_path` varchar(255) DEFAULT NULL,
  `image_alt` varchar(255) DEFAULT NULL,
  `image_decorative` tinyint(1) NOT NULL DEFAULT 0,
  `image_focus_x` tinyint unsigned NOT NULL DEFAULT 50,
  `image_focus_y` tinyint unsigned NOT NULL DEFAULT 50,
  `image_width` smallint unsigned DEFAULT NULL,
  `image_height` smallint unsigned DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  -- The freguesia's Facebook page (Activity\ActivityFacebook): marked to
  -- be posted, once, when it is on the site; the post or the error.
  `facebook_share` tinyint(1) NOT NULL DEFAULT 0,
  `facebook_post_id` varchar(100) DEFAULT NULL,
  `facebook_posted_at` datetime DEFAULT NULL,
  `facebook_error` varchar(500) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `activity_entries_tenant_id_id` (`tenant_id`, `id`),
  KEY `activity_entries_tenant_id_published_done_on` (`tenant_id`, `published`, `done_on`),
  KEY `activity_entries_tenant_id_category_done_on` (`tenant_id`, `category`, `done_on`),
  CONSTRAINT `activity_entries_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
