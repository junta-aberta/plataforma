-- Documents domain: documents the junta publishes (editais, minutes, accounts,
-- budgets, regulations), each with one file (private file, served by the Files
-- controller only while the document is published).

CREATE TABLE `documents` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `title` varchar(200) NOT NULL,
  -- edital, minutes, accounts, budget, regulations, other (Documents.categories).
  `category` varchar(30) NOT NULL,
  `description` text DEFAULT NULL,
  -- Publication date (UTC): empty is a draft, a future date schedules it.
  `published_at` datetime DEFAULT NULL,
  `file_id` int unsigned NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `documents_tenant_id_id` (`tenant_id`, `id`),
  KEY `documents_tenant_id_published_at` (`tenant_id`, `published_at`),
  KEY `documents_tenant_id_category` (`tenant_id`, `category`, `published_at`),
  KEY `documents_tenant_id_file_id` (`tenant_id`, `file_id`),
  CONSTRAINT `documents_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `documents_file` FOREIGN KEY (`tenant_id`, `file_id`) REFERENCES `files` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
