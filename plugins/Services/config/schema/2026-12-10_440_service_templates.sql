-- Ready-made services (Services\Service\ServiceTemplates): the key of the
-- template a service was made from, so that the management area offers each
-- template only once. The service is an ordinary row of the catalog, edited
-- like any other; null for the services made from scratch.

ALTER TABLE `services`
  ADD COLUMN `template` varchar(40) DEFAULT NULL AFTER `slug`,
  ADD UNIQUE KEY `services_tenant_id_template` (`tenant_id`, `template`);
