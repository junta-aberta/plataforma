-- Accounts: users per tenant (scoped), roles, per-module permissions,
-- account tokens and platform administrators (global).

-- The email is stored normalised (trimmed, lower case, NFC): the same email
-- with different case or surrounding spaces is the same email.
CREATE TABLE `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `email` varchar(254) NOT NULL,
  `name` varchar(150) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` datetime DEFAULT NULL,
  `password_changed_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `users_tenant_id_email` (`tenant_id`, `email`),
  CONSTRAINT `users_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fixed roles: fregues, staff, executivo, junta_admin.
CREATE TABLE `user_roles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `role` varchar(30) NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_roles_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `user_roles_unique` (`tenant_id`, `user_id`, `role`),
  CONSTRAINT `user_roles_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `user_roles_user` FOREIGN KEY (`tenant_id`, `user_id`) REFERENCES `users` (`tenant_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Per-module permissions (e.g. acao_social/view): required for sensitive data,
-- on top of the role.
CREATE TABLE `user_permissions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `module` varchar(40) NOT NULL,
  `permission` varchar(40) NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_permissions_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `user_permissions_unique` (`tenant_id`, `user_id`, `module`, `permission`),
  CONSTRAINT `user_permissions_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `user_permissions_user` FOREIGN KEY (`tenant_id`, `user_id`) REFERENCES `users` (`tenant_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Single-use links (e.g. setting the password). Only the SHA-256 hash of the token is stored.
CREATE TABLE `account_tokens` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `type` varchar(30) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `account_tokens_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `account_tokens_tenant_id_token_hash` (`tenant_id`, `token_hash`),
  KEY `account_tokens_tenant_id_user` (`tenant_id`, `user_id`),
  CONSTRAINT `account_tokens_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `account_tokens_user` FOREIGN KEY (`tenant_id`, `user_id`) REFERENCES `users` (`tenant_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Platform administrators: global table (no tenant). The only ones who obtain a
-- GlobalAuthorization. 2FA (TOTP) is mandatory; the secret is encrypted;
-- recovery codes are stored hashed.
CREATE TABLE `platform_admins` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(254) NOT NULL,
  `name` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `totp_secret` varchar(255) DEFAULT NULL,
  `totp_confirmed_at` datetime DEFAULT NULL,
  -- Last accepted 30 s step: the same code is never accepted twice.
  `totp_last_step` bigint unsigned DEFAULT NULL,
  `recovery_codes` json DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` datetime DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `platform_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit of account events: IP and details (e.g. HMAC of the email on login failures).
-- actor_id is '' for anonymous events (the ORM omits empty strings, so it needs a default).
ALTER TABLE `audit_log`
  MODIFY COLUMN `actor_id` varchar(150) NOT NULL DEFAULT '',
  ADD COLUMN `ip` varchar(45) DEFAULT NULL AFTER `reason`,
  ADD COLUMN `details` json DEFAULT NULL AFTER `ip`;
