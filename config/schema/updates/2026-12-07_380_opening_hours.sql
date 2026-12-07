-- Opening hours of the junta (App\Core\Hours; the cemeteries' are in the
-- Cemetery module's migration 381): the week as JSON
-- {"1": [["09:00", "12:30"], ["14:00", "17:30"]], ..., "7": []} (ISO weekday =>
-- up to two ranges, none = closed), a free note (e.g. the summer hours), and
-- the special days (closures, other hours) of every schedule in one core
-- table. The holidays of the concelho close by default (Calendas).
--
-- The old hours were free text (lines of "days: hours"): they cannot be read
-- as a week, and are cleared (no freguesia uses the platform yet; the
-- demonstration is seeded again).

UPDATE `tenants` SET `opening_hours` = NULL;
ALTER TABLE `tenants`
  ADD COLUMN `opening_hours_note` varchar(500) DEFAULT NULL AFTER `opening_hours`;

-- A date whose hours replace the week's: a closure, other hours, a holiday
-- when it opens. schedule_key: 'junta' or 'cemetery-<id>' (OpeningHours::key()).
-- hours: JSON list of ranges; [] = closed all day.
CREATE TABLE `special_days` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `schedule_key` varchar(40) NOT NULL,
  `date` date NOT NULL,
  `label` varchar(150) NOT NULL,
  `hours` json NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `special_days_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `special_days_tenant_id_schedule_key_date` (`tenant_id`, `schedule_key`, `date`),
  CONSTRAINT `special_days_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
