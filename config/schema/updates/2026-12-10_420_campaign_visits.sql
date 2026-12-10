-- Visits that came from a campaign (a flyer's QR code, a link in an email):
-- a page of a freguesia asked with ?utm_source=<source> (App\Core\Campaigns).
-- Only the source and the time (UTC): no IP, browser or anything else about
-- the visitor. Shown in the platform administration (/campanhas). Kept when a
-- demonstration is reset (DemoReset::KEPT_TABLES).

CREATE TABLE `campaign_visits` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `source` varchar(40) NOT NULL,
  `visited_at` datetime NOT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `campaign_visits_tenant_id_id` (`tenant_id`, `id`),
  KEY `campaign_visits_tenant_id_source` (`tenant_id`, `source`, `visited_at`),
  CONSTRAINT `campaign_visits_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
