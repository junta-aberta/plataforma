-- Files common to every freguesia of the installation, set by its operator
-- with the installation_file command (App\Core\Installation\InstallationFiles):
-- today the logo of the Espaço Cidadão network, a third-party mark that never
-- goes into the repository. Global table (no tenant): one row per key that a
-- module registers. The bytes are in the public store (tenants/installation/<key>-<hash>.<ext>,
-- beside the folders of the freguesias: kept by the deploy, writable by the PHP pool, in the backup).

CREATE TABLE `installation_files` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `file_key` varchar(60) NOT NULL,
  `path` varchar(255) NOT NULL,
  `mime` varchar(60) NOT NULL,
  `width` int unsigned NOT NULL,
  `height` int unsigned NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `installation_files_file_key` (`file_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
