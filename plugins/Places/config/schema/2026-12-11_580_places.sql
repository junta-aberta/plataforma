-- Places domain: the places of interest of the freguesia (heritage, churches
-- and chapels, museums, nature, leisure, festivities), each with its page on
-- /locais: the text, the photos (App\Core\Files\Photos), the point on the
-- map, how to visit it, what there is on the spot and the contacts.

CREATE TABLE `places` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `slug` varchar(160) NOT NULL,
  `name` varchar(150) NOT NULL,
  -- heritage, religious, culture, nature, leisure, festivities, other
  -- (Places::CATEGORIES).
  `category` varchar(20) NOT NULL,
  -- One or two sentences, for the list, the search and the sharing.
  `summary` varchar(300) DEFAULT NULL,
  -- Plain text, paragraphs separated by an empty line.
  `description` text DEFAULT NULL,
  `address` varchar(200) DEFAULT NULL,
  -- WGS84; both or none.
  `latitude` decimal(9,6) DEFAULT NULL,
  `longitude` decimal(9,6) DEFAULT NULL,
  -- When and how to visit it (plain text): opening hours, free access,
  -- visits by appointment, the day of the festivity.
  `visiting` text DEFAULT NULL,
  -- Access for people with reduced mobility (plain text).
  `accessibility` text DEFAULT NULL,
  -- What there is on the spot: keys of Places::FACILITIES (JSON list).
  `facilities` json DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  -- Order on the page (smaller first), then the name.
  `position` smallint unsigned NOT NULL DEFAULT 0,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `places_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `places_tenant_id_slug` (`tenant_id`, `slug`),
  KEY `places_tenant_id_published_category` (`tenant_id`, `published`, `category`),
  CONSTRAINT `places_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
