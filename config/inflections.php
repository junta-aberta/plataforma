<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

/**
 * Inflection rules for the Portuguese terms of the glossary (config/glossary.php).
 *
 * Nata's Inflector only knows English: without these rules "edital" would become
 * "editals", "editais" would become "editai", "fregueses" would become
 * "freguese", and the singular "junta" would be singularised to "juntum". Table
 * names, entity classes, foreign keys and association properties all go through
 * the Inflector, so every term is registered in three ways:
 *
 *  - irregular pairs (singular => plural, or uninflected when both are equal),
 *    for the term as a whole word;
 *  - suffix rules, so that compounds such as "junta_editais" or "JuntaEdital"
 *    (where the Inflector's irregular list does not apply, because it needs a
 *    word boundary before the term) are inflected the same way;
 *  - identity rules, so that singularising a singular ("junta") or pluralising
 *    a plural ("editais") leaves it unchanged.
 *
 * The suffix rules keep the case of the first letter of the term ("Edital" =>
 * "Editais"). Required from config/bootstrap.inc.php and checked by
 * tests/TestCase/GlossaryInflectorTest.php.
 */

use Nata\Utility\Inflector;

$glossaryTerms = require __DIR__ . DIRECTORY_SEPARATOR . 'glossary.php';

$irregularPlurals = [];
$uninflectedTerms = [];
$pluralRules = [];
$singularRules = [];
foreach ($glossaryTerms as $singularForm => $pluralForm) {
    if ($singularForm === $pluralForm) {
        $uninflectedTerms[] = $singularForm;
    } else {
        $irregularPlurals[$singularForm] = $pluralForm;
    }

    $singularPattern = '/(' . preg_quote($singularForm[0], '/') . ')' . preg_quote(substr($singularForm, 1), '/') . '$/i';
    $pluralPattern = '/(' . preg_quote($pluralForm[0], '/') . ')' . preg_quote(substr($pluralForm, 1), '/') . '$/i';

    $pluralRules[$singularPattern] = '\1' . substr($pluralForm, 1);
    $pluralRules[$pluralPattern] = '\1' . substr($pluralForm, 1);
    $singularRules[$pluralPattern] = '\1' . substr($singularForm, 1);
    $singularRules[$singularPattern] = '\1' . substr($singularForm, 1);
}

Inflector::rules('plural', [
    'rules' => $pluralRules,
    'irregular' => $irregularPlurals,
    'uninflected' => $uninflectedTerms,
]);
Inflector::rules('singular', [
    'rules' => $singularRules,
    'uninflected' => $uninflectedTerms,
]);

unset($glossaryTerms, $irregularPlurals, $uninflectedTerms, $pluralRules, $singularRules, $singularForm, $pluralForm, $singularPattern, $pluralPattern);
