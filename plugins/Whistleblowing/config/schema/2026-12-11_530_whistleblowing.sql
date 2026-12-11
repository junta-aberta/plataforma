-- Whistleblowing domain: the junta's internal reporting channel (Lei n.º
-- 93/2021, articles 8 to 11, 18 to 20). The reports and the messages between
-- the junta and whoever reported, who follows the report with its reference
-- and a key (only the key's hash is kept), named or anonymous. Only the
-- accounts with the permission whistleblowing/handle see them.

CREATE TABLE `whistleblowing_reports` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- Shown to whoever reported, with the key: random, unique per tenant.
  `reference` varchar(12) NOT NULL,
  -- The key to follow the report: only its hash.
  `access_hash` char(64) NOT NULL,
  -- online (the form), phone, meeting, email, post (Reports::CHANNELS).
  `channel` varchar(10) NOT NULL DEFAULT 'online',
  -- One of Reports::CATEGORIES.
  `category` varchar(40) NOT NULL,
  `description` text NOT NULL,
  -- Who is involved (optional).
  `involved` text DEFAULT NULL,
  -- Who reported, unless anonymous (all null then).
  `name` varchar(150) DEFAULT NULL,
  `email` varchar(254) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  -- received, in_progress, closed, dismissed (Reports::STATUSES).
  `status` varchar(12) NOT NULL DEFAULT 'received',
  -- UTC: when it arrived (for one recorded later, the day it was made).
  `received_at` datetime NOT NULL,
  -- When the junta told whoever reported that it arrived (7 days).
  `acknowledged_at` datetime DEFAULT NULL,
  -- The measures and their grounds, told to whoever reported (3 months).
  `measures` text DEFAULT NULL,
  `measures_at` datetime DEFAULT NULL,
  -- The result of the analysis, told when it is concluded.
  `result` text DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  -- Kept past the conservation period: pending judicial or administrative
  -- proceedings (article 20).
  `legal_hold` tinyint(1) NOT NULL DEFAULT 0,
  -- Recorded by an account of the junta (a report by phone or in a meeting).
  `created_by` int unsigned DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `whistleblowing_reports_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `whistleblowing_reports_tenant_id_reference` (`tenant_id`, `reference`),
  KEY `whistleblowing_reports_tenant_id_status` (`tenant_id`, `status`, `received_at`),
  CONSTRAINT `whistleblowing_reports_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `whistleblowing_messages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `report_id` int unsigned NOT NULL,
  -- reporter or junta.
  `author` varchar(10) NOT NULL,
  -- The account of the junta that wrote it.
  `user_id` int unsigned DEFAULT NULL,
  `body` text NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `whistleblowing_messages_tenant_id_id` (`tenant_id`, `id`),
  KEY `whistleblowing_messages_tenant_id_report_id` (`tenant_id`, `report_id`, `id`),
  CONSTRAINT `whistleblowing_messages_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `whistleblowing_messages_report` FOREIGN KEY (`tenant_id`, `report_id`) REFERENCES `whistleblowing_reports` (`tenant_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
