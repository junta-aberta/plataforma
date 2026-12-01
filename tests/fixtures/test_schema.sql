-- Test-only tables (created only in the _test database, after the migrations).

-- Association between two domain tables, with a composite FK (tenant_id, test_parent_id).
CREATE TABLE `test_parents` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `test_parents_tenant_id_id` (`tenant_id`, `id`),
  CONSTRAINT `test_parents_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `test_children` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `test_parent_id` int unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `test_children_tenant_id_id` (`tenant_id`, `id`),
  KEY `test_children_tenant_id_parent` (`tenant_id`, `test_parent_id`),
  CONSTRAINT `test_children_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `test_children_parent` FOREIGN KEY (`tenant_id`, `test_parent_id`) REFERENCES `test_parents` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Invalid schema: a UNIQUE key that does not start with tenant_id.
CREATE TABLE `test_bad_unique` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `code` varchar(20) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `test_bad_unique_tenant_id` (`tenant_id`),
  UNIQUE KEY `test_bad_unique_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Invalid schema: tenant_id accepts NULL.
CREATE TABLE `test_nullable_tenant` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `test_nullable_tenant_tenant_id` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
