-- Outages domain: the planned cuts of electricity, water and others that
-- affect the freguesia, published by the junta, and the residents' email
-- subscriptions to be told of each new one.

CREATE TABLE `outages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- Outages::KINDS.
  `kind` varchar(20) NOT NULL,
  -- Streets, places or postcodes affected, as written for people.
  `area` text NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime DEFAULT NULL,
  -- Who cuts (E-REDES, the water company) and their reference or link.
  `operator` varchar(150) DEFAULT NULL,
  `source_url` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  -- When the subscribers were emailed (once per outage).
  `notified_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `outages_tenant_id_id` (`tenant_id`, `id`),
  KEY `outages_tenant_id_starts_at` (`tenant_id`, `starts_at`),
  CONSTRAINT `outages_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- An email subscribed to the outage notices: confirmed through the emailed
-- link; the same token (its hash) unsubscribes.
CREATE TABLE `outage_subscriptions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `email` varchar(254) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `outage_subscriptions_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `outage_subscriptions_tenant_id_email` (`tenant_id`, `email`),
  UNIQUE KEY `outage_subscriptions_tenant_id_token_hash` (`tenant_id`, `token_hash`),
  CONSTRAINT `outage_subscriptions_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
