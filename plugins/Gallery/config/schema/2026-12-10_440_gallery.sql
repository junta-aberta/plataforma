-- Gallery domain (photo gallery): albums of photos of the freguesia (a
-- festival, the opening of a park, a walk), published by the junta. The
-- photos are the album's files (App\Core\Files\Photos: table files, attached
-- to the album, in order, with their description and the cover marked as
-- featured), like the photos of the other contents.

CREATE TABLE `gallery_albums` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `title` varchar(150) NOT NULL,
  `slug` varchar(160) NOT NULL,
  `description` text DEFAULT NULL,
  -- Day of the photos (the event), shown and used for the order.
  `taken_on` date DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 0,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `gallery_albums_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `gallery_albums_tenant_id_slug` (`tenant_id`, `slug`),
  KEY `gallery_albums_tenant_id_published_taken_on` (`tenant_id`, `published`, `taken_on`),
  CONSTRAINT `gallery_albums_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
