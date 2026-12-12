-- Acao social domain (management only, sensitive data): the processes of
-- the households the junta supports, the supports given (food, medicines,
-- school supplies, ...) and the record of the contacts (meetings, home
-- visits, referrals). Only the accounts with the permission acao_social/view
-- see them, acao_social/edit changes them; each opening is in the audit log.

CREATE TABLE `acao_social_households` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- Process n.º (Sequence), per tenant.
  `number` int unsigned NOT NULL,
  -- Who asked for support and represents the household.
  `holder_name` varchar(150) NOT NULL,
  `nif` varchar(9) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(254) DEFAULT NULL,
  -- The other members: [{name, relationship, birth_year}].
  `members` json DEFAULT NULL,
  -- The household's monthly income (euros), for the criteria of the supports.
  `monthly_income` decimal(10,2) DEFAULT NULL,
  -- The social situation: what was assessed and the plan.
  `situation` text DEFAULT NULL,
  -- Referred by (the school, the health centre, the social security...).
  `referred_by` varchar(150) DEFAULT NULL,
  -- open or closed.
  `status` varchar(8) NOT NULL DEFAULT 'open',
  `opened_on` date NOT NULL,
  `closed_on` date DEFAULT NULL,
  `closed_reason` varchar(255) DEFAULT NULL,
  -- When the situation is to be assessed again.
  `review_on` date DEFAULT NULL,
  -- The day the person was told how the data is used (privacy notice).
  `informed_on` date DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `acao_social_households_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `acao_social_households_tenant_id_number` (`tenant_id`, `number`),
  KEY `acao_social_households_tenant_id_status` (`tenant_id`, `status`, `review_on`),
  CONSTRAINT `acao_social_households_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `acao_social_supports` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `household_id` int unsigned NOT NULL,
  -- food, medicines, school, transport, housing, other (AcaoSocialSupports::KINDS).
  `kind` varchar(12) NOT NULL,
  `given_on` date NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  -- Value in euros, when it has one.
  `amount` decimal(10,2) DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `acao_social_supports_tenant_id_id` (`tenant_id`, `id`),
  KEY `acao_social_supports_tenant_id_household` (`tenant_id`, `household_id`, `given_on`),
  KEY `acao_social_supports_tenant_id_given_on` (`tenant_id`, `given_on`, `kind`),
  CONSTRAINT `acao_social_supports_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `acao_social_supports_household` FOREIGN KEY (`tenant_id`, `household_id`) REFERENCES `acao_social_households` (`tenant_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `acao_social_contacts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `household_id` int unsigned NOT NULL,
  -- meeting, home_visit, phone, referral (AcaoSocialContacts::KINDS).
  `kind` varchar(12) NOT NULL,
  `happened_on` date NOT NULL,
  `notes` text NOT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `acao_social_contacts_tenant_id_id` (`tenant_id`, `id`),
  KEY `acao_social_contacts_tenant_id_household` (`tenant_id`, `household_id`, `happened_on`),
  CONSTRAINT `acao_social_contacts_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `acao_social_contacts_household` FOREIGN KEY (`tenant_id`, `household_id`) REFERENCES `acao_social_households` (`tenant_id`, `id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
