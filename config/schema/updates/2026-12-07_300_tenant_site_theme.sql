-- Style of the public site (App\Core\Theme\SiteThemes: classic, photo, colour,
-- sober), chosen by the junta admin in /gestao/freguesia, and the cover photo
-- of the freguesia (used by the styles that show it), with the same data as the
-- images of the news (description or decorative, point of interest, size for
-- the widths served). A style changes only the header, the menu and the top of
-- the home page: every module looks the same in every style.

ALTER TABLE `tenants`
  ADD COLUMN `site_theme` varchar(20) NOT NULL DEFAULT 'classic' AFTER `secondary_color`,
  ADD COLUMN `cover_path` varchar(255) DEFAULT NULL AFTER `site_theme`,
  ADD COLUMN `cover_alt` varchar(255) DEFAULT NULL AFTER `cover_path`,
  ADD COLUMN `cover_decorative` tinyint(1) NOT NULL DEFAULT 0 AFTER `cover_alt`,
  ADD COLUMN `cover_focus_x` tinyint unsigned NOT NULL DEFAULT 50 AFTER `cover_decorative`,
  ADD COLUMN `cover_focus_y` tinyint unsigned NOT NULL DEFAULT 50 AFTER `cover_focus_x`,
  ADD COLUMN `cover_width` smallint unsigned DEFAULT NULL AFTER `cover_focus_y`,
  ADD COLUMN `cover_height` smallint unsigned DEFAULT NULL AFTER `cover_width`;
