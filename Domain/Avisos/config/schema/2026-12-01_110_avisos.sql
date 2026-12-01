-- Domínio Avisos.

CREATE TABLE `avisos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `texto` text DEFAULT NULL,
  `urgente` tinyint(1) NOT NULL DEFAULT 0,
  `inicio` datetime DEFAULT NULL,
  `fim` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `avisos_tenant_id_id` (`tenant_id`, `id`),
  KEY `avisos_tenant_id_urgente_fim` (`tenant_id`, `urgente`, `fim`),
  CONSTRAINT `avisos_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
