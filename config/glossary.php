<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

/**
 * Portuguese institutional and legal terms kept in Portuguese in the code
 * (see GLOSSARY.md), as [singular => plural], in the form used in code: lower
 * case, without accents, words joined by "_".
 *
 * config/inflections.php teaches these forms to Nata's Inflector and
 * tests/TestCase/GlossaryInflectorTest.php checks them against the Inflector and
 * the ORM, and checks that GLOSSARY.md lists exactly these terms. A new
 * Portuguese term in code needs an entry here and in GLOSSARY.md.
 *
 * A term with no plural of its own (a field of competences, not something that
 * is counted) has the plural equal to the singular.
 *
 * @return array<string, string>
 */

return [
    'freguesia' => 'freguesias',
    'junta' => 'juntas',
    'assembleia' => 'assembleias',
    'executivo' => 'executivos',
    'orgao' => 'orgaos',
    'fregues' => 'fregueses',
    'atestado' => 'atestados',
    'edital' => 'editais',
    'concelho' => 'concelhos',
    'distrito' => 'distritos',
    'acao_social' => 'acao_social',
];
