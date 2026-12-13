-- Census domain: the numbers of the freguesia in the censuses of Statistics
-- Portugal (INE, CC BY 4.0), written by the junta from the INE tables: one
-- row for each census year and indicator (Census\Model\Table\CensusFigures::
-- INDICATORS), shown on /censos as tables with bars.

CREATE TABLE `census_figures` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- Year of the census (CensusFigures::YEARS).
  `year` smallint unsigned NOT NULL,
  -- population, men, women, age_0_14, age_15_24, age_25_64, age_65,
  -- households, dwellings (CensusFigures::INDICATORS).
  `indicator` varchar(30) NOT NULL,
  `value` int unsigned NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `census_figures_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `census_figures_tenant_id_year_indicator` (`tenant_id`, `year`, `indicator`),
  CONSTRAINT `census_figures_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
