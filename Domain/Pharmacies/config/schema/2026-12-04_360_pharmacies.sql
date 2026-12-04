-- Pharmacies domain: the pharmacies of the area and their duty shifts
-- (farmácia de serviço), entered by the junta from the published schedule.

CREATE TABLE `pharmacies` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `name` varchar(200) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `phone` varchar(60) DEFAULT NULL,
  `opening_hours` varchar(255) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacies_tenant_id_id` (`tenant_id`, `id`),
  KEY `pharmacies_tenant_id_name` (`tenant_id`, `name`),
  CONSTRAINT `pharmacies_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pharmacy_shifts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `pharmacy_id` int unsigned NOT NULL,
  -- Days of the shift, both included (local dates).
  `starts_on` date NOT NULL,
  `ends_on` date NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_shifts_tenant_id_id` (`tenant_id`, `id`),
  KEY `pharmacy_shifts_tenant_id_dates` (`tenant_id`, `ends_on`, `starts_on`),
  KEY `pharmacy_shifts_tenant_id_pharmacy` (`tenant_id`, `pharmacy_id`),
  CONSTRAINT `pharmacy_shifts_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `pharmacy_shifts_pharmacy` FOREIGN KEY (`tenant_id`, `pharmacy_id`) REFERENCES `pharmacies` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
