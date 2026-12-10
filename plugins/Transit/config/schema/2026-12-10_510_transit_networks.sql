-- Several networks per freguesia (buses and trains together): the stops and
-- the departures say their network (the key of Transit.networks) and their
-- mode (bus or rail, from the route_type of the feed); a departure also keeps
-- the number of the train (trip_short_name). A stop code is unique within its
-- network only. The rows of before belong to the network the freguesia had
-- (feature configuration); the next import fills the mode and the numbers.

ALTER TABLE `transit_stops`
  ADD COLUMN `network` varchar(40) NOT NULL DEFAULT '' AFTER `tenant_id`,
  ADD COLUMN `mode` varchar(10) NOT NULL DEFAULT 'bus' AFTER `routes`;

UPDATE `transit_stops` `s`
  JOIN `tenant_features` `f` ON `f`.`tenant_id` = `s`.`tenant_id` AND `f`.`feature` = 'transit'
  SET `s`.`network` = COALESCE(JSON_UNQUOTE(JSON_EXTRACT(`f`.`config`, '$.network')), '');

ALTER TABLE `transit_stops`
  DROP INDEX `transit_stops_tenant_id_stop_code`,
  ADD UNIQUE KEY `transit_stops_tenant_id_network_stop_code` (`tenant_id`, `network`, `stop_code`);

ALTER TABLE `transit_departures`
  ADD COLUMN `network` varchar(40) NOT NULL DEFAULT '' AFTER `batch`,
  ADD COLUMN `mode` varchar(10) NOT NULL DEFAULT 'bus' AFTER `route`,
  ADD COLUMN `trip_name` varchar(50) DEFAULT NULL AFTER `mode`;

UPDATE `transit_departures` `d`
  JOIN `tenant_features` `f` ON `f`.`tenant_id` = `d`.`tenant_id` AND `f`.`feature` = 'transit'
  SET `d`.`network` = COALESCE(JSON_UNQUOTE(JSON_EXTRACT(`f`.`config`, '$.network')), '');

ALTER TABLE `transit_departures`
  DROP INDEX `transit_departures_tenant_id_batch_departs_at`,
  ADD KEY `transit_departures_tenant_id_network_batch_departs_at` (`tenant_id`, `network`, `batch`, `departs_at`);
