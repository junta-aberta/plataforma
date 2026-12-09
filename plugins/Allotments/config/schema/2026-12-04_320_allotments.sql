-- Allotments domain: the community gardens (hortas comunitárias) of the
-- junta, their plots (talhões) and the residents' applications, which form the
-- waiting list of each garden; an application given a plot is its assignment
-- until the plot is released.

CREATE TABLE `allotment_gardens` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  -- Rules of use, as plain text (paragraphs).
  `rules` text DEFAULT NULL,
  -- When and how to water, as plain text (one line per period).
  `watering` text DEFAULT NULL,
  -- Fee, information only (paid at the junta).
  `fee` varchar(150) DEFAULT NULL,
  `applications_open` tinyint(1) NOT NULL DEFAULT 1,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `allotment_gardens_tenant_id_id` (`tenant_id`, `id`),
  CONSTRAINT `allotment_gardens_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The plots of a garden.
CREATE TABLE `allotment_plots` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `garden_id` int unsigned NOT NULL,
  `code` varchar(20) NOT NULL,
  `area` smallint unsigned DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `allotment_plots_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `allotment_plots_tenant_id_garden_id_code` (`tenant_id`, `garden_id`, `code`),
  CONSTRAINT `allotment_plots_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `allotment_plots_garden` FOREIGN KEY (`tenant_id`, `garden_id`) REFERENCES `allotment_gardens` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A resident's application to a garden. It reaches the junta when the email
-- is confirmed (confirmed_at) and waits in the garden's list, by order of
-- confirmation, followed up in the inbox (type 'allotments'). Given a plot
-- (plot_id, assigned_on), it is the assignment, until released_on.
CREATE TABLE `allotment_applications` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `number` int unsigned NOT NULL,
  `garden_id` int unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(254) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(255) NOT NULL,
  `motivation` text DEFAULT NULL,
  `plot_id` int unsigned DEFAULT NULL,
  `assigned_on` date DEFAULT NULL,
  `released_on` date DEFAULT NULL,
  `token_hash` char(64) NOT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `allotment_applications_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `allotment_applications_tenant_id_number` (`tenant_id`, `number`),
  UNIQUE KEY `allotment_applications_tenant_id_token_hash` (`tenant_id`, `token_hash`),
  KEY `allotment_applications_tenant_id_garden_id` (`tenant_id`, `garden_id`),
  KEY `allotment_applications_tenant_id_plot_id` (`tenant_id`, `plot_id`),
  KEY `allotment_applications_tenant_id_confirmed_at` (`tenant_id`, `confirmed_at`),
  CONSTRAINT `allotment_applications_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `allotment_applications_garden` FOREIGN KEY (`tenant_id`, `garden_id`) REFERENCES `allotment_gardens` (`tenant_id`, `id`),
  CONSTRAINT `allotment_applications_plot` FOREIGN KEY (`tenant_id`, `plot_id`) REFERENCES `allotment_plots` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
