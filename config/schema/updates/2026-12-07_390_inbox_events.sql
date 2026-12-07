-- History of a request of the inbox (the timeline of its page in the
-- management area): status changes, who deals with it, the messages sent to
-- the person, the internal notes and what the module did (checks at the
-- counter, a document issued, a stall or a plot assigned). The receipt is the
-- request's own `created`.

CREATE TABLE `inbox_events` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `inbox_item_id` int unsigned NOT NULL,
  -- Who did it (null: the platform).
  `user_id` int unsigned DEFAULT NULL,
  -- status, assignee, message, note, action.
  `kind` varchar(20) NOT NULL,
  -- The new status (kind status).
  `status` varchar(20) DEFAULT NULL,
  -- The new assignee (kind assignee; null: nobody).
  `assignee_id` int unsigned DEFAULT NULL,
  -- The message, the note or, for an action, what was done (pt-PT).
  `body` text DEFAULT NULL,
  -- Whether the person got an email about it.
  `emailed` tinyint(1) NOT NULL DEFAULT 0,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inbox_events_tenant_id_id` (`tenant_id`, `id`),
  KEY `inbox_events_tenant_id_inbox_item_id` (`tenant_id`, `inbox_item_id`, `created`),
  KEY `inbox_events_tenant_id_user_id` (`tenant_id`, `user_id`),
  KEY `inbox_events_tenant_id_assignee_id` (`tenant_id`, `assignee_id`),
  CONSTRAINT `inbox_events_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `inbox_events_item` FOREIGN KEY (`tenant_id`, `inbox_item_id`) REFERENCES `inbox_items` (`tenant_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `inbox_events_user` FOREIGN KEY (`tenant_id`, `user_id`) REFERENCES `users` (`tenant_id`, `id`),
  CONSTRAINT `inbox_events_assignee` FOREIGN KEY (`tenant_id`, `assignee_id`) REFERENCES `users` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The last answer and the internal notes become entries of the history. The
-- answer stays in inbox_items.response too: the person's page shows the last
-- message of the junta.
INSERT INTO `inbox_events` (`tenant_id`, `inbox_item_id`, `kind`, `body`, `emailed`, `created`, `updated`)
SELECT `tenant_id`, `id`, 'message', `response`, 1, COALESCE(`updated`, `created`), COALESCE(`updated`, `created`)
FROM `inbox_items`
WHERE `response` IS NOT NULL AND `response` <> '';

INSERT INTO `inbox_events` (`tenant_id`, `inbox_item_id`, `kind`, `body`, `emailed`, `created`, `updated`)
SELECT `tenant_id`, `id`, 'note', `internal_notes`, 0, COALESCE(`updated`, `created`), COALESCE(`updated`, `created`)
FROM `inbox_items`
WHERE `internal_notes` IS NOT NULL AND `internal_notes` <> '';

ALTER TABLE `inbox_items`
  DROP COLUMN `internal_notes`;
