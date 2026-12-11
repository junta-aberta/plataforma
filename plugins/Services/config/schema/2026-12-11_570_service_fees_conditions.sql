-- The fees of a service by category and its exemptions, configured by the
-- junta (e.g. the licence of dogs: the values approved by the assembleia de
-- freguesia), and the questions of the online form that apply to only one
-- case (shown when an earlier question has a given answer).

ALTER TABLE `services`
  -- One category per line, "Categoria; valor" (the value in euros, "5,00";
  -- empty while the junta has not set it). The question of type
  -- fee_category offers these categories.
  ADD COLUMN `fee_table` text DEFAULT NULL AFTER `fee`,
  -- One exemption per line. The question of type exemption offers them.
  ADD COLUMN `exemptions` text DEFAULT NULL AFTER `fee_table`;

ALTER TABLE `service_fields`
  -- The question is asked only when the question `condition_key` of the
  -- same service has the answer `condition_value`.
  ADD COLUMN `condition_key` varchar(40) DEFAULT NULL AFTER `required`,
  ADD COLUMN `condition_value` varchar(150) DEFAULT NULL AFTER `condition_key`;
