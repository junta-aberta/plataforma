-- The style «Fotografia» is gone: the cover photo is now at the top of the
-- home page in every style, so its freguesias go back to the default style.
UPDATE `tenants` SET `site_theme` = 'classic' WHERE `site_theme` = 'photo';
