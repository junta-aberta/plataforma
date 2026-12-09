-- Directory domain: entities and contacts of the freguesia (schools,
-- institutions and associations, pharmacies, useful and emergency contacts).

CREATE TABLE `directory_entries` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- emergency, useful, health, pharmacy, school, association, other (Directory.categories).
  `category` varchar(30) NOT NULL,
  `name` varchar(200) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `phone` varchar(60) DEFAULT NULL,
  `email` varchar(254) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `opening_hours` varchar(255) DEFAULT NULL,
  -- Shown in the "Contactos úteis" section of the home page.
  `on_home` tinyint(1) NOT NULL DEFAULT 0,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `position` int unsigned NOT NULL DEFAULT 0,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `directory_entries_tenant_id_id` (`tenant_id`, `id`),
  KEY `directory_entries_tenant_id_category` (`tenant_id`, `published`, `category`, `position`),
  CONSTRAINT `directory_entries_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
