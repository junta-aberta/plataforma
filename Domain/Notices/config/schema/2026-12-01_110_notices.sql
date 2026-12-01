-- Notices domain (general notices; not editais, which are legal publications).

CREATE TABLE `notices` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `title` varchar(200) NOT NULL,
  `body` text DEFAULT NULL,
  `urgent` tinyint(1) NOT NULL DEFAULT 0,
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notices_tenant_id_id` (`tenant_id`, `id`),
  KEY `notices_tenant_id_urgent_ends_at` (`tenant_id`, `urgent`, `ends_at`),
  CONSTRAINT `notices_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
