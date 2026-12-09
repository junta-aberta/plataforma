-- News domain.

CREATE TABLE `news_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `title` varchar(200) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `summary` varchar(500) DEFAULT NULL,
  `body` mediumtext DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `news_items_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `news_items_tenant_id_slug` (`tenant_id`, `slug`),
  KEY `news_items_tenant_id_published_at` (`tenant_id`, `published_at`),
  CONSTRAINT `news_items_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
