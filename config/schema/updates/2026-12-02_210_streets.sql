-- Streets of the freguesia (core): the official list with the postal codes,
-- public (/ruas) and suggested in the addresses of the other modules.

CREATE TABLE `streets` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `name` varchar(200) NOT NULL,
  -- NNNN-NNN.
  `postal_code` char(8) DEFAULT NULL,
  -- Place (lugar) of the freguesia, when the junta uses them.
  `locality` varchar(100) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `streets_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `streets_tenant_id_name_postal_code` (`tenant_id`, `name`, `postal_code`),
  KEY `streets_tenant_id_name` (`tenant_id`, `name`),
  CONSTRAINT `streets_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
