-- The image of each asset becomes its first photo (App\Core\Files\Photos):
-- the row of the file in `files` (as the other public files) is attached to
-- the asset (association 'Photos'), featured (the cover), with the
-- description (none for a decorative image), the size and the point of
-- interest (metadata focus_x, focus_y). An image without a row (it should not
-- happen) gets one. Then the image columns go.
INSERT INTO `files` (`tenant_id`, `uuid`, `store`, `path`, `category`, `name`, `mime`, `size`, `created`, `updated`)
SELECT t.`tenant_id`, UUID(), 'public', t.`image_path`, 'inventory', SUBSTRING_INDEX(t.`image_path`, '/', -1),
  CASE LOWER(SUBSTRING_INDEX(t.`image_path`, '.', -1)) WHEN 'png' THEN 'image/png' WHEN 'webp' THEN 'image/webp' ELSE 'image/jpeg' END,
  0, NOW(), NOW()
FROM `inventory_items` t
WHERE t.`image_path` IS NOT NULL AND t.`image_path` <> ''
  AND NOT EXISTS (SELECT 1 FROM `files` f WHERE f.`tenant_id` = t.`tenant_id` AND f.`store` = 'public' AND f.`path` = t.`image_path`);

UPDATE `files` f
JOIN `inventory_items` t ON f.`tenant_id` = t.`tenant_id` AND f.`store` = 'public' AND f.`path` = t.`image_path`
SET f.`attached_to_model` = 'Inventory.InventoryItems',
  f.`attached_to_association` = 'Photos',
  f.`attached_to_id` = t.`id`,
  f.`featured` = 1,
  f.`position` = 0,
  f.`description` = IF(t.`image_decorative` = 1, NULL, NULLIF(TRIM(t.`image_alt`), '')),
  f.`width` = COALESCE(t.`image_width`, f.`width`),
  f.`height` = COALESCE(t.`image_height`, f.`height`),
  f.`metadata` = JSON_SET(COALESCE(f.`metadata`, JSON_OBJECT()), '$.focus_x', t.`image_focus_x`, '$.focus_y', t.`image_focus_y`);

ALTER TABLE `inventory_items`
  DROP COLUMN `image_path`,
  DROP COLUMN `image_alt`,
  DROP COLUMN `image_decorative`,
  DROP COLUMN `image_focus_x`,
  DROP COLUMN `image_focus_y`,
  DROP COLUMN `image_width`,
  DROP COLUMN `image_height`;
