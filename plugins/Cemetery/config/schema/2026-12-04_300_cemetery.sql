-- Cemetery domain: the cemeteries the junta manages, their plots (graves,
-- tombs, ossuaries, niches), the concessions of each plot (perpetual or
-- temporary, with the holder) and the record of who is buried in each plot
-- (with the exhumation or transfer that ended it).

CREATE TABLE `cemeteries` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  -- Opening hours as shown to people, one line per period.
  `opening_hours` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  -- Whether anyone can look up where a person is buried (/cemiterio).
  `search_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cemeteries_tenant_id_id` (`tenant_id`, `id`),
  KEY `cemeteries_tenant_id_name` (`tenant_id`, `name`),
  CONSTRAINT `cemeteries_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cemetery_plots` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `cemetery_id` int unsigned NOT NULL,
  -- Section (talhão, quadra, rua) and number, as painted on site.
  `section` varchar(60) NOT NULL DEFAULT '',
  `number` varchar(20) NOT NULL,
  -- grave, tomb, ossuary, niche (Plots::TYPES).
  `type` varchar(20) NOT NULL,
  -- free, occupied, reserved, unavailable (Plots::STATUSES).
  `status` varchar(20) NOT NULL DEFAULT 'free',
  `notes` text DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cemetery_plots_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `cemetery_plots_tenant_id_location` (`tenant_id`, `cemetery_id`, `section`, `number`),
  KEY `cemetery_plots_tenant_id_status` (`tenant_id`, `status`),
  CONSTRAINT `cemetery_plots_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `cemetery_plots_cemetery` FOREIGN KEY (`tenant_id`, `cemetery_id`) REFERENCES `cemeteries` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The right to use a plot, granted to a person (perpetual, or temporary until
-- ends_on). A plot keeps every concession it had: the current one is the
-- latest that has not ended.
CREATE TABLE `cemetery_concessions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `plot_id` int unsigned NOT NULL,
  -- perpetual, temporary (Concessions::KINDS).
  `kind` varchar(20) NOT NULL,
  `holder_name` varchar(150) NOT NULL,
  `holder_tax_number` char(9) DEFAULT NULL,
  `holder_address` varchar(255) DEFAULT NULL,
  `holder_phone` varchar(30) DEFAULT NULL,
  `holder_email` varchar(254) DEFAULT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date DEFAULT NULL,
  -- Fee paid, as written in the junta's records ("Alvará n.º 12/2019, 350 €").
  `reference` varchar(150) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cemetery_concessions_tenant_id_id` (`tenant_id`, `id`),
  KEY `cemetery_concessions_tenant_id_plot_id` (`tenant_id`, `plot_id`),
  KEY `cemetery_concessions_tenant_id_ends_on` (`tenant_id`, `ends_on`),
  CONSTRAINT `cemetery_concessions_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `cemetery_concessions_plot` FOREIGN KEY (`tenant_id`, `plot_id`) REFERENCES `cemetery_plots` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A person buried in a plot (inumação) and, when it happened, the
-- exhumation or the transfer that took the remains out of it.
CREATE TABLE `cemetery_burials` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `plot_id` int unsigned NOT NULL,
  `deceased_name` varchar(150) NOT NULL,
  `born_on` date DEFAULT NULL,
  `died_on` date DEFAULT NULL,
  `buried_on` date NOT NULL,
  `funeral_home` varchar(150) DEFAULT NULL,
  -- exhumation, transfer (Burials::REMOVALS), with its date and destination.
  `removal_kind` varchar(20) DEFAULT NULL,
  `removed_on` date DEFAULT NULL,
  `destination` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cemetery_burials_tenant_id_id` (`tenant_id`, `id`),
  KEY `cemetery_burials_tenant_id_plot_id` (`tenant_id`, `plot_id`),
  KEY `cemetery_burials_tenant_id_deceased_name` (`tenant_id`, `deceased_name`),
  CONSTRAINT `cemetery_burials_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `cemetery_burials_plot` FOREIGN KEY (`tenant_id`, `plot_id`) REFERENCES `cemetery_plots` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
