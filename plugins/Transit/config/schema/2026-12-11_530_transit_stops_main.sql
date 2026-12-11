-- The main stop, chosen by the junta among the stops on the site: its next
-- departure is in the bar «agora» of every page. One at most per freguesia
-- (kept by the management); without one, the bar shows the next departure of
-- all the chosen stops.
ALTER TABLE `transit_stops`
  ADD COLUMN `main` tinyint(1) NOT NULL DEFAULT 0 AFTER `selected`;
