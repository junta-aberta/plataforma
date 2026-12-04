-- Inventory domain: the operational side of the inventory and registry of the
-- freguesia's assets (Lei 75/2013, art. 16.º): what each asset is, where it is,
-- who is responsible, its state and write-off, with the history of
-- maintenance and inspections. No accounting (valuation, depreciation and the
-- asset accounts stay in the accounting software, which receives the export).

CREATE TABLE `inventory_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- Inventory number of the freguesia (n.º 12), on the QR label.
  `number` int unsigned NOT NULL,
  -- Code of an earlier survey or of the accounting software, if any.
  `legacy_code` varchar(50) DEFAULT NULL,
  `name` varchar(200) NOT NULL,
  -- InventoryItems::CATEGORIES.
  `category` varchar(30) NOT NULL,
  `description` text DEFAULT NULL,
  `brand_model` varchar(150) DEFAULT NULL,
  `serial_number` varchar(100) DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `responsible` varchar(150) DEFAULT NULL,
  -- InventoryItems::STATUSES.
  `status` varchar(20) NOT NULL DEFAULT 'in_use',
  `acquired_on` date DEFAULT NULL,
  `supplier` varchar(150) DEFAULT NULL,
  -- Information for the export only; never valued or depreciated here.
  `acquisition_value` decimal(12,2) DEFAULT NULL,
  `written_off_on` date DEFAULT NULL,
  `write_off_reason` varchar(255) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `image_alt` varchar(255) DEFAULT NULL,
  `image_decorative` tinyint(1) NOT NULL DEFAULT 0,
  `image_focus_x` tinyint unsigned NOT NULL DEFAULT 50,
  `image_focus_y` tinyint unsigned NOT NULL DEFAULT 50,
  `image_width` smallint unsigned DEFAULT NULL,
  `image_height` smallint unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventory_items_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `inventory_items_tenant_id_number` (`tenant_id`, `number`),
  KEY `inventory_items_tenant_id_category` (`tenant_id`, `category`),
  KEY `inventory_items_tenant_id_status` (`tenant_id`, `status`),
  CONSTRAINT `inventory_items_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The history of an asset: maintenance, repairs, inspections, moves; with the
-- date of the next one when there is one (the playground equipment has
-- mandatory inspections, DL 203/2015).
CREATE TABLE `inventory_events` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `item_id` int unsigned NOT NULL,
  `happened_on` date NOT NULL,
  -- InventoryEvents::KINDS.
  `kind` varchar(20) NOT NULL,
  `description` text NOT NULL,
  `done_by` varchar(150) DEFAULT NULL,
  `next_due_on` date DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventory_events_tenant_id_id` (`tenant_id`, `id`),
  KEY `inventory_events_tenant_id_item_id` (`tenant_id`, `item_id`),
  KEY `inventory_events_tenant_id_next_due_on` (`tenant_id`, `next_due_on`),
  CONSTRAINT `inventory_events_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `inventory_events_item` FOREIGN KEY (`tenant_id`, `item_id`) REFERENCES `inventory_items` (`tenant_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
