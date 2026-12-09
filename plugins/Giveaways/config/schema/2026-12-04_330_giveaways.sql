-- Giveaways domain ("Dar e receber na freguesia"): objects that residents
-- with an account offer to their neighbours for free. Whoever wants one
-- writes to the giver through the site (the email goes to the giver, who
-- answers directly). The junta can hide an offer.

CREATE TABLE `giveaway_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- The giver (a resident's account).
  `user_id` int unsigned NOT NULL,
  `title` varchar(120) NOT NULL,
  `description` text NOT NULL,
  -- Giveaways::CATEGORIES.
  `category` varchar(20) NOT NULL,
  -- Where to pick it up, roughly (a street or a place, never the door).
  `place` varchar(150) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `image_alt` varchar(255) DEFAULT NULL,
  `image_decorative` tinyint(1) NOT NULL DEFAULT 1,
  `image_focus_x` tinyint unsigned NOT NULL DEFAULT 50,
  `image_focus_y` tinyint unsigned NOT NULL DEFAULT 50,
  `image_width` smallint unsigned DEFAULT NULL,
  `image_height` smallint unsigned DEFAULT NULL,
  -- available, reserved, given (GiveawayItems::STATUSES).
  `status` varchar(20) NOT NULL DEFAULT 'available',
  -- Last day on the site (renewable by the giver).
  `expires_on` date NOT NULL,
  -- Hidden by the junta (moderation), with the reason told to the giver.
  `hidden_at` datetime DEFAULT NULL,
  `hidden_reason` varchar(255) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `giveaway_items_tenant_id_id` (`tenant_id`, `id`),
  KEY `giveaway_items_tenant_id_status_expires_on` (`tenant_id`, `status`, `expires_on`),
  KEY `giveaway_items_tenant_id_user_id` (`tenant_id`, `user_id`),
  CONSTRAINT `giveaway_items_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `giveaway_items_user` FOREIGN KEY (`tenant_id`, `user_id`) REFERENCES `users` (`tenant_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
