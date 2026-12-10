-- Files as in the author's other projects (marcarte): each row says in which
-- store the bytes are (`store`: 'public' or 'private', the stores of
-- Files.stores: the local disk by default, or an object storage) and under
-- which key (`path`), with the original name, the sha256 of the bytes, the
-- size of an image, free metadata and the record the file belongs to
-- (`attached_to_*`: model, association and id), whether it is the featured
-- one of that record (`featured`: the cover of a content), its order
-- (`position`) and its description (`description`, the text alternative of
-- a photo), as the NataPHP upload field posts them, and who sent it
-- (`owner_*`).
-- The paths do not change: the public store's key is still relative to
-- public/, the private store's to storage/tenants/.

ALTER TABLE `files`
  ADD COLUMN `store` varchar(40) NOT NULL DEFAULT 'private' AFTER `uuid`,
  MODIFY COLUMN `path` varchar(255) NOT NULL AFTER `store`,
  CHANGE COLUMN `original_name` `name` varchar(255) NOT NULL,
  ADD COLUMN `hash` char(64) CHARACTER SET ascii DEFAULT NULL AFTER `path`,
  ADD COLUMN `width` int unsigned DEFAULT NULL AFTER `size`,
  ADD COLUMN `height` int unsigned DEFAULT NULL AFTER `width`,
  ADD COLUMN `metadata` json DEFAULT NULL AFTER `hash`,
  ADD COLUMN `owner_model` varchar(100) DEFAULT NULL AFTER `metadata`,
  ADD COLUMN `owner_id` int unsigned DEFAULT NULL AFTER `owner_model`,
  ADD COLUMN `attached_to_model` varchar(100) DEFAULT NULL AFTER `owner_id`,
  ADD COLUMN `attached_to_association` varchar(100) DEFAULT NULL AFTER `attached_to_model`,
  ADD COLUMN `attached_to_id` int unsigned DEFAULT NULL AFTER `attached_to_association`,
  ADD COLUMN `featured` tinyint(1) NOT NULL DEFAULT 0 AFTER `attached_to_id`,
  ADD COLUMN `position` int unsigned NOT NULL DEFAULT 0 AFTER `featured`,
  ADD COLUMN `description` varchar(255) DEFAULT NULL AFTER `position`,
  ADD KEY `files_tenant_id_attached_to` (`tenant_id`, `attached_to_model`, `attached_to_id`),
  ADD KEY `files_tenant_id_store_path` (`tenant_id`, `store`, `path`);

UPDATE `files` SET `store` = IF(`is_public` = 1, 'public', 'private');

ALTER TABLE `files` DROP COLUMN `is_public`;
