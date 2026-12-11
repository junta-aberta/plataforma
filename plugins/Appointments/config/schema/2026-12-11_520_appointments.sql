-- Appointments domain: the times people book to be served at the junta's
-- desk (Appointments\Service\Bookings). The free times come from the junta's
-- opening hours (special days and holidays included) and the settings of the
-- feature (length of an appointment, desks, notice, days ahead, subjects).

CREATE TABLE `appointments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- The account that booked it (a fregues with a session), or null.
  `user_id` int unsigned DEFAULT NULL,
  -- One of the subjects of the settings, as written when booked.
  `subject` varchar(150) NOT NULL,
  -- UTC.
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(254) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  -- pending (waiting for the link of the email), booked, cancelled,
  -- attended, missed (Appointments::STATUSES).
  `status` varchar(12) NOT NULL DEFAULT 'pending',
  -- Who cancelled: the person (link of the email) or the junta.
  `cancelled_by` varchar(10) DEFAULT NULL,
  -- The link of the emails (see, confirm, cancel): only its hash.
  `token_hash` char(64) NOT NULL,
  -- Booked at the desk or by phone, by an account of the junta.
  `created_by` int unsigned DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `reminded_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `appointments_tenant_id_id` (`tenant_id`, `id`),
  KEY `appointments_tenant_id_starts_at` (`tenant_id`, `starts_at`, `status`),
  KEY `appointments_tenant_id_token_hash` (`tenant_id`, `token_hash`),
  KEY `appointments_tenant_id_user_id` (`tenant_id`, `user_id`),
  CONSTRAINT `appointments_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `appointments_user` FOREIGN KEY (`tenant_id`, `user_id`) REFERENCES `users` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
