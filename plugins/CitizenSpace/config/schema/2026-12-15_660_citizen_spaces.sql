-- CitizenSpace domain: the Espaço Cidadão of the junta (a counter of the
-- national network of the ARTE (ex-AMA) where the staff of the junta help people with
-- services of the State), one per freguesia: where it is, the contacts, the
-- hours (empty: the hours of the junta), the services of the catalogue
-- (plugins/CitizenSpace/config/catalogue.php) that it offers, the counters
-- next to it and a note for who comes. The logo of the network is a file of
-- the installation (citizen_space.logo), the same for every junta.

CREATE TABLE `citizen_spaces` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- Where it is: «Na sede da junta, rés do chão».
  `place` varchar(200) DEFAULT NULL,
  `address` varchar(200) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  -- Day (ISO, 1 = Monday) => up to two ranges ["09:00", "12:30"], as
  -- tenants.opening_hours; NULL: the hours of the junta. Special days:
  -- special_days with the key 'citizen-space'.
  `opening_hours` json DEFAULT NULL,
  `opening_hours_note` varchar(300) DEFAULT NULL,
  -- Keys of the catalogue offered here (JSON list).
  `services` json NOT NULL,
  -- Other services, one per line (not in the catalogue).
  `other_services` text DEFAULT NULL,
  -- Keys of the counters next to it (JSON list: sns24, ctt).
  `counters` json DEFAULT NULL,
  -- Plain text: what to bring, how to book.
  `notes` text DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `citizen_spaces_tenant_id_id` (`tenant_id`, `id`),
  -- One per freguesia.
  UNIQUE KEY `citizen_spaces_tenant_id` (`tenant_id`),
  CONSTRAINT `citizen_spaces_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
