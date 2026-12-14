-- «Claro» (light) becomes the style of a freguesia that has not chosen one.
-- The freguesias that already exist keep the style they have.
ALTER TABLE `tenants` MODIFY `site_theme` varchar(20) NOT NULL DEFAULT 'light';
