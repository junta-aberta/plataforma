-- Outages imported from the open data of E-REDES (Domain\Outages\Service\EredesImport).
-- An imported outage arrives hidden and waiting for the junta's approval; the
-- junta approves (published) or dismisses it (kept hidden, so the next import
-- does not bring it back). The outages written by the junta have no source.

ALTER TABLE `outages`
  -- Where it came from: NULL (written by the junta) or 'eredes'.
  ADD COLUMN `source` varchar(20) DEFAULT NULL AFTER `notes`,
  -- Same outage in the source: hash of its start and end.
  ADD COLUMN `source_key` char(64) DEFAULT NULL AFTER `source`,
  -- Imported only: 'pending', 'approved' or 'dismissed' (EredesImport::REVIEWS).
  ADD COLUMN `review` varchar(20) DEFAULT NULL AFTER `source_key`,
  -- Last import that still listed it.
  ADD COLUMN `source_seen_at` datetime DEFAULT NULL AFTER `review`,
  ADD UNIQUE KEY `outages_tenant_id_source_source_key` (`tenant_id`, `source`, `source_key`);
