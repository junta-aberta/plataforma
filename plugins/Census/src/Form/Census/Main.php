<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Census\Form\Census;

use App\Form\App;
use Census\Model\Table\CensusFigures;

/**
 * The numbers of the censuses (management area): a field for each year and
 * indicator (y<year>_<indicator>), all optional.
 */
class Main extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();
        $elements = [];
        foreach (CensusFigures::YEARS as $year) {
            foreach (CensusFigures::INDICATORS as $indicator => $label) {
                $elements[] = [
                    'type' => 'text',
                    'name' => self::fieldName($year, $indicator),
                    'label' => $label,
                    'attrs' => ['inputmode' => 'numeric', 'autocomplete' => 'off'],
                ];
            }
        }
        $this->elements()->loadAll($elements);
    }

/**
 * Name of the field of a year and indicator.
 *
 * @param int $year Year.
 * @param string $indicator Indicator.
 * @return string
 */
    public static function fieldName(int $year, string $indicator): string {
        return 'y' . $year . '_' . $indicator;
    }

}
