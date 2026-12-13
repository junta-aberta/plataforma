-- Personalities domain: the people who marked the freguesia (writers,
-- artists, sportspeople, benefactors, religious and public figures), each a
-- card on /personalidades: the photo (App\Core\Files\Photos, one), the years,
-- who they were and, with a biography, a page of their own.

CREATE TABLE `personalities` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `slug` varchar(160) NOT NULL,
  `name` varchar(150) NOT NULL,
  -- letters, arts, sport, benefactor, religious, public, science, other
  -- (Personalities::KINDS).
  `kind` varchar(20) NOT NULL,
  -- Years of birth and death (null: unknown, or still living).
  `born_year` smallint DEFAULT NULL,
  `died_year` smallint DEFAULT NULL,
  -- A living person is only shown with their consent (GDPR): the junta says
  -- it has it.
  `living_consent` tinyint(1) NOT NULL DEFAULT 0,
  -- One line: who they were (the card, the search, the sharing).
  `summary` varchar(300) DEFAULT NULL,
  -- The biography, plain text, paragraphs separated by an empty line; with
  -- it, the person has their own page.
  `biography` text DEFAULT NULL,
  -- Where the photo comes from and its licence (shown under it).
  `photo_credit` varchar(255) DEFAULT NULL,
  -- Order on the page (smaller first), then the name.
  `position` smallint unsigned NOT NULL DEFAULT 0,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personalities_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `personalities_tenant_id_slug` (`tenant_id`, `slug`),
  KEY `personalities_tenant_id_published_kind` (`tenant_id`, `published`, `kind`),
  CONSTRAINT `personalities_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
