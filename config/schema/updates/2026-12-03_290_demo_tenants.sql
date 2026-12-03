-- Demonstration freguesias (e.g. the fictional Vale Exemplo at a public demo
-- address): a band on every page saying it is a demonstration, out of the
-- search engines (noindex and robots.txt), emails only to the management
-- accounts, and `seed --replace` may wipe and recreate its content. It is an
-- option of any freguesia, never code for one in particular.

ALTER TABLE `tenants`
  ADD COLUMN `demo` tinyint(1) NOT NULL DEFAULT 0 AFTER `active`;
