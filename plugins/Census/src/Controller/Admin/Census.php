<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Census\Controller\Admin;

use App\Controller\Admin\App;
use Census\Form\Census\Main as CensusForm;
use Census\Model\Table\CensusFigures;
use Nata\ORM\TableRegistry;

/**
 * The numbers of the censuses in the management (/gestao/censos): one form
 * with the numbers of each census, copied from the tables of INE. A number
 * may be written with spaces or dots between the thousands; the parts of the
 * population (by sex, by age) must add up to it.
 */
class Census extends App {

/**
 * The form; saved, it shows the page again.
 *
 * @return \Nata\Http\Response|null
 */
    public function index() {
        $this->_title('Censos');
        $table = TableRegistry::get('Census.CensusFigures');
        $data = [];
        foreach ($table->figures() as $year => $values) {
            foreach ($values as $indicator => $value) {
                $data[CensusForm::fieldName($year, $indicator)] = (string)$value;
            }
        }
        $form = $this->Form->get('Census.Census/Main', ['data' => $data]);
        $this->set(['flash' => $this->_takeFlash(), 'census_years' => CensusFigures::YEARS, 'census_indicators' => CensusFigures::INDICATORS]);
        if (!$form->isValid()) {
            return null;
        }
        $sent = (array)$form->data();
        $figures = [];
        $valid = true;
        foreach (CensusFigures::YEARS as $year) {
            foreach (array_keys(CensusFigures::INDICATORS) as $indicator) {
                $field = CensusForm::fieldName($year, $indicator);
                $text = preg_replace('/[\s.\x{00A0}\x{202F}]+/u', '', (string)($sent[$field] ?? ''));
                if ($text === '') {
                    $figures[$year][$indicator] = null;
                } elseif (!preg_match('/^\d{1,9}$/', $text)) {
                    $form->fieldError($field, 'Escreva só o número, sem casas decimais: 1 234.');
                    $valid = false;
                } else {
                    $figures[$year][$indicator] = (int)$text;
                }
            }
            $valid = $this->_checkParts($form, $year, $figures[$year]) && $valid;
        }
        if (!$valid) {
            return null;
        }
        $table->replaceFigures($figures);
        $this->_putFlash('Números guardados.');

        return $this->_redirectTo('/gestao/censos');
    }

/**
 * Whether the parts of the population of a year (by sex, by age) add up to
 * it, when they are all written.
 *
 * @param \Nata\Form\Form $form Form.
 * @param int $year Year.
 * @param array<string, int|null> $values Indicator => value.
 * @return bool
 */
    private function _checkParts($form, int $year, array $values): bool {
        $valid = true;
        $population = $values['population'] ?? null;
        foreach (CensusFigures::PARTS as $parts) {
            $numbers = array_map(fn (string $indicator) => $values[$indicator] ?? null, $parts);
            if ($population === null || in_array(null, $numbers, true) || array_sum($numbers) === $population) {
                continue;
            }
            $form->fieldError(CensusForm::fieldName($year, $parts[0]), sprintf('Estes números somam %s e a população residente é %s: confirme-os.', self::_number(array_sum($numbers)), self::_number($population)));
            $valid = false;
        }

        return $valid;
    }

/**
 * A number as written in Portugal (1 234).
 *
 * @param int $number Number.
 * @return string
 */
    private static function _number(int $number): string {
        return number_format($number, 0, ',', ' ');
    }

}
