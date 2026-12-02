-- Requests domain: messages of the public contact form (questions,
-- suggestions, complaints). Like the issues, a message reaches the junta only
-- after the sender confirms the email; the same link follows the answer.

CREATE TABLE `contact_requests` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  -- Number shown to people (pedido n.º 12), per tenant.
  `number` int unsigned NOT NULL,
  -- question, suggestion, complaint (Requests.types).
  `type` varchar(20) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(254) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  -- unconfirmed, open, answered, closed.
  `status` varchar(20) NOT NULL DEFAULT 'unconfirmed',
  -- SHA-256 of the follow-up link's token (the token is only in the email).
  `token_hash` char(64) NOT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `answered_at` datetime DEFAULT NULL,
  `response` text DEFAULT NULL,
  `internal_notes` text DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contact_requests_tenant_id_id` (`tenant_id`, `id`),
  UNIQUE KEY `contact_requests_tenant_id_number` (`tenant_id`, `number`),
  UNIQUE KEY `contact_requests_tenant_id_token_hash` (`tenant_id`, `token_hash`),
  KEY `contact_requests_tenant_id_status_created` (`tenant_id`, `status`, `created`),
  CONSTRAINT `contact_requests_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
