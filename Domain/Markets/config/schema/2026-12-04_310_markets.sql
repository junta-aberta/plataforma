-- Markets domain: the fairs and periodic markets the junta organises
-- (artesanato, produtores, velharias), their dates, the map of stalls, and the
-- applications of the vendors (feirantes), which reach the junta through the
-- inbox and, once accepted, get a stall.

CREATE TABLE `markets` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `slug` varchar(200) NOT NULL,
  `name` varchar(150) NOT NULL,
  `summary` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `place` varchar(255) DEFAULT NULL,
  -- When it happens, as written for people ("último sábado de cada mês").
  `schedule` varchar(255) DEFAULT NULL,
  -- Fee per stall, information only (paid at the junta).
  `fee` varchar(150) DEFAULT NULL,
  -- Whether vendors can apply online, and until when (null: no limit).
  `applications_open` tinyint(1) NOT NULL DEFAULT 0,
  `applications_until` date DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `markets_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `markets_tenant_id_slug` (`tenant_id`, `slug`),
  CONSTRAINT `markets_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The days a market happens.
CREATE TABLE `market_dates` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `market_id` int unsigned NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `market_dates_tenant_id_id` (`tenant_id`, `id`),
  KEY `market_dates_tenant_id_starts_at` (`tenant_id`, `starts_at`),
  KEY `market_dates_tenant_id_market_id` (`tenant_id`, `market_id`),
  CONSTRAINT `market_dates_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `market_dates_market` FOREIGN KEY (`tenant_id`, `market_id`) REFERENCES `markets` (`tenant_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The stalls of a market (the map): a code painted on the ground and what it is.
CREATE TABLE `market_stalls` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `market_id` int unsigned NOT NULL,
  `code` varchar(20) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `market_stalls_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `market_stalls_tenant_id_market_id_code` (`tenant_id`, `market_id`, `code`),
  CONSTRAINT `market_stalls_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `market_stalls_market` FOREIGN KEY (`tenant_id`, `market_id`) REFERENCES `markets` (`tenant_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A vendor's application to a market. It reaches the junta when the email is
-- confirmed (confirmed_at) and is followed up in the inbox (type 'markets');
-- an accepted one gets a stall.
CREATE TABLE `market_applications` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- Number shown to people (candidatura n.º 12), per tenant.
  `number` int unsigned NOT NULL,
  `market_id` int unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `business_name` varchar(150) DEFAULT NULL,
  `email` varchar(254) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `tax_number` char(9) DEFAULT NULL,
  -- What is sold (Markets::PRODUCTS) and how, in the vendor's words.
  `product` varchar(30) NOT NULL,
  `description` text NOT NULL,
  `stall_id` int unsigned DEFAULT NULL,
  `token_hash` char(64) NOT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `market_applications_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `market_applications_tenant_id_number` (`tenant_id`, `number`),
  UNIQUE KEY `market_applications_tenant_id_token_hash` (`tenant_id`, `token_hash`),
  KEY `market_applications_tenant_id_market_id` (`tenant_id`, `market_id`),
  KEY `market_applications_tenant_id_confirmed_at` (`tenant_id`, `confirmed_at`),
  CONSTRAINT `market_applications_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `market_applications_market` FOREIGN KEY (`tenant_id`, `market_id`) REFERENCES `markets` (`tenant_id`, `id`),
  CONSTRAINT `market_applications_stall` FOREIGN KEY (`tenant_id`, `stall_id`) REFERENCES `market_stalls` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
