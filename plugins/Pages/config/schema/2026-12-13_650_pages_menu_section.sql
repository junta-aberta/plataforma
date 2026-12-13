-- A page may be the page of a section of the main menu («Sobre a freguesia»,
-- «Sobre a junta»): the first entry of that submenu, where the top entry links
-- without JavaScript, listing the whole section. One per section and tenant.
ALTER TABLE `pages`
  ADD COLUMN `menu_section` varchar(20) DEFAULT NULL AFTER `published`,
  ADD UNIQUE KEY `pages_tenant_id_menu_section` (`tenant_id`, `menu_section`);
