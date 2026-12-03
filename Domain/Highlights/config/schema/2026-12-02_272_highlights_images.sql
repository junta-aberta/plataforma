-- Highlights: the image becomes optional (without one, the layout adapts), with
-- the same data as the images of the news (description or decorative, point of
-- interest, size for the widths served); an optional label ("Obras", "Festas");
-- and "destacar em grande" (at most one per tenant, shown large at the top;
-- with its photo only when the photo is big enough,
-- App\Core\Files\ResponsiveImages::isLargeEnough()). The images sent before
-- have no description: the management shows them as "descrição em falta"
-- (never marked as decorative without a person deciding it).

ALTER TABLE `highlights`
  MODIFY COLUMN `image_path` varchar(255) DEFAULT NULL,
  ADD COLUMN `label` varchar(60) DEFAULT NULL AFTER `title`,
  ADD COLUMN `featured` tinyint(1) NOT NULL DEFAULT 0 AFTER `published`,
  ADD COLUMN `image_alt` varchar(255) DEFAULT NULL AFTER `image_path`,
  ADD COLUMN `image_decorative` tinyint(1) NOT NULL DEFAULT 0 AFTER `image_alt`,
  ADD COLUMN `image_focus_x` tinyint unsigned NOT NULL DEFAULT 50 AFTER `image_decorative`,
  ADD COLUMN `image_focus_y` tinyint unsigned NOT NULL DEFAULT 50 AFTER `image_focus_x`,
  ADD COLUMN `image_width` smallint unsigned DEFAULT NULL AFTER `image_focus_y`,
  ADD COLUMN `image_height` smallint unsigned DEFAULT NULL AFTER `image_width`;
