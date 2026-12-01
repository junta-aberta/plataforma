-- Domínio Agenda.

CREATE TABLE `eventos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `local` varchar(200) DEFAULT NULL,
  `descricao` text DEFAULT NULL,
  `inicio` datetime NOT NULL,
  `fim` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eventos_tenant_id_id` (`tenant_id`, `id`),
  KEY `eventos_tenant_id_inicio` (`tenant_id`, `inicio`),
  CONSTRAINT `eventos_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
