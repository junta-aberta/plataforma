-- Correspondence domain: the register of the letters, emails and documents
-- that come in and go out of the junta (management only), numbered per
-- direction and year (E-12/2026, S-7/2026), with the scanned document, who
-- handles an incoming one and by when, and the reply that answered it.

CREATE TABLE `correspondence_entries` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- in (received) or out (sent).
  `direction` varchar(3) NOT NULL,
  -- The year of the number and the number in it (Sequence).
  `year` smallint unsigned NOT NULL,
  `number` int unsigned NOT NULL,
  -- The day it was received or sent (local).
  `entry_on` date NOT NULL,
  -- post, registered, email, hand, other (CorrespondenceEntries::MEDIUMS).
  `medium` varchar(12) NOT NULL,
  -- Who sent it (in) or to whom it went (out).
  `party` varchar(200) NOT NULL,
  -- Their reference, or the number of the registered letter.
  `party_reference` varchar(100) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `summary` text DEFAULT NULL,
  -- The entry this one answers (a reply to an incoming letter, or the reply
  -- received to one sent).
  `reply_to_id` int unsigned DEFAULT NULL,
  -- In: who handles it, by when, and when it was handled.
  `assignee_id` int unsigned DEFAULT NULL,
  `due_on` date DEFAULT NULL,
  `done_on` date DEFAULT NULL,
  -- The scanned letter or the document sent (private file).
  `file_id` int unsigned DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `correspondence_entries_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `correspondence_entries_tenant_id_number` (`tenant_id`, `direction`, `year`, `number`),
  KEY `correspondence_entries_tenant_id_entry_on` (`tenant_id`, `entry_on`),
  KEY `correspondence_entries_tenant_id_pending` (`tenant_id`, `direction`, `done_on`, `due_on`),
  KEY `correspondence_entries_tenant_id_reply_to` (`tenant_id`, `reply_to_id`),
  KEY `correspondence_entries_tenant_id_assignee` (`tenant_id`, `assignee_id`),
  CONSTRAINT `correspondence_entries_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `correspondence_entries_reply_to` FOREIGN KEY (`tenant_id`, `reply_to_id`) REFERENCES `correspondence_entries` (`tenant_id`, `id`),
  CONSTRAINT `correspondence_entries_assignee` FOREIGN KEY (`tenant_id`, `assignee_id`) REFERENCES `users` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
