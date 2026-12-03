-- When what a notice announces happens (the day and time of a water cut, the
-- days of a closed road), shown in evidence; distinct from starts_at/ends_at,
-- the period the notice is published. UTC; both empty when it has no date, the
-- end empty for a single moment.

ALTER TABLE `notices`
  ADD COLUMN `occurs_from` datetime DEFAULT NULL AFTER `urgent`,
  ADD COLUMN `occurs_until` datetime DEFAULT NULL AFTER `occurs_from`;
