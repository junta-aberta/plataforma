-- DogLicences domain: the register of the dog licences issued by the junta
-- (Decreto-Lei n.º 82/2019, artigo 27.º), numbered per year (12/2026),
-- created from the concluded request of the ready-made service «Licença de
-- canídeo» or written by hand, with the day it was recorded in SIAC and the
-- reminder sent to the holder before it expires.

CREATE TABLE `dog_licences` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- The year of the number and the number in it (Sequence).
  `year` smallint unsigned NOT NULL,
  `number` int unsigned NOT NULL,
  -- first or renewal (DogLicences::KINDS).
  `kind` varchar(10) NOT NULL,
  -- The number of the previous licence, as the holder wrote it (a renewal).
  `previous_number` varchar(40) DEFAULT NULL,
  -- The holder: the account that asked, if any, and the data of the request.
  `user_id` int unsigned DEFAULT NULL,
  `name` varchar(200) NOT NULL,
  `email` varchar(254) DEFAULT NULL,
  `phone` varchar(40) DEFAULT NULL,
  -- The dog.
  `dog_name` varchar(100) NOT NULL,
  `transponder` varchar(40) NOT NULL,
  `breed` varchar(100) DEFAULT NULL,
  -- The category of the junta's fee table, as written then.
  `category` varchar(120) NOT NULL,
  -- The insurance of a dangerous dog (insurer and policy).
  `insurance` varchar(255) DEFAULT NULL,
  -- The exemption, as written then (null: pays the fee).
  `exemption` varchar(255) DEFAULT NULL,
  -- The fee of the category then, in euros (null: exempt or unknown).
  `fee` decimal(8,2) DEFAULT NULL,
  -- Valid from and until (local days, both included).
  `valid_from` date NOT NULL,
  `valid_until` date NOT NULL,
  -- The day the junta recorded it in SIAC (null: still to record).
  `siac_recorded_on` date DEFAULT NULL,
  -- When the reminder before it expires was sent (once).
  `reminder_sent_at` datetime DEFAULT NULL,
  -- Where it came from ('services:<id>', the request), once per source.
  `source_key` varchar(60) DEFAULT NULL,
  -- The reference of that request («Pedido n.º 12»).
  `source_reference` varchar(60) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dog_licences_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `dog_licences_tenant_id_number` (`tenant_id`, `year`, `number`),
  UNIQUE KEY `dog_licences_tenant_id_source` (`tenant_id`, `source_key`),
  KEY `dog_licences_tenant_id_valid_until` (`tenant_id`, `valid_until`),
  KEY `dog_licences_tenant_id_transponder` (`tenant_id`, `transponder`),
  KEY `dog_licences_tenant_id_siac` (`tenant_id`, `siac_recorded_on`),
  KEY `dog_licences_tenant_id_user` (`tenant_id`, `user_id`),
  CONSTRAINT `dog_licences_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `dog_licences_user` FOREIGN KEY (`tenant_id`, `user_id`) REFERENCES `users` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
