-- Newsletter domain: who subscribed, by email, to the freguesia's alerts
-- (urgent, sent at once) and to the weekly newsletter (a digest), each with
-- its switch; what is sent (an issue: an alert, a digest or a message of the
-- junta) and to whom it already went, so nobody gets an issue twice.

CREATE TABLE `newsletter_subscribers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `email` varchar(254) NOT NULL,
  -- The lists: the urgent alerts, the weekly newsletter.
  `alerts` tinyint(1) NOT NULL DEFAULT 0,
  `newsletter` tinyint(1) NOT NULL DEFAULT 0,
  -- SHA-256 of the token of the latest link sent (the token is never stored).
  `token_hash` char(64) NOT NULL,
  -- Null until the link of the email is opened and confirmed.
  `confirmed_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `newsletter_subscribers_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `newsletter_subscribers_tenant_id_email` (`tenant_id`, `email`),
  UNIQUE KEY `newsletter_subscribers_tenant_id_token_hash` (`tenant_id`, `token_hash`),
  CONSTRAINT `newsletter_subscribers_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `newsletter_issues` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- alerts or newsletter (who gets it).
  `list` varchar(20) NOT NULL,
  -- alert (from the notices of the next days or IPMA's warnings), digest
  -- (the weekly newsletter) or message (written by the junta).
  `kind` varchar(20) NOT NULL,
  -- What it came from, so it is sent once: "notice:<hash>", "weather:<hash>",
  -- "digest:2026-W50"; null for a message of the junta.
  `source_key` varchar(100) DEFAULT NULL,
  `subject` varchar(200) NOT NULL,
  -- Plain text, paragraphs separated by an empty line.
  `body` text NOT NULL,
  -- Path of the page the button opens (optional).
  `url` varchar(255) DEFAULT NULL,
  -- draft, pending (waiting for who sends), queued (being sent), sent.
  `status` varchar(20) NOT NULL,
  `author_id` int unsigned DEFAULT NULL,
  `sent_by` int unsigned DEFAULT NULL,
  `queued_at` datetime DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  -- How many got it (when sent).
  `recipients` int unsigned NOT NULL DEFAULT 0,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `newsletter_issues_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `newsletter_issues_tenant_id_source_key` (`tenant_id`, `source_key`),
  KEY `newsletter_issues_tenant_id_status` (`tenant_id`, `status`),
  CONSTRAINT `newsletter_issues_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `newsletter_issues_author` FOREIGN KEY (`tenant_id`, `author_id`) REFERENCES `users` (`tenant_id`, `id`),
  CONSTRAINT `newsletter_issues_sent_by` FOREIGN KEY (`tenant_id`, `sent_by`) REFERENCES `users` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `newsletter_deliveries` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `issue_id` int unsigned NOT NULL,
  `subscriber_id` int unsigned NOT NULL,
  `sent_at` datetime NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `newsletter_deliveries_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `newsletter_deliveries_tenant_id_issue_subscriber` (`tenant_id`, `issue_id`, `subscriber_id`),
  KEY `newsletter_deliveries_tenant_id_subscriber` (`tenant_id`, `subscriber_id`),
  CONSTRAINT `newsletter_deliveries_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `newsletter_deliveries_issue` FOREIGN KEY (`tenant_id`, `issue_id`) REFERENCES `newsletter_issues` (`tenant_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `newsletter_deliveries_subscriber` FOREIGN KEY (`tenant_id`, `subscriber_id`) REFERENCES `newsletter_subscribers` (`tenant_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
