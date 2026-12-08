-- The forms say "(opcional)" beside the label of every question that is not
-- required (the theme's optionalCue): the "Opcional." that began the
-- description of such a question would repeat it.

UPDATE `service_fields`
  SET `description` = NULLIF(TRIM(SUBSTRING(`description`, 10)), '')
  WHERE `required` = 0 AND `description` LIKE 'Opcional.%';
