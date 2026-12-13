-- Pharmacies on duty by the hour: a shift is a window [starts_at, ends_at)
-- in UTC (Sunday 9h00 to the next Sunday 9h00, or one day), not a range of
-- dates. The schedule is the concelho's, so a pharmacy can be in another
-- freguesia (`freguesia`, empty for this one), with its point (for the
-- distance to the junta and the map), a short name (the bar «agora»), the
-- opening hours of the week (JSON, as the cemeteries', App\Core\Hours\OpeningHours,
-- key pharmacy-<id>; the old free text becomes the note) and a note on the
-- night service («ao postigo»).

ALTER TABLE `pharmacies`
  ADD COLUMN `short_name` varchar(80) DEFAULT NULL AFTER `name`,
  ADD COLUMN `freguesia` varchar(120) DEFAULT NULL AFTER `address`,
  ADD COLUMN `latitude` decimal(9,6) DEFAULT NULL AFTER `freguesia`,
  ADD COLUMN `longitude` decimal(9,6) DEFAULT NULL AFTER `latitude`,
  CHANGE COLUMN `opening_hours` `opening_hours_note` varchar(255) DEFAULT NULL;

ALTER TABLE `pharmacies`
  ADD COLUMN `opening_hours` json DEFAULT NULL AFTER `phone`,
  ADD COLUMN `night_note` varchar(255) DEFAULT NULL AFTER `opening_hours_note`;

ALTER TABLE `pharmacy_shifts`
  ADD COLUMN `starts_at` datetime DEFAULT NULL AFTER `pharmacy_id`,
  ADD COLUMN `ends_at` datetime DEFAULT NULL AFTER `starts_at`;

-- The old shifts ran from 9h00 of the first day to 9h00 of the day after the
-- last (the usual change of shift), in Lisbon time; without the time zone
-- tables, as UTC (one hour off in summer, for shifts already in the past).
UPDATE `pharmacy_shifts` SET
  `starts_at` = COALESCE(CONVERT_TZ(CONCAT(`starts_on`, ' 09:00:00'), 'Europe/Lisbon', '+00:00'), CONCAT(`starts_on`, ' 09:00:00')),
  `ends_at` = COALESCE(CONVERT_TZ(CONCAT(DATE_ADD(`ends_on`, INTERVAL 1 DAY), ' 09:00:00'), 'Europe/Lisbon', '+00:00'), CONCAT(DATE_ADD(`ends_on`, INTERVAL 1 DAY), ' 09:00:00'));

ALTER TABLE `pharmacy_shifts`
  DROP INDEX `pharmacy_shifts_tenant_id_dates`,
  DROP COLUMN `starts_on`,
  DROP COLUMN `ends_on`,
  MODIFY `starts_at` datetime NOT NULL,
  MODIFY `ends_at` datetime NOT NULL,
  ADD KEY `pharmacy_shifts_tenant_id_times` (`tenant_id`, `ends_at`, `starts_at`);
