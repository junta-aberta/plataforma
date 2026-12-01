-- Domínio Notícias.

CREATE TABLE `noticias` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `resumo` varchar(500) DEFAULT NULL,
  `corpo` mediumtext DEFAULT NULL,
  `publicado_em` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `noticias_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `noticias_tenant_id_slug` (`tenant_id`, `slug`),
  KEY `noticias_tenant_id_publicado_em` (`tenant_id`, `publicado_em`),
  CONSTRAINT `noticias_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
