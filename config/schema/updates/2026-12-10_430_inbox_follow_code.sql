-- Follow-up code of a request (código para acompanhar): random letters of
-- InboxItems::FOLLOW_CODE_ALPHABET, given to the person in the emails and on
-- the request's page; with the email of the request, it opens the public page
-- of its status (/consultar-pedido), also for requests without an account.
-- The requests that reached the junta before this column get one the first
-- time they need it (Inbox::followCode()).

ALTER TABLE `inbox_items`
  ADD COLUMN `follow_code` char(10) DEFAULT NULL AFTER `follow_path`,
  ADD UNIQUE KEY `inbox_items_tenant_id_follow_code` (`tenant_id`, `follow_code`);
