-- Associations domain: the associations and institutions of the freguesia
-- (clubs, bands, scouts, parents' associations, social institutions), each a
-- card on /associacoes: the logo (App\Core\Files\Photos, one), the kind, what
-- it does, the contacts and, when it has one, the seat with its point on the
-- map of the freguesia. A longer text gives it its own page.

CREATE TABLE `associations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `slug` varchar(160) NOT NULL,
  `name` varchar(150) NOT NULL,
  -- sport, culture, scouts, parents, social, youth, religious, other
  -- (Associations::KINDS).
  `kind` varchar(20) NOT NULL,
  -- One sentence: what it does (the card, the search, the sharing).
  `summary` varchar(300) DEFAULT NULL,
  -- Plain text, paragraphs separated by an empty line; with it, the
  -- association has its own page.
  `description` text DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  -- The seat (address or directions).
  `address` varchar(200) DEFAULT NULL,
  -- WGS84; both or none.
  `latitude` decimal(9,6) DEFAULT NULL,
  `longitude` decimal(9,6) DEFAULT NULL,
  -- Order on the page (smaller first), then the name.
  `position` smallint unsigned NOT NULL DEFAULT 0,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `associations_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `associations_tenant_id_slug` (`tenant_id`, `slug`),
  KEY `associations_tenant_id_published_kind` (`tenant_id`, `published`, `kind`),
  CONSTRAINT `associations_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
