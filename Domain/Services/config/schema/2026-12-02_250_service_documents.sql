-- Numbered documents with a verification code (the atestados and any other
-- service that issues one), and the end of the Atestados module: its three
-- types become services of the catalog of each freguesia that used them, and
-- its requests, documents, attachments, permission and settings move to the
-- services. The module's own migration (2026-12-02_150_atestados.sql) is gone
-- with the module: its tables are created here when missing (a new
-- installation), so that the conversion below always runs, and then dropped.

ALTER TABLE `services`
  ADD COLUMN `issues_document` tinyint(1) NOT NULL DEFAULT 0 AFTER `external_system`,
  -- Title and text of the issued document. The text has placeholders: {nome},
  -- {freguesia}, {concelho} and {key} of each field of the service.
  ADD COLUMN `document_title` varchar(150) DEFAULT NULL AFTER `issues_document`,
  ADD COLUMN `document_text` text DEFAULT NULL AFTER `document_title`;

-- A document issued for a request: number n/year per tenant, verification
-- code (public page /servicos/verificar), the PDF as a private file.
CREATE TABLE `service_documents` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `service_request_id` int unsigned NOT NULL,
  `year` smallint unsigned NOT NULL,
  `number` int unsigned NOT NULL,
  `verification_code` char(12) NOT NULL,
  `title` varchar(150) NOT NULL,
  `holder_name` varchar(150) NOT NULL,
  `file_id` int unsigned DEFAULT NULL,
  `issued_at` datetime NOT NULL,
  `issued_by` int unsigned DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_documents_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `service_documents_tenant_id_service_request_id` (`tenant_id`, `service_request_id`),
  UNIQUE KEY `service_documents_tenant_id_year_number` (`tenant_id`, `year`, `number`),
  UNIQUE KEY `service_documents_tenant_id_verification_code` (`tenant_id`, `verification_code`),
  CONSTRAINT `service_documents_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `service_documents_request` FOREIGN KEY (`tenant_id`, `service_request_id`) REFERENCES `service_requests` (`tenant_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `service_documents_file` FOREIGN KEY (`tenant_id`, `file_id`) REFERENCES `files` (`tenant_id`, `id`),
  CONSTRAINT `service_documents_issued_by` FOREIGN KEY (`tenant_id`, `issued_by`) REFERENCES `users` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The tables of the Atestados module, as its migration made them (only when
-- missing: a new installation).
CREATE TABLE IF NOT EXISTS `atestado_requests` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `type` varchar(30) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `tax_number` char(9) NOT NULL,
  `address` varchar(255) NOT NULL,
  `resident_since` smallint unsigned DEFAULT NULL,
  `purpose` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'submitted',
  `rejection_reason` text DEFAULT NULL,
  `year` smallint unsigned DEFAULT NULL,
  `number` int unsigned DEFAULT NULL,
  `issued_at` datetime DEFAULT NULL,
  `decided_by` int unsigned DEFAULT NULL,
  `verification_code` char(12) DEFAULT NULL,
  `file_id` int unsigned DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `atestado_requests_tenant_id_id` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `atestado_attachments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `atestado_request_id` int unsigned NOT NULL,
  `file_id` int unsigned NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `atestado_attachments_tenant_id_id` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Temporary links between the old and the new rows.
ALTER TABLE `services` ADD COLUMN `legacy_atestado_type` varchar(30) DEFAULT NULL;
ALTER TABLE `service_requests` ADD COLUMN `legacy_atestado_id` int unsigned DEFAULT NULL;

-- The three atestados in the catalog of each freguesia that had the feature
-- on or any request. A slug already taken stops the migration (nothing is
-- lost silently).
INSERT INTO `services` (`tenant_id`, `slug`, `title`, `summary`, `required_documents`, `request_mode`, `identity_check`, `witnesses`, `witness_fields`, `witnesses_registered`, `handled_in`, `issues_document`, `document_title`, `document_text`, `restricted`, `published`, `legacy_atestado_type`, `created`, `updated`)
SELECT `tenants`.`id`, `definitions`.`slug`, `definitions`.`title`, `definitions`.`summary`, 'Documento de identificação', 'both', 'in_person', 0, JSON_ARRAY(), 0, 'platform', 1, `definitions`.`title`, `definitions`.`text`, 1, 1, `definitions`.`type`, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM `tenants`
INNER JOIN (
  SELECT 'residence' AS `type`, 'atestado-de-residencia' AS `slug`, 'Atestado de residência' AS `title`, 'Confirma que vive na freguesia, na morada indicada.' AS `summary`,
    CONCAT('Para os devidos efeitos, atesta-se, com base na declaração do próprio e no conhecimento desta Junta de Freguesia, que {nome}, contribuinte fiscal n.º {nif}, reside em {morada}, na área desta freguesia.', CHAR(10), CHAR(10), 'O presente atestado destina-se a {finalidade}.', CHAR(10), CHAR(10), 'Atestado passado nos termos da alínea rr) do n.º 1 do artigo 16.º do Anexo I à Lei n.º 75/2013, de 12 de setembro.') AS `text`
  UNION ALL
  SELECT 'household', 'atestado-de-agregado-familiar', 'Atestado de composição do agregado familiar', 'Confirma quem vive consigo na mesma casa.',
    CONCAT('Para os devidos efeitos, atesta-se, com base na declaração do próprio e no conhecimento desta Junta de Freguesia, que {nome}, contribuinte fiscal n.º {nif}, residente em {morada}, na área desta freguesia, tem o seguinte agregado familiar:', CHAR(10), CHAR(10), '{agregado}', CHAR(10), CHAR(10), 'O presente atestado destina-se a {finalidade}.', CHAR(10), CHAR(10), 'Atestado passado nos termos da alínea rr) do n.º 1 do artigo 16.º do Anexo I à Lei n.º 75/2013, de 12 de setembro.')
  UNION ALL
  SELECT 'economic_status', 'atestado-de-situacao-economica', 'Atestado de situação económica', 'Confirma a situação económica que declara, por exemplo para apoios sociais ou isenções.',
    CONCAT('Para os devidos efeitos, atesta-se, com base na declaração do próprio, prestada sob compromisso de honra, e no conhecimento desta Junta de Freguesia, que {nome}, contribuinte fiscal n.º {nif}, residente em {morada}, na área desta freguesia, tem a seguinte situação económica:', CHAR(10), CHAR(10), '{rendimentos}', CHAR(10), CHAR(10), 'O presente atestado destina-se a {finalidade}.', CHAR(10), CHAR(10), 'Atestado passado nos termos da alínea rr) do n.º 1 do artigo 16.º do Anexo I à Lei n.º 75/2013, de 12 de setembro.')
) AS `definitions`
WHERE `tenants`.`id` IN (
  SELECT `tenant_id` FROM `tenant_features` WHERE `feature` = 'atestados' AND `enabled` = 1
  UNION
  SELECT `tenant_id` FROM `atestado_requests`
);

-- Their questions.
INSERT INTO `service_fields` (`tenant_id`, `service_id`, `field_key`, `label`, `type`, `description`, `required`, `position`, `created`, `updated`)
SELECT `services`.`tenant_id`, `services`.`id`, `questions`.`field_key`, `questions`.`label`, `questions`.`type`, `questions`.`description`, `questions`.`required`, `questions`.`position`, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM `services`
INNER JOIN (
  SELECT NULL AS `only_for`, 'nif' AS `field_key`, 'NIF' AS `label`, 'tax_number' AS `type`, NULL AS `description`, 1 AS `required`, 1 AS `position`
  UNION ALL SELECT NULL, 'morada', 'Morada', 'address', 'Rua, número, andar e código postal.', 1, 2
  UNION ALL SELECT 'residence', 'reside_desde', 'Vive nesta morada desde (ano)', 'number', 'Opcional. Por exemplo: 2015.', 0, 3
  UNION ALL SELECT 'household', 'agregado', 'Agregado familiar', 'textarea', 'Uma pessoa por linha, com o nome, o parentesco e a data de nascimento.', 1, 3
  UNION ALL SELECT 'economic_status', 'rendimentos', 'Rendimentos do agregado', 'textarea', 'Os rendimentos mensais do agregado e a sua origem (salário, pensão, subsídio).', 1, 3
  UNION ALL SELECT NULL, 'finalidade', 'Para que é', 'text', 'Por exemplo: apresentar no centro de saúde, na escola, nas Finanças.', 1, 4
) AS `questions` ON `questions`.`only_for` IS NULL OR `questions`.`only_for` = `services`.`legacy_atestado_type`
WHERE `services`.`legacy_atestado_type` IS NOT NULL;

-- The requests, numbered after the service requests the freguesia already has.
INSERT INTO `service_requests` (`tenant_id`, `number`, `service_id`, `user_id`, `name`, `email`, `answers`, `confirmed_at`, `legacy_atestado_id`, `created`, `updated`)
SELECT
  `atestado_requests`.`tenant_id`,
  COALESCE(`highest`.`number`, 0) + ROW_NUMBER() OVER (PARTITION BY `atestado_requests`.`tenant_id` ORDER BY `atestado_requests`.`id`),
  `services`.`id`,
  `atestado_requests`.`user_id`,
  `atestado_requests`.`full_name`,
  `users`.`email`,
  JSON_ARRAY_APPEND(
    IF(`atestado_requests`.`details` IS NULL OR `atestado_requests`.`type` = 'residence',
      IF(`atestado_requests`.`resident_since` IS NULL,
        JSON_ARRAY(JSON_OBJECT('key', 'nif', 'label', 'NIF', 'value', `atestado_requests`.`tax_number`), JSON_OBJECT('key', 'morada', 'label', 'Morada', 'value', `atestado_requests`.`address`)),
        JSON_ARRAY(JSON_OBJECT('key', 'nif', 'label', 'NIF', 'value', `atestado_requests`.`tax_number`), JSON_OBJECT('key', 'morada', 'label', 'Morada', 'value', `atestado_requests`.`address`), JSON_OBJECT('key', 'reside_desde', 'label', 'Vive nesta morada desde (ano)', 'value', CAST(`atestado_requests`.`resident_since` AS CHAR)))),
      JSON_ARRAY(
        JSON_OBJECT('key', 'nif', 'label', 'NIF', 'value', `atestado_requests`.`tax_number`),
        JSON_OBJECT('key', 'morada', 'label', 'Morada', 'value', `atestado_requests`.`address`),
        IF(`atestado_requests`.`type` = 'household',
          JSON_OBJECT('key', 'agregado', 'label', 'Agregado familiar', 'value', `atestado_requests`.`details`),
          JSON_OBJECT('key', 'rendimentos', 'label', 'Rendimentos do agregado', 'value', `atestado_requests`.`details`)))),
    '$', JSON_OBJECT('key', 'finalidade', 'label', 'Para que é', 'value', `atestado_requests`.`purpose`)),
  `atestado_requests`.`created`,
  `atestado_requests`.`id`,
  `atestado_requests`.`created`,
  `atestado_requests`.`updated`
FROM `atestado_requests`
INNER JOIN `services` ON `services`.`tenant_id` = `atestado_requests`.`tenant_id` AND `services`.`legacy_atestado_type` = `atestado_requests`.`type`
INNER JOIN `users` ON `users`.`tenant_id` = `atestado_requests`.`tenant_id` AND `users`.`id` = `atestado_requests`.`user_id`
LEFT JOIN (SELECT `tenant_id`, MAX(`number`) AS `number` FROM `service_requests` GROUP BY `tenant_id`) AS `highest` ON `highest`.`tenant_id` = `atestado_requests`.`tenant_id`;

-- Attachments and issued documents.
INSERT INTO `service_request_files` (`tenant_id`, `service_request_id`, `file_id`, `created`, `updated`)
SELECT `atestado_attachments`.`tenant_id`, `service_requests`.`id`, `atestado_attachments`.`file_id`, `atestado_attachments`.`created`, `atestado_attachments`.`updated`
FROM `atestado_attachments`
INNER JOIN `service_requests` ON `service_requests`.`tenant_id` = `atestado_attachments`.`tenant_id` AND `service_requests`.`legacy_atestado_id` = `atestado_attachments`.`atestado_request_id`;

INSERT INTO `service_documents` (`tenant_id`, `service_request_id`, `year`, `number`, `verification_code`, `title`, `holder_name`, `file_id`, `issued_at`, `issued_by`, `created`, `updated`)
SELECT `atestado_requests`.`tenant_id`, `service_requests`.`id`, `atestado_requests`.`year`, `atestado_requests`.`number`, `atestado_requests`.`verification_code`, `services`.`document_title`, `atestado_requests`.`full_name`, `atestado_requests`.`file_id`, `atestado_requests`.`issued_at`, `atestado_requests`.`decided_by`, `atestado_requests`.`issued_at`, `atestado_requests`.`updated`
FROM `atestado_requests`
INNER JOIN `service_requests` ON `service_requests`.`tenant_id` = `atestado_requests`.`tenant_id` AND `service_requests`.`legacy_atestado_id` = `atestado_requests`.`id`
INNER JOIN `services` ON `services`.`tenant_id` = `service_requests`.`tenant_id` AND `services`.`id` = `service_requests`.`service_id`
WHERE `atestado_requests`.`status` = 'issued';

UPDATE `files` SET `category` = 'service_requests' WHERE `category` = 'atestado_attachments';
UPDATE `files` SET `category` = 'service_documents' WHERE `category` = 'atestados';
UPDATE `files` SET `category` = 'service_signature' WHERE `category` = 'atestados_signature';

-- Their rows in the inbox (sensitive data: the permission of the services).
INSERT INTO `inbox_items` (`tenant_id`, `type`, `source_id`, `reference`, `title`, `status`, `permission`, `user_id`, `name`, `email`, `follow_path`, `response`, `closed_at`, `created`, `updated`)
SELECT
  `service_requests`.`tenant_id`, 'services', `service_requests`.`id`, CONCAT('Pedido n.º ', `service_requests`.`number`), `services`.`title`,
  CASE `atestado_requests`.`status` WHEN 'issued' THEN 'done' WHEN 'rejected' THEN 'rejected' ELSE 'new' END,
  'services/restricted', `service_requests`.`user_id`, `service_requests`.`name`, `service_requests`.`email`, CONCAT('/servicos/pedidos/', `service_requests`.`id`),
  `atestado_requests`.`rejection_reason`,
  CASE `atestado_requests`.`status` WHEN 'issued' THEN `atestado_requests`.`issued_at` WHEN 'rejected' THEN `atestado_requests`.`updated` ELSE NULL END,
  `atestado_requests`.`created`, `atestado_requests`.`updated`
FROM `atestado_requests`
INNER JOIN `service_requests` ON `service_requests`.`tenant_id` = `atestado_requests`.`tenant_id` AND `service_requests`.`legacy_atestado_id` = `atestado_requests`.`id`
INNER JOIN `services` ON `services`.`tenant_id` = `service_requests`.`tenant_id` AND `services`.`id` = `service_requests`.`service_id`;

-- The permission atestados/manage becomes services/restricted.
INSERT INTO `user_permissions` (`tenant_id`, `user_id`, `module`, `permission`, `created`, `updated`)
SELECT `old`.`tenant_id`, `old`.`user_id`, 'services', 'restricted', `old`.`created`, UTC_TIMESTAMP()
FROM (SELECT `tenant_id`, `user_id`, `created` FROM `user_permissions` WHERE `module` = 'atestados' AND `permission` = 'manage') AS `old`
LEFT JOIN (SELECT `tenant_id`, `user_id` FROM `user_permissions` WHERE `module` = 'services' AND `permission` = 'restricted') AS `new`
  ON `new`.`tenant_id` = `old`.`tenant_id` AND `new`.`user_id` = `old`.`user_id`
WHERE `new`.`user_id` IS NULL;
DELETE FROM `user_permissions` WHERE `module` = 'atestados';

-- The feature atestados becomes services, with its settings (the signatory).
UPDATE `tenant_features` AS `services_feature`
INNER JOIN `tenant_features` AS `atestados_feature` ON `atestados_feature`.`tenant_id` = `services_feature`.`tenant_id` AND `atestados_feature`.`feature` = 'atestados'
SET `services_feature`.`enabled` = GREATEST(`services_feature`.`enabled`, `atestados_feature`.`enabled`),
    `services_feature`.`config` = JSON_MERGE_PATCH(COALESCE(`services_feature`.`config`, JSON_OBJECT()), COALESCE(`atestados_feature`.`config`, JSON_OBJECT()))
WHERE `services_feature`.`feature` = 'services';
INSERT INTO `tenant_features` (`tenant_id`, `feature`, `enabled`, `config`, `created`, `updated`)
SELECT `atestados_feature`.`tenant_id`, 'services', `atestados_feature`.`enabled`, `atestados_feature`.`config`, UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM (SELECT `tenant_id`, `enabled`, `config` FROM `tenant_features` WHERE `feature` = 'atestados') AS `atestados_feature`
LEFT JOIN (SELECT `tenant_id` FROM `tenant_features` WHERE `feature` = 'services') AS `services_feature` ON `services_feature`.`tenant_id` = `atestados_feature`.`tenant_id`
WHERE `services_feature`.`tenant_id` IS NULL;
DELETE FROM `tenant_features` WHERE `feature` = 'atestados';

ALTER TABLE `services` DROP COLUMN `legacy_atestado_type`;
ALTER TABLE `service_requests` DROP COLUMN `legacy_atestado_id`;
DROP TABLE `atestado_attachments`;
DROP TABLE `atestado_requests`;
