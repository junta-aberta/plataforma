-- Atestados domain: requests of a fregues (with an account), reviewed by the
-- staff with the 'atestados/manage' permission, issued as a numbered PDF with a
-- verification code (public page /atestados/verificar).

CREATE TABLE `atestado_requests` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  -- residence, household, economic_status (Atestados.types).
  `type` varchar(30) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `tax_number` char(9) NOT NULL,
  `address` varchar(255) NOT NULL,
  `resident_since` smallint unsigned DEFAULT NULL,
  `purpose` varchar(255) NOT NULL,
  -- Household members or income, as the type asks.
  `details` text DEFAULT NULL,
  -- submitted, issued, rejected.
  `status` varchar(20) NOT NULL DEFAULT 'submitted',
  `rejection_reason` text DEFAULT NULL,
  -- Number n/year, per tenant and year, given when issued.
  `year` smallint unsigned DEFAULT NULL,
  `number` int unsigned DEFAULT NULL,
  `issued_at` datetime DEFAULT NULL,
  `decided_by` int unsigned DEFAULT NULL,
  `verification_code` char(12) DEFAULT NULL,
  `file_id` int unsigned DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `atestado_requests_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `atestado_requests_tenant_id_year_number` (`tenant_id`, `year`, `number`),
  UNIQUE KEY `atestado_requests_tenant_id_verification_code` (`tenant_id`, `verification_code`),
  KEY `atestado_requests_tenant_id_user_id` (`tenant_id`, `user_id`),
  KEY `atestado_requests_tenant_id_status_created` (`tenant_id`, `status`, `created`),
  CONSTRAINT `atestado_requests_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `atestado_requests_user` FOREIGN KEY (`tenant_id`, `user_id`) REFERENCES `users` (`tenant_id`, `id`),
  CONSTRAINT `atestado_requests_decided_by` FOREIGN KEY (`tenant_id`, `decided_by`) REFERENCES `users` (`tenant_id`, `id`),
  CONSTRAINT `atestado_requests_file` FOREIGN KEY (`tenant_id`, `file_id`) REFERENCES `files` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Documents sent with a request (proof of address, ...): private files.
CREATE TABLE `atestado_attachments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `atestado_request_id` int unsigned NOT NULL,
  `file_id` int unsigned NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `atestado_attachments_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `atestado_attachments_tenant_id_file_id` (`tenant_id`, `file_id`),
  KEY `atestado_attachments_tenant_id_request` (`tenant_id`, `atestado_request_id`),
  CONSTRAINT `atestado_attachments_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `atestado_attachments_request` FOREIGN KEY (`tenant_id`, `atestado_request_id`) REFERENCES `atestado_requests` (`tenant_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `atestado_attachments_file` FOREIGN KEY (`tenant_id`, `file_id`) REFERENCES `files` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
