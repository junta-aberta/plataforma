-- Accessibility statement in the machine-readable model of AMA's generator
-- (classes mr-*, read by the Observatório Português da Acessibilidade Web):
-- the evaluations become structured (automatic, manual, tests with users: date,
-- report, sample, results), the usability and accessibility seal is recorded,
-- and the free text of the method becomes "Outras evidências".

ALTER TABLE `tenants`
  CHANGE COLUMN `accessibility_method` `accessibility_evidence` text DEFAULT NULL,
  -- {"automatic": {...}, "manual": {...}, "users": {...}}, each with date
  -- (Y-m-d), report_url, report_title, and the fields of its kind
  -- (App\Core\Tenancy\LegalInformation::EVALUATIONS).
  ADD COLUMN `accessibility_evaluations` json DEFAULT NULL AFTER `accessibility_evaluated_on`,
  -- bronze, prata, ouro (selo de usabilidade e acessibilidade), or none.
  ADD COLUMN `accessibility_seal` varchar(10) DEFAULT NULL AFTER `accessibility_evaluations`;
