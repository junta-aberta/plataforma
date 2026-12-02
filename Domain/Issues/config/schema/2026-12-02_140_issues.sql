-- Issues domain: problems reported by anyone (a hole in the road, a broken
-- street light), with photos. The reporter confirms the email through a link
-- before the issue reaches the junta; the same link follows the issue.

CREATE TABLE `issues` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- Number shown to people (n.º 12), per tenant.
  `number` int unsigned NOT NULL,
  `category` varchar(30) NOT NULL,
  `description` text NOT NULL,
  `address` varchar(255) NOT NULL,
  `landmark` varchar(255) DEFAULT NULL,
  -- From the browser's geolocation (WGS84), when the reporter gave it.
  `latitude` decimal(9,6) DEFAULT NULL,
  `longitude` decimal(9,6) DEFAULT NULL,
  `location_accuracy` int unsigned DEFAULT NULL,
  `reporter_name` varchar(150) NOT NULL,
  `reporter_email` varchar(254) NOT NULL,
  -- unconfirmed, open, in_progress, resolved, rejected.
  `status` varchar(20) NOT NULL DEFAULT 'unconfirmed',
  -- SHA-256 of the follow-up link's token (the token is only in the email).
  `token_hash` char(64) NOT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  -- Answer of the junta, shown to the reporter; notes only for the staff.
  `response` text DEFAULT NULL,
  `internal_notes` text DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `issues_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `issues_tenant_id_number` (`tenant_id`, `number`),
  UNIQUE KEY `issues_tenant_id_token_hash` (`tenant_id`, `token_hash`),
  KEY `issues_tenant_id_status_created` (`tenant_id`, `status`, `created`),
  CONSTRAINT `issues_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `issue_photos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `issue_id` int unsigned NOT NULL,
  `file_id` int unsigned NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `issue_photos_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `issue_photos_tenant_id_file_id` (`tenant_id`, `file_id`),
  KEY `issue_photos_tenant_id_issue_id` (`tenant_id`, `issue_id`),
  CONSTRAINT `issue_photos_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `issue_photos_issue` FOREIGN KEY (`tenant_id`, `issue_id`) REFERENCES `issues` (`tenant_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `issue_photos_file` FOREIGN KEY (`tenant_id`, `file_id`) REFERENCES `files` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
