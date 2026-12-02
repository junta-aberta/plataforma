-- Highlights domain: images with a title and a link at the top of the home
-- page, in the order the junta chooses.

CREATE TABLE `highlights` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `title` varchar(150) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  -- A path of the site (/agenda) or a full http(s) address.
  `link_url` varchar(500) NOT NULL,
  -- Public file (path relative to public/).
  `image_path` varchar(255) NOT NULL,
  `position` int unsigned NOT NULL DEFAULT 0,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `highlights_tenant_id_id` (`tenant_id`, `id`),
  KEY `highlights_tenant_id_published_position` (`tenant_id`, `published`, `position`),
  CONSTRAINT `highlights_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
