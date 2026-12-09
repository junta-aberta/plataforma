-- Services domain: the catalog of the junta's services (what is dealt with at
-- the counter or online, the documents needed, the fee, the time to answer)
-- and the online requests of the services that allow them. Every service is
-- configuration of the tenant, made in the management area: its own form
-- (service_fields), the identity check, the witnesses and where it is dealt
-- with (on the platform or in another system, e.g. BDRE, the câmara).

CREATE TABLE `services` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `slug` varchar(200) NOT NULL,
  `title` varchar(150) NOT NULL,
  `summary` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  -- Documents to bring or attach, one per line.
  `required_documents` text DEFAULT NULL,
  -- Where and when it is dealt with at the counter.
  `attendance` text DEFAULT NULL,
  -- Business days to answer (null: not stated).
  `response_days` smallint unsigned DEFAULT NULL,
  -- Fee as shown to people ("5,00 €", "Gratuito"); paid at the counter.
  `fee` varchar(150) DEFAULT NULL,
  -- in_person, online, both.
  `request_mode` varchar(20) NOT NULL DEFAULT 'in_person',
  -- none (a confirmed email is enough), in_person (fregues account and the
  -- identity checked at the counter), strong (reserved, not implemented).
  `identity_check` varchar(20) NOT NULL DEFAULT 'in_person',
  -- Number of witnesses, the data asked of each one (JSON list of
  -- ServiceRequests::WITNESS_FIELDS keys) and whether they must be voters of
  -- the freguesia (information for the fregues; the staff confirms it).
  `witnesses` tinyint unsigned NOT NULL DEFAULT 0,
  `witness_fields` json DEFAULT NULL,
  `witnesses_registered` tinyint(1) NOT NULL DEFAULT 0,
  -- platform, external (followed here, dealt with in another system).
  `handled_in` varchar(20) NOT NULL DEFAULT 'platform',
  `external_system` varchar(150) DEFAULT NULL,
  -- Sensitive data: only staff with the 'services/restricted' permission.
  `restricted` tinyint(1) NOT NULL DEFAULT 0,
  `published` tinyint(1) NOT NULL DEFAULT 0,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `services_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `services_tenant_id_slug` (`tenant_id`, `slug`),
  KEY `services_tenant_id_published_title` (`tenant_id`, `published`, `title`),
  CONSTRAINT `services_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fields of a service's online form, besides the name, the contact and the
-- attachments that every request has.
CREATE TABLE `service_fields` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `service_id` int unsigned NOT NULL,
  -- Name of the answer (from the label, fixed once created; used in the text
  -- of the issued documents as {key}).
  `field_key` varchar(40) NOT NULL,
  `label` varchar(150) NOT NULL,
  -- text, textarea, number, date, choice, yes_no, address, tax_number.
  `type` varchar(20) NOT NULL,
  -- Choices of a 'choice' field, one per line.
  `options` text DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `required` tinyint(1) NOT NULL DEFAULT 0,
  `position` int unsigned NOT NULL DEFAULT 0,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_fields_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `service_fields_tenant_id_service_id_field_key` (`tenant_id`, `service_id`, `field_key`),
  KEY `service_fields_tenant_id_service_id_position` (`tenant_id`, `service_id`, `position`),
  CONSTRAINT `service_fields_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `service_fields_service` FOREIGN KEY (`tenant_id`, `service_id`) REFERENCES `services` (`tenant_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Online requests. With an identity check, from a fregues account (user_id);
-- without one, from an email confirmed through a link (token_hash), like the
-- contact form.
CREATE TABLE `service_requests` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- Number shown to people (pedido n.º 12), per tenant.
  `number` int unsigned NOT NULL,
  `service_id` int unsigned NOT NULL,
  `user_id` int unsigned DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(254) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  -- Answers to the service's fields, with the label at the time: JSON list of
  -- {key, label, value}.
  `answers` json NOT NULL,
  -- Witnesses: JSON list of {field key: value}.
  `witnesses` json DEFAULT NULL,
  `token_hash` char(64) DEFAULT NULL,
  -- Null until the email is confirmed (invisible to the junta before).
  `confirmed_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_requests_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `service_requests_tenant_id_number` (`tenant_id`, `number`),
  UNIQUE KEY `service_requests_tenant_id_token_hash` (`tenant_id`, `token_hash`),
  KEY `service_requests_tenant_id_service_id` (`tenant_id`, `service_id`),
  KEY `service_requests_tenant_id_user_id` (`tenant_id`, `user_id`),
  KEY `service_requests_tenant_id_confirmed_at` (`tenant_id`, `confirmed_at`),
  CONSTRAINT `service_requests_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `service_requests_service` FOREIGN KEY (`tenant_id`, `service_id`) REFERENCES `services` (`tenant_id`, `id`),
  CONSTRAINT `service_requests_user` FOREIGN KEY (`tenant_id`, `user_id`) REFERENCES `users` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Documents attached to a request: private files.
CREATE TABLE `service_request_files` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `service_request_id` int unsigned NOT NULL,
  `file_id` int unsigned NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_request_files_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `service_request_files_tenant_id_file_id` (`tenant_id`, `file_id`),
  KEY `service_request_files_tenant_id_request` (`tenant_id`, `service_request_id`),
  CONSTRAINT `service_request_files_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `service_request_files_request` FOREIGN KEY (`tenant_id`, `service_request_id`) REFERENCES `service_requests` (`tenant_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `service_request_files_file` FOREIGN KEY (`tenant_id`, `file_id`) REFERENCES `files` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
