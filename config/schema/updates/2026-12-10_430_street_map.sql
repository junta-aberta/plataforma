-- Map of the freguesia (core, src/Core/Streets): the boundary (from
-- OpenStreetMap) and the map tiles of the freguesia (an extract of a
-- Protomaps build of OpenStreetMap), and the lines of its streets, read from
-- those tiles; made once by `php bin/nata.php freguesia_map`. The issue form
-- shows the map, and the street nearest to the pin fills in the address.

CREATE TABLE `tenant_maps` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- OpenStreetMap relation of the freguesia's boundary, and its name there.
  `osm_relation_id` bigint unsigned NOT NULL,
  `osm_name` varchar(200) NOT NULL,
  -- Outer rings of the boundary, simplified: [[[lng, lat], ...], ...] (WGS84).
  `boundary` json NOT NULL,
  `min_latitude` decimal(9,6) NOT NULL,
  `min_longitude` decimal(9,6) NOT NULL,
  `max_latitude` decimal(9,6) NOT NULL,
  `max_longitude` decimal(9,6) NOT NULL,
  -- Extract of the map tiles (PMTiles), relative to public/.
  `tiles_path` varchar(255) NOT NULL,
  `tiles_min_zoom` tinyint unsigned NOT NULL,
  `tiles_max_zoom` tinyint unsigned NOT NULL,
  -- Where the tiles came from (the Protomaps build).
  `tiles_source` varchar(255) NOT NULL,
  `imported_at` datetime NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenant_maps_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `tenant_maps_tenant_id` (`tenant_id`),
  CONSTRAINT `tenant_maps_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `street_lines` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `name` varchar(200) NOT NULL,
  -- Bounding box, to find the lines near a point with the index.
  `min_latitude` decimal(9,6) NOT NULL,
  `min_longitude` decimal(9,6) NOT NULL,
  `max_latitude` decimal(9,6) NOT NULL,
  `max_longitude` decimal(9,6) NOT NULL,
  -- [[lng, lat], ...] (WGS84).
  `points` json NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `street_lines_tenant_id_id` (`tenant_id`, `id`),
  KEY `street_lines_tenant_id_min_latitude` (`tenant_id`, `min_latitude`),
  CONSTRAINT `street_lines_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
