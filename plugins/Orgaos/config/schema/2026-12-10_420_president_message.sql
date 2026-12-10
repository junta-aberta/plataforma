-- The president's message of a term (plain text, paragraphs separated by a
-- blank line), shown in full on /orgaos and, when chosen, as a short excerpt
-- on the home page, signed by the president of the executivo.

ALTER TABLE `office_terms`
  ADD COLUMN `president_message` text DEFAULT NULL AFTER `ends_on`,
  ADD COLUMN `president_message_on_home` tinyint(1) NOT NULL DEFAULT 0 AFTER `president_message`;
