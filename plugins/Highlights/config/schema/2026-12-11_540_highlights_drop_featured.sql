-- The highlights no longer have "destacar em grande": the home page shows
-- one at a time in its «Destaque» place, the first of the order.
ALTER TABLE `highlights`
  DROP COLUMN `featured`;
