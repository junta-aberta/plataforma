-- Meetings domain: the meetings of the executivo (reuniões da junta) and the
-- sessions of the assembleia de freguesia, with the date, the place, the
-- agenda (ordem do dia) and, later, their documents: the convocation, the
-- minutes (ata) and others (private files, served while the meeting is
-- published).

CREATE TABLE `meetings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- executivo or assembleia (glossary terms, as in orgao_members.orgao).
  `orgao` varchar(20) NOT NULL,
  -- ordinary, extraordinary.
  `kind` varchar(20) NOT NULL DEFAULT 'ordinary',
  -- UTC.
  `starts_at` datetime NOT NULL,
  `place` varchar(200) NOT NULL,
  -- Open to the public (the sessions of the assembleia always are; the
  -- executivo has public meetings and others).
  `public` tinyint(1) NOT NULL DEFAULT 1,
  -- One item per line (ordem do dia).
  `agenda` text DEFAULT NULL,
  -- Free text for the public (e.g. when people may speak).
  `notes` text DEFAULT NULL,
  -- Cancelled or postponed: kept on the site, with the reason.
  `cancelled` tinyint(1) NOT NULL DEFAULT 0,
  `cancel_reason` varchar(255) DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 0,
  -- When each notice went to the subscriptions (MeetingNotices), once: the
  -- meeting is scheduled, the eve, cancelled, its minutes are published (UTC).
  `announced_at` datetime DEFAULT NULL,
  `reminded_at` datetime DEFAULT NULL,
  `cancellation_sent_at` datetime DEFAULT NULL,
  `minutes_sent_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `meetings_tenant_id_id` (`tenant_id`, `id`),
  KEY `meetings_tenant_id_published_starts_at` (`tenant_id`, `published`, `starts_at`),
  KEY `meetings_tenant_id_orgao_starts_at` (`tenant_id`, `orgao`, `starts_at`),
  CONSTRAINT `meetings_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Documents of a meeting: convocation, minutes (one of each) and others.
CREATE TABLE `meeting_files` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `meeting_id` int unsigned NOT NULL,
  -- convocation, minutes, other (MeetingFiles::KINDS).
  `kind` varchar(20) NOT NULL,
  `file_id` int unsigned NOT NULL,
  `position` int unsigned NOT NULL DEFAULT 0,
  -- Minutes that came from the documents: their title there, still a term of
  -- the search (App\Core\Content\Minutes::transfer()).
  `search_title` varchar(255) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `meeting_files_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `meeting_files_tenant_id_file_id` (`tenant_id`, `file_id`),
  KEY `meeting_files_tenant_id_meeting` (`tenant_id`, `meeting_id`, `kind`, `position`),
  CONSTRAINT `meeting_files_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `meeting_files_meeting` FOREIGN KEY (`tenant_id`, `meeting_id`) REFERENCES `meetings` (`tenant_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `meeting_files_file` FOREIGN KEY (`tenant_id`, `file_id`) REFERENCES `files` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Email subscriptions to the notices of the meetings (MeetingNotices),
-- confirmed through the emailed link, which also manages and cancels them.
CREATE TABLE `meeting_subscriptions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `email` varchar(254) NOT NULL,
  -- The orgaos followed (Meetings::ORGAOS keys), JSON list.
  `orgaos` json NOT NULL,
  `token_hash` char(64) NOT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `meeting_subscriptions_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `meeting_subscriptions_tenant_id_email` (`tenant_id`, `email`),
  KEY `meeting_subscriptions_tenant_id_token_hash` (`tenant_id`, `token_hash`),
  CONSTRAINT `meeting_subscriptions_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;