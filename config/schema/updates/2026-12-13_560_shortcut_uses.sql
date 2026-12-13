-- The «Criar» menu of the management area (App\Core\Shortcuts): each time an
-- account opens the page to create something (from the menu or from the
-- «Novo …» button of a list), one row, so that the menu offers first what
-- that account used most in the last Shortcuts.days days. Deleted after
-- those days (retention_purge). Only the account, the feature and the time (created).

CREATE TABLE `shortcut_uses` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `feature` varchar(50) NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `shortcut_uses_tenant_id_id` (`tenant_id`, `id`),
  KEY `shortcut_uses_tenant_id_user_id_created` (`tenant_id`, `user_id`, `created`),
  KEY `shortcut_uses_tenant_id_created` (`tenant_id`, `created`),
  CONSTRAINT `shortcut_uses_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `shortcut_uses_user` FOREIGN KEY (`tenant_id`, `user_id`) REFERENCES `users` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
