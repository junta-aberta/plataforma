-- Inbox (caixa de pedidos): one row per request that reached the junta,
-- whatever its module (contact messages, issues, service requests), with the
-- common follow-up: status, who deals with it, deadline, answer to the person,
-- internal notes. The content stays in each module's table (type + source_id);
-- the core never reads it.

CREATE TABLE `inbox_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- Module type (InboxTypes): requests, issues, services.
  `type` varchar(40) NOT NULL,
  `source_id` int unsigned NOT NULL,
  -- As shown to people: "Ocorrência n.º 12".
  `reference` varchar(60) NOT NULL,
  `title` varchar(255) NOT NULL,
  -- new, in_progress, waiting, forwarded, done, rejected.
  `status` varchar(20) NOT NULL DEFAULT 'new',
  `assignee_id` int unsigned DEFAULT NULL,
  `due_on` date DEFAULT NULL,
  -- Permission 'module/permission' needed to see it (null: any management role).
  `permission` varchar(81) DEFAULT NULL,
  -- Who asked: an account, or a name and a confirmed email.
  `user_id` int unsigned DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(254) NOT NULL,
  -- Page where the person follows it (account requests); null for the
  -- requests followed through an emailed link (only the person has it).
  `follow_path` varchar(255) DEFAULT NULL,
  `response` text DEFAULT NULL,
  `internal_notes` text DEFAULT NULL,
  -- Reference in the other system when forwarded (BDRE, câmara...).
  `external_reference` varchar(150) DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inbox_items_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `inbox_items_tenant_id_type_source_id` (`tenant_id`, `type`, `source_id`),
  KEY `inbox_items_tenant_id_status_due_on` (`tenant_id`, `status`, `due_on`),
  KEY `inbox_items_tenant_id_assignee_id` (`tenant_id`, `assignee_id`),
  KEY `inbox_items_tenant_id_user_id` (`tenant_id`, `user_id`),
  CONSTRAINT `inbox_items_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `inbox_items_assignee` FOREIGN KEY (`tenant_id`, `assignee_id`) REFERENCES `users` (`tenant_id`, `id`),
  CONSTRAINT `inbox_items_user` FOREIGN KEY (`tenant_id`, `user_id`) REFERENCES `users` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The concelho's INE code (Calendas: the holidays of the concelho) and, for
-- installations without Calendas, the municipal holiday ("MM-DD" or a rule of
-- App\Core\Calendar\Holidays::MOVABLE_MUNICIPAL).
ALTER TABLE `tenants`
  ADD COLUMN `concelho_code` char(4) DEFAULT NULL AFTER `distrito`,
  ADD COLUMN `municipal_holiday` varchar(10) DEFAULT NULL AFTER `concelho_code`;
