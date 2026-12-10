-- A circular trip (it ends where it started): its headsign is then the name of
-- the line, shown without "para" (Transit\Service\GtfsFeed::departures()).
-- The next import writes it; the stop names in capitals become the usual
-- form at the same time.
ALTER TABLE `transit_departures`
  ADD COLUMN `circular` tinyint(1) NOT NULL DEFAULT 0 AFTER `headsign`;
