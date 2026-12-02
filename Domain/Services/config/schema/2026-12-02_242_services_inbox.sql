-- The service requests are followed up in the inbox (inbox_items). On top of
-- the common follow-up, a request records the checks made at the counter (the
-- identity of a service with in-person identification, the witnesses), and a
-- service may set how long its closed requests are kept.

ALTER TABLE `services`
  -- Months a closed request is kept (null: never deleted).
  ADD COLUMN `retention_months` smallint unsigned DEFAULT NULL AFTER `restricted`;

ALTER TABLE `service_requests`
  ADD COLUMN `identity_checked_at` datetime DEFAULT NULL AFTER `confirmed_at`,
  ADD COLUMN `identity_checked_by` int unsigned DEFAULT NULL AFTER `identity_checked_at`,
  ADD COLUMN `witnesses_checked_at` datetime DEFAULT NULL AFTER `identity_checked_by`,
  ADD COLUMN `witnesses_checked_by` int unsigned DEFAULT NULL AFTER `witnesses_checked_at`,
  ADD CONSTRAINT `service_requests_identity_checked_by` FOREIGN KEY (`tenant_id`, `identity_checked_by`) REFERENCES `users` (`tenant_id`, `id`),
  ADD CONSTRAINT `service_requests_witnesses_checked_by` FOREIGN KEY (`tenant_id`, `witnesses_checked_by`) REFERENCES `users` (`tenant_id`, `id`);

INSERT INTO `inbox_items` (`tenant_id`, `type`, `source_id`, `reference`, `title`, `status`, `permission`, `user_id`, `name`, `email`, `follow_path`, `created`, `updated`)
SELECT
  `service_requests`.`tenant_id`,
  'services',
  `service_requests`.`id`,
  CONCAT('Pedido n.º ', `service_requests`.`number`),
  LEFT(`services`.`title`, 255),
  'new',
  CASE WHEN `services`.`restricted` = 1 THEN 'services/restricted' ELSE NULL END,
  `service_requests`.`user_id`,
  `service_requests`.`name`,
  `service_requests`.`email`,
  CASE WHEN `service_requests`.`user_id` IS NULL THEN NULL ELSE CONCAT('/servicos/pedidos/', `service_requests`.`id`) END,
  `service_requests`.`confirmed_at`,
  `service_requests`.`updated`
FROM `service_requests`
INNER JOIN `services` ON `services`.`tenant_id` = `service_requests`.`tenant_id` AND `services`.`id` = `service_requests`.`service_id`
WHERE `service_requests`.`confirmed_at` IS NOT NULL;
