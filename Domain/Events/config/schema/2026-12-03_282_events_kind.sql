-- Kind of an entry of the agenda: an event (a fair, a concert, a session of
-- the assembleia) or a service of the junta with a date (the collection of
-- bulky waste, a vaccination of animals). The kind is shown in "Próximos dias
-- na freguesia" and in the agenda (Events.kinds).

ALTER TABLE `events`
  ADD COLUMN `kind` varchar(10) NOT NULL DEFAULT 'event' AFTER `title`;
