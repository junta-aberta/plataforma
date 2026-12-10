-- Transit domain: the next buses at the stops the junta chose, from the
-- open GTFS feed of the network of the concelho (Transit\Service\TransitImport,
-- imports_run). Only what the site shows is kept, per freguesia: the stops of
-- the network (to choose from) and the departures of the chosen ones for the
-- next days. The feed itself stays in a download cache, never in the database.

CREATE TABLE `transit_stops` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- stop_id of the feed.
  `stop_code` varchar(64) NOT NULL,
  `name` varchar(200) NOT NULL,
  `latitude` decimal(9,6) DEFAULT NULL,
  `longitude` decimal(9,6) DEFAULT NULL,
  -- The lines that stop there ("061, 062, 170"), to tell apart the stops of
  -- the same name.
  `routes` varchar(255) DEFAULT NULL,
  -- Chosen by the junta: its departures are on the site.
  `selected` tinyint(1) NOT NULL DEFAULT 0,
  -- No longer in the feed (a chosen stop stays, without departures).
  `missing` tinyint(1) NOT NULL DEFAULT 0,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transit_stops_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `transit_stops_tenant_id_stop_code` (`tenant_id`, `stop_code`),
  KEY `transit_stops_tenant_id_selected` (`tenant_id`, `selected`, `name`),
  CONSTRAINT `transit_stops_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `transit_departures` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- The import that wrote it: the site reads only the last complete one
  -- (feature configuration), then the older ones are deleted.
  `batch` char(16) NOT NULL,
  `stop_code` varchar(64) NOT NULL,
  -- UTC.
  `departs_at` datetime NOT NULL,
  -- route_short_name (or long name) and trip_headsign of the feed.
  `route` varchar(100) NOT NULL,
  `headsign` varchar(200) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transit_departures_tenant_id_id` (`tenant_id`, `id`),
  KEY `transit_departures_tenant_id_batch_departs_at` (`tenant_id`, `batch`, `departs_at`),
  CONSTRAINT `transit_departures_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
