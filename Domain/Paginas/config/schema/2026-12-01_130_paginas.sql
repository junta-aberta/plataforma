-- Domínio Páginas.

CREATE TABLE `paginas` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `corpo` mediumtext DEFAULT NULL,
  `publicada` tinyint(1) NOT NULL DEFAULT 0,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `paginas_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `paginas_tenant_id_slug` (`tenant_id`, `slug`),
  CONSTRAINT `paginas_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
