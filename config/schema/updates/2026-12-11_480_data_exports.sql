-- Exports of all the data of a freguesia (App\Core\Portability): asked by a
-- junta admin in /gestao/exportar, built by the scheduled_run (status
-- pending → running → ready or failed) into one ZIP outside the freguesia's
-- folders (Exports.dir), downloaded from the same page and deleted after
-- Exports.keepDays (retention_purge). Never part of an export itself.

CREATE TABLE `data_exports` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `requested_by` int unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `file_name` varchar(100) DEFAULT NULL,
  `size` bigint unsigned DEFAULT NULL,
  `rows_count` int unsigned DEFAULT NULL,
  `files_count` int unsigned DEFAULT NULL,
  `error` varchar(500) DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `finished_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `data_exports_tenant_id_id` (`tenant_id`, `id`),
  KEY `data_exports_tenant_id_status` (`tenant_id`, `status`),
  KEY `data_exports_tenant_id_requested_by` (`tenant_id`, `requested_by`),
  CONSTRAINT `data_exports_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `data_exports_requested_by` FOREIGN KEY (`tenant_id`, `requested_by`) REFERENCES `users` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
