-- Contas: utilizadores por freguesia (com scoping), papéis, permissões por
-- módulo, tokens de conta e administradores da plataforma (globais).

-- O email é guardado normalizado (sem espaços nas pontas, minúsculas, NFC):
-- o mesmo email com maiúsculas ou espaços diferentes é o mesmo email.
CREATE TABLE `utilizadores` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `email` varchar(254) NOT NULL,
  `nome` varchar(150) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `ultimo_login_em` datetime DEFAULT NULL,
  `password_alterada_em` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `utilizadores_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `utilizadores_tenant_id_email` (`tenant_id`, `email`),
  CONSTRAINT `utilizadores_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Papéis fixos: fregues, funcionario, executivo, administrador_junta.
CREATE TABLE `utilizador_papeis` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `utilizador_id` int unsigned NOT NULL,
  `papel` varchar(30) NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `utilizador_papeis_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `utilizador_papeis_unico` (`tenant_id`, `utilizador_id`, `papel`),
  CONSTRAINT `utilizador_papeis_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `utilizador_papeis_utilizador` FOREIGN KEY (`tenant_id`, `utilizador_id`) REFERENCES `utilizadores` (`tenant_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permissões por módulo (ex. acao_social/ver): exigidas para dados sensíveis,
-- além do papel.
CREATE TABLE `utilizador_permissoes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `utilizador_id` int unsigned NOT NULL,
  `modulo` varchar(40) NOT NULL,
  `permissao` varchar(40) NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `utilizador_permissoes_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `utilizador_permissoes_unico` (`tenant_id`, `utilizador_id`, `modulo`, `permissao`),
  CONSTRAINT `utilizador_permissoes_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `utilizador_permissoes_utilizador` FOREIGN KEY (`tenant_id`, `utilizador_id`) REFERENCES `utilizadores` (`tenant_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Links de uso único (ex. definir a palavra-passe). Só o hash SHA-256 do token é guardado.
CREATE TABLE `tokens_conta` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `utilizador_id` int unsigned NOT NULL,
  `tipo` varchar(30) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expira_em` datetime NOT NULL,
  `usado_em` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tokens_conta_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `tokens_conta_tenant_id_token_hash` (`tenant_id`, `token_hash`),
  KEY `tokens_conta_tenant_id_utilizador` (`tenant_id`, `utilizador_id`),
  CONSTRAINT `tokens_conta_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `tokens_conta_utilizador` FOREIGN KEY (`tenant_id`, `utilizador_id`) REFERENCES `utilizadores` (`tenant_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Administradores da plataforma: tabela global (sem tenant). Os únicos que obtêm
-- AutorizacaoGlobal. 2FA (TOTP) obrigatório; segredo cifrado; códigos de
-- recuperação guardados em hash.
CREATE TABLE `administradores_plataforma` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(254) NOT NULL,
  `nome` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `totp_segredo` varchar(255) DEFAULT NULL,
  `totp_confirmado_em` datetime DEFAULT NULL,
  -- Último passo de 30 s aceite: o mesmo código nunca é aceite duas vezes.
  `totp_ultimo_passo` bigint unsigned DEFAULT NULL,
  `codigos_recuperacao` json DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `ultimo_login_em` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `administradores_plataforma_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Auditoria de eventos de conta: IP e detalhes (ex. HMAC do email nas falhas de login).
-- origem_id fica '' nos eventos anónimos (o ORM omite strings vazias, por isso precisa de valor por omissão).
ALTER TABLE `audit_log`
  MODIFY COLUMN `origem_id` varchar(150) NOT NULL DEFAULT '',
  ADD COLUMN `ip` varchar(45) DEFAULT NULL AFTER `motivo`,
  ADD COLUMN `detalhes` json DEFAULT NULL AFTER `ip`;
