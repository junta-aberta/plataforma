-- Optional image of a news item, in the list, on the home page and on its page.
-- A public file of the tenant (path relative to public/, never SVG), served in
-- several widths (App\Core\Files\ResponsiveImages, from its width and height).
-- The text that describes it is required unless it is marked as decorative;
-- the point of interest (percent from the left and from the top) keeps what
-- matters in the crops.

ALTER TABLE `news_items`
  ADD COLUMN `image_path` varchar(255) DEFAULT NULL AFTER `body`,
  ADD COLUMN `image_alt` varchar(255) DEFAULT NULL AFTER `image_path`,
  ADD COLUMN `image_decorative` tinyint(1) NOT NULL DEFAULT 0 AFTER `image_alt`,
  ADD COLUMN `image_focus_x` tinyint unsigned NOT NULL DEFAULT 50 AFTER `image_decorative`,
  ADD COLUMN `image_focus_y` tinyint unsigned NOT NULL DEFAULT 50 AFTER `image_focus_x`,
  ADD COLUMN `image_width` smallint unsigned DEFAULT NULL AFTER `image_focus_y`,
  ADD COLUMN `image_height` smallint unsigned DEFAULT NULL AFTER `image_width`;
