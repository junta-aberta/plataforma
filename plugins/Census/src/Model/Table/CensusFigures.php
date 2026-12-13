<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Census\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Numbers of the censuses of the freguesia: table census_figures (domain
 * table, scoped by tenant), one row for each year and indicator.
 */
class CensusFigures extends TenantScopedTable {

/**
 * Census years, the most recent first.
 *
 * @var array<int, int>
 */
    public const YEARS = [2021, 2011];

/**
 * Indicators: key => label (pt-PT), in the order of the form.
 *
 * @var array<string, string>
 */
    public const INDICATORS = [
        'population' => 'População residente',
        'men' => 'Homens',
        'women' => 'Mulheres',
        'age_0_14' => '0 a 14 anos',
        'age_15_24' => '15 a 24 anos',
        'age_25_64' => '25 a 64 anos',
        'age_65' => '65 ou mais anos',
        'households' => 'Famílias',
        'dwellings' => 'Alojamentos familiares',
    ];

/**
 * Parts of the population whose sum is the population.
 *
 * @var array<string, array<int, string>>
 */
    public const PARTS = [
        'sex' => ['men', 'women'],
        'age' => ['age_0_14', 'age_15_24', 'age_25_64', 'age_65'],
    ];

/**
 * The numbers of the freguesia: year => indicator => value.
 *
 * @return array<int, array<string, int>>
 */
    public function figures(): array {
        $figures = [];
        foreach ($this->find()->order(['CensusFigures.year' => 'DESC'])->toArray() as $row) {
            $figures[(int)$row->year][(string)$row->indicator] = (int)$row->value;
        }

        return $figures;
    }

/**
 * Replaces the numbers of the freguesia (an empty value removes the
 * number).
 *
 * @param array<int, array<string, int|null>> $figures Year => indicator => value.
 * @return void
 */
    public function replaceFigures(array $figures): void {
        foreach ($figures as $year => $values) {
            foreach ($values as $indicator => $value) {
                $this->deleteAll(['year' => (int)$year, 'indicator' => (string)$indicator]);
                if ($value !== null) {
                    $this->save(['year' => (int)$year, 'indicator' => (string)$indicator, 'value' => (int)$value]);
                }
            }
        }
    }

}
