-- Opening hours of each cemetery as a week (App\Core\Hours\OpeningHours, like
-- the junta's: JSON of ISO weekday => up to two ranges) and a free note. The
-- old free text is kept as the note. The special days are in the core table
-- special_days (schedule_key 'cemetery-<id>').

ALTER TABLE `cemeteries`
  ADD COLUMN `opening_hours_note` varchar(500) DEFAULT NULL AFTER `opening_hours`;
UPDATE `cemeteries` SET `opening_hours_note` = LEFT(`opening_hours`, 500), `opening_hours` = NULL;
ALTER TABLE `cemeteries`
  MODIFY COLUMN `opening_hours` json DEFAULT NULL;
