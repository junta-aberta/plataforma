-- The follow-up of the contact messages moves to the inbox (inbox_items): the
-- confirmed messages get their row there, with the common statuses, and the
-- contact_requests table keeps only the message (confirmed_at null: not
-- confirmed yet).

INSERT INTO `inbox_items` (`tenant_id`, `type`, `source_id`, `reference`, `title`, `status`, `name`, `email`, `response`, `internal_notes`, `closed_at`, `created`, `updated`)
SELECT
  `tenant_id`,
  'requests',
  `id`,
  CONCAT('Pedido n.º ', `number`),
  LEFT(`subject`, 255),
  CASE `status`
    WHEN 'answered' THEN 'done'
    WHEN 'closed' THEN 'done'
    ELSE 'new'
  END,
  `name`,
  `email`,
  `response`,
  `internal_notes`,
  CASE WHEN `status` IN ('answered', 'closed') THEN COALESCE(`answered_at`, `updated`) ELSE NULL END,
  COALESCE(`confirmed_at`, `created`),
  `updated`
FROM `contact_requests`
WHERE `status` <> 'unconfirmed';

ALTER TABLE `contact_requests`
  DROP INDEX `contact_requests_tenant_id_status_created`,
  DROP COLUMN `status`,
  DROP COLUMN `answered_at`,
  DROP COLUMN `response`,
  DROP COLUMN `internal_notes`,
  ADD KEY `contact_requests_tenant_id_confirmed_at` (`tenant_id`, `confirmed_at`);
