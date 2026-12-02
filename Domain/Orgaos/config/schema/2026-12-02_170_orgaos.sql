-- Orgaos domain: the members of the executivo and of the assembleia de
-- freguesia, per term of office. A new term never touches the previous ones:
-- the history stays public.

CREATE TABLE `office_terms` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- E.g. "2025–2029".
  `name` varchar(60) NOT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `office_terms_tenant_id_id` (`tenant_id`, `id`),
  KEY `office_terms_tenant_id_starts_on` (`tenant_id`, `starts_on`),
  CONSTRAINT `office_terms_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orgao_members` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `office_term_id` int unsigned NOT NULL,
  -- executivo or assembleia (glossary terms).
  `orgao` varchar(20) NOT NULL,
  `name` varchar(150) NOT NULL,
  -- E.g. Presidente, Secretário, Tesoureiro, Vogal, Presidente da Mesa.
  `role` varchar(100) NOT NULL,
  -- List or party it was elected by (optional).
  `party` varchar(100) DEFAULT NULL,
  -- Areas the member is responsible for (the executivo's pelouros).
  `responsibilities` varchar(500) DEFAULT NULL,
  -- Public file (path relative to public/), or empty.
  `photo_path` varchar(255) DEFAULT NULL,
  `position` int unsigned NOT NULL DEFAULT 0,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orgao_members_tenant_id_id` (`tenant_id`, `id`),
  KEY `orgao_members_tenant_id_term` (`tenant_id`, `office_term_id`, `orgao`, `position`),
  CONSTRAINT `orgao_members_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `orgao_members_term` FOREIGN KEY (`tenant_id`, `office_term_id`) REFERENCES `office_terms` (`tenant_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
