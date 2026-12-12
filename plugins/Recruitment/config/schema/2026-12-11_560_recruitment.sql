-- Recruitment domain: the procedimentos concursais of the junta (recruitment
-- of workers), published on the site with the documents the law asks the
-- employer to publish there (Portaria n.º 233/2022): the notice, the lists
-- of candidates, the minutes of the jury with the criteria, the results and
-- the final ranking.

CREATE TABLE `recruitment_procedures` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `slug` varchar(120) NOT NULL,
  -- The post, as in the notice (e.g. «Assistente operacional: cantoneiro de
  -- limpeza»).
  `title` varchar(200) NOT NULL,
  -- Reference of the notice (e.g. «Aviso n.º 1234/2026, Diário da República,
  -- 2.ª série») and the code of the offer on the Bolsa de Emprego Público.
  `reference` varchar(255) DEFAULT NULL,
  `bep_code` varchar(40) DEFAULT NULL,
  `positions` smallint unsigned NOT NULL DEFAULT 1,
  -- RecruitmentProcedures::EMPLOYMENT.
  `employment` varchar(20) NOT NULL DEFAULT 'indefinite',
  -- Plain text: functions, requirements, how to apply.
  `summary` text DEFAULT NULL,
  -- Local dates.
  `applications_from` date NOT NULL,
  `applications_until` date NOT NULL,
  -- in_progress, completed, cancelled (RecruitmentProcedures::STAGES).
  `stage` varchar(20) NOT NULL DEFAULT 'in_progress',
  `stage_note` varchar(255) DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 0,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `recruitment_procedures_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `recruitment_procedures_tenant_id_slug` (`tenant_id`, `slug`),
  KEY `recruitment_procedures_tenant_id_published` (`tenant_id`, `published`, `applications_until`),
  CONSTRAINT `recruitment_procedures_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Documents of a procedure, each with its kind, title and day of publication.
CREATE TABLE `recruitment_files` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `procedure_id` int unsigned NOT NULL,
  -- RecruitmentFiles::KINDS.
  `kind` varchar(20) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  -- Local date.
  `published_on` date NOT NULL,
  `file_id` int unsigned NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `recruitment_files_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `recruitment_files_tenant_id_file_id` (`tenant_id`, `file_id`),
  KEY `recruitment_files_tenant_id_procedure` (`tenant_id`, `procedure_id`, `published_on`),
  CONSTRAINT `recruitment_files_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `recruitment_files_procedure` FOREIGN KEY (`tenant_id`, `procedure_id`) REFERENCES `recruitment_procedures` (`tenant_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `recruitment_files_file` FOREIGN KEY (`tenant_id`, `file_id`) REFERENCES `files` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
