-- The site styles follow the two versions of the Ágora header: «Claro» (light)
-- and «Escuro» (dark). «Sóbrio» (white header and menu) becomes «Claro»;
-- «Clássico» and «Cabeçalho na cor» become «Escuro».
UPDATE `tenants` SET `site_theme` = CASE WHEN `site_theme` = 'sober' THEN 'light' ELSE 'dark' END;
ALTER TABLE `tenants` MODIFY `site_theme` varchar(20) NOT NULL DEFAULT 'dark';
