-- The freguesia's Facebook page, connected by its junta admin
-- (/gestao/facebook, App\Core\Social\FacebookPage) so that the site can post
-- on it (a news item published with «Publicar também no Facebook»). One page
-- per tenant. access_token: the page's token (it does not expire while the
-- person who connected it keeps access to the page), encrypted with
-- Secrets::encrypt(). invalid_at: when Facebook refused the token (the junta
-- admin is told to connect the page again).

CREATE TABLE `facebook_pages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `page_id` varchar(40) NOT NULL,
  `page_name` varchar(255) NOT NULL,
  `access_token` text NOT NULL,
  `connected_by` int unsigned DEFAULT NULL,
  `invalid_at` datetime DEFAULT NULL,
  `last_error` varchar(500) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `facebook_pages_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `facebook_pages_tenant_id` (`tenant_id`),
  CONSTRAINT `facebook_pages_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
