-- Core: tenants (freguesias), features, audit log and files.
--
-- Rules for domain tables (validated by TenantScopedTable on first use):
--  - tenant_id INT UNSIGNED NOT NULL, with a FK to tenants and an index starting with tenant_id;
--  - every UNIQUE key starts with tenant_id;
--  - UNIQUE (tenant_id, id), so that other domain tables can have composite FKs
--    (tenant_id, x_id) -> (tenant_id, id): a relation across tenants becomes
--    impossible in the database itself.

CREATE TABLE `tenants` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(63) NOT NULL,
  `name` varchar(150) NOT NULL,
  `domain` varchar(253) NOT NULL,
  `concelho` varchar(100) DEFAULT NULL,
  `distrito` varchar(100) DEFAULT NULL,
  `coat_of_arms_path` varchar(255) DEFAULT NULL,
  `primary_color` char(7) NOT NULL DEFAULT '#2b363c',
  `secondary_color` char(7) NOT NULL DEFAULT '#475164',
  `email` varchar(254) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `opening_hours` json DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenants_slug` (`slug`),
  UNIQUE KEY `tenants_domain` (`domain`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tenant_features` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `feature` varchar(40) NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 0,
  `config` json DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenant_features_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `tenant_features_tenant_id_feature` (`tenant_id`, `feature`),
  CONSTRAINT `tenant_features_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Global table: tenant_id is NULL for actions on the platform.
CREATE TABLE `audit_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned DEFAULT NULL,
  `action` varchar(60) NOT NULL,
  `actor_type` varchar(20) NOT NULL,
  `actor_id` varchar(150) NOT NULL,
  `reason` varchar(500) NOT NULL,
  `operations` json DEFAULT NULL,
  `success` tinyint(1) DEFAULT NULL,
  `error` varchar(1000) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_log_tenant_id_created` (`tenant_id`, `created`),
  KEY `audit_log_action_created` (`action`, `created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `files` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `uuid` char(36) NOT NULL,
  `category` varchar(41) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `size` bigint unsigned NOT NULL DEFAULT 0,
  `is_public` tinyint(1) NOT NULL DEFAULT 0,
  `path` varchar(255) NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `files_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `files_tenant_id_uuid` (`tenant_id`, `uuid`),
  CONSTRAINT `files_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
