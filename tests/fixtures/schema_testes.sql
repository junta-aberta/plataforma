-- Tabelas só de teste (criadas apenas na base _test, depois das migrações).

-- Associação entre duas tabelas de domínio, com FK composta (tenant_id, teste_pai_id).
CREATE TABLE `teste_pais` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `nome` varchar(100) NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `teste_pais_tenant_id_id` (`tenant_id`, `id`),
  CONSTRAINT `teste_pais_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `teste_filhos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `teste_pai_id` int unsigned NOT NULL,
  `nome` varchar(100) NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `teste_filhos_tenant_id_id` (`tenant_id`, `id`),
  KEY `teste_filhos_tenant_id_pai` (`tenant_id`, `teste_pai_id`),
  CONSTRAINT `teste_filhos_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `teste_filhos_pai` FOREIGN KEY (`tenant_id`, `teste_pai_id`) REFERENCES `teste_pais` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Schema inválido: UNIQUE que não começa por tenant_id.
CREATE TABLE `teste_unique_errado` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `codigo` varchar(20) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `teste_unique_errado_tenant_id` (`tenant_id`),
  UNIQUE KEY `teste_unique_errado_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Schema inválido: tenant_id pode ser NULL.
CREATE TABLE `teste_tenant_nulo` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `teste_tenant_nulo_tenant_id` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
