-- The follow-up of the issues moves to the inbox (inbox_items): the confirmed
-- issues get their row there, with the common statuses, and the issues table
-- keeps only the report itself (confirmed_at null: not confirmed yet).

INSERT INTO `inbox_items` (`tenant_id`, `type`, `source_id`, `reference`, `title`, `status`, `name`, `email`, `response`, `internal_notes`, `closed_at`, `created`, `updated`)
SELECT
  `tenant_id`,
  'issues',
  `id`,
  CONCAT('Ocorrência n.º ', `number`),
  LEFT(CONCAT(CASE `category`
    WHEN 'roads' THEN 'Pavimento, passeios e buracos'
    WHEN 'lighting' THEN 'Iluminação pública'
    WHEN 'cleaning' THEN 'Limpeza e recolha de lixo'
    WHEN 'green_spaces' THEN 'Jardins e espaços verdes'
    WHEN 'signage' THEN 'Sinalização e trânsito'
    WHEN 'urban_furniture' THEN 'Bancos, parques infantis e mobiliário urbano'
    WHEN 'animals' THEN 'Animais abandonados ou perigosos'
    ELSE 'Outro'
  END, ', ', `address`), 255),
  CASE `status`
    WHEN 'in_progress' THEN 'in_progress'
    WHEN 'resolved' THEN 'done'
    WHEN 'rejected' THEN 'rejected'
    ELSE 'new'
  END,
  `reporter_name`,
  `reporter_email`,
  `response`,
  `internal_notes`,
  `resolved_at`,
  COALESCE(`confirmed_at`, `created`),
  `updated`
FROM `issues`
WHERE `status` <> 'unconfirmed';

ALTER TABLE `issues`
  DROP INDEX `issues_tenant_id_status_created`,
  DROP COLUMN `status`,
  DROP COLUMN `resolved_at`,
  DROP COLUMN `response`,
  DROP COLUMN `internal_notes`,
  ADD KEY `issues_tenant_id_confirmed_at` (`tenant_id`, `confirmed_at`);
