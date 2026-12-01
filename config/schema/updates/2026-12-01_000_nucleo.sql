-- Núcleo: freguesias (tenants), features, auditoria e ficheiros.
--
-- Regras das tabelas de domínio (validadas por TenantScopedTable no arranque):
--  - tenant_id INT UNSIGNED NOT NULL, com FK para tenants e índice a começar por tenant_id;
--  - todos os UNIQUE começam por tenant_id;
--  - UNIQUE (tenant_id, id), para que outras tabelas de domínio possam ter FKs
--    compostas (tenant_id, x_id) -> (tenant_id, id): uma relação entre
--    freguesias fica impossível na própria base de dados.

CREATE TABLE `tenants` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(63) NOT NULL,
  `nome` varchar(150) NOT NULL,
  `dominio` varchar(253) NOT NULL,
  `concelho` varchar(100) DEFAULT NULL,
  `distrito` varchar(100) DEFAULT NULL,
  `brasao_path` varchar(255) DEFAULT NULL,
  `cor_primaria` char(7) NOT NULL DEFAULT '#2b363c',
  `cor_secundaria` char(7) NOT NULL DEFAULT '#475164',
  `email` varchar(254) DEFAULT NULL,
  `telefone` varchar(30) DEFAULT NULL,
  `morada` varchar(255) DEFAULT NULL,
  `horario` json DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenants_slug` (`slug`),
  UNIQUE KEY `tenants_dominio` (`dominio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tenant_features` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `feature` varchar(40) NOT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 0,
  `config` json DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenant_features_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `tenant_features_tenant_id_feature` (`tenant_id`, `feature`),
  CONSTRAINT `tenant_features_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela global: tenant_id é NULL nas ações sobre a plataforma.
CREATE TABLE `audit_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned DEFAULT NULL,
  `acao` varchar(60) NOT NULL,
  `origem_tipo` varchar(20) NOT NULL,
  `origem_id` varchar(150) NOT NULL,
  `motivo` varchar(500) NOT NULL,
  `operacoes` json DEFAULT NULL,
  `sucesso` tinyint(1) DEFAULT NULL,
  `erro` varchar(1000) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_log_tenant_id_created` (`tenant_id`, `created`),
  KEY `audit_log_acao_created` (`acao`, `created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ficheiros` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `uuid` char(36) NOT NULL,
  `categoria` varchar(41) NOT NULL,
  `nome_original` varchar(255) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `tamanho` bigint unsigned NOT NULL DEFAULT 0,
  `publico` tinyint(1) NOT NULL DEFAULT 0,
  `caminho` varchar(255) NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ficheiros_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `ficheiros_tenant_id_uuid` (`tenant_id`, `uuid`),
  CONSTRAINT `ficheiros_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
