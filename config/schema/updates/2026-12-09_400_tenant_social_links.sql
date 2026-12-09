-- The pages of the freguesia on social networks (App\Core\Tenancy\SocialLinks):
-- JSON {"facebook": "https://www.facebook.com/…", "instagram": "…"}, only the
-- networks of SocialLinks::NETWORKS, each address checked against the
-- network's domain. Set by the junta admin in /gestao/freguesia; shown in the
-- footer and on the contact page, and as sameAs in the junta's JSON-LD.

ALTER TABLE `tenants`
  ADD COLUMN `social_links` json DEFAULT NULL AFTER `address`;
