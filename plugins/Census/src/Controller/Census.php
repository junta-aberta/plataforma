<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Census\Controller;

use App\Controller\App;
use Census\Model\Table\CensusFigures;
use Nata\ORM\TableRegistry;

/**
 * The freguesia in numbers (/censos): the resident population of the last
 * census and its change since the one before, by sex and by age, the
 * households and the dwellings. Each chart is a table (the numbers and the
 * shares are text; the bars only repeat them), with the source (INE,
 * CC BY 4.0).
 */
class Census extends App {

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index']);

        return $result;
    }

/**
 * The numbers of the censuses the junta has written.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Censos: a freguesia em números');
        $figures = array_filter(TableRegistry::get('Census.CensusFigures')->figures(), fn (array $values) => isset($values['population']) && $values['population'] > 0);
        $years = array_keys($figures);
        rsort($years);
        $this->set([
            'years' => $years,
            'headline' => $years === [] ? null : $this->_headline($figures, $years),
            'tables' => $years === [] ? [] : [
                'sex' => $this->_shares($figures, $years, CensusFigures::PARTS['sex']),
                'age' => $this->_shares($figures, $years, CensusFigures::PARTS['age']),
            ],
            'homes' => $years === [] ? [] : $this->_homes($figures, $years),
            'chart_json' => $years === [] ? null : json_encode($this->_chartData($figures, $years), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR),
            'census_script' => self::assetVersion('js/census.js'),
        ]);
    }

/**
 * The numbers for the charts drawn by `js/census.js` (the page works without
 * them: the tables say the same): each year with its numbers, and the labels.
 *
 * @param array<int, array<string, int>> $figures Year => indicator => value.
 * @param array<int, int> $years Years, the most recent first.
 * @return array<string, mixed>
 */
    private function _chartData(array $figures, array $years): array {
        $data = ['years' => [], 'labels' => CensusFigures::INDICATORS, 'parts' => CensusFigures::PARTS];
        foreach ($years as $year) {
            $data['years'][] = ['year' => $year, 'values' => $figures[$year]];
        }

        return $data;
    }

/**
 * The population of the last census and the change since the one before.
 *
 * @param array<int, array<string, int>> $figures Year => indicator => value.
 * @param array<int, int> $years Years, the most recent first.
 * @return array<string, mixed>
 */
    private function _headline(array $figures, array $years): array {
        $latest = $years[0];
        $population = $figures[$latest]['population'];
        $headline = ['year' => $latest, 'population' => self::number($population), 'change' => null];
        if (isset($years[1])) {
            $before = $figures[$years[1]]['population'];
            $difference = $population - $before;
            $percent = $before > 0 ? $difference / $before * 100 : 0.0;
            $headline['change'] = [
                'year' => $years[1],
                'direction' => $difference > 0 ? 'up' : ($difference < 0 ? 'down' : 'same'),
                'people' => self::number(abs($difference)),
                'percent' => self::decimal(abs($percent)),
            ];
        }

        return $headline;
    }

/**
 * Rows of a table of parts of the population: for each part and year, the
 * number, the share and the width of its bar (the whole population is the
 * whole width).
 *
 * @param array<int, array<string, int>> $figures Year => indicator => value.
 * @param array<int, int> $years Years.
 * @param array<int, string> $parts Indicators.
 * @return array<int, array<string, mixed>> Empty without the numbers.
 */
    private function _shares(array $figures, array $years, array $parts): array {
        $years = array_values(array_filter($years, fn (int $year) => array_diff($parts, array_keys($figures[$year])) === []));
        if ($years === []) {
            return [];
        }
        $rows = [];
        foreach ($parts as $part) {
            $cells = [];
            foreach ($years as $year) {
                $share = $figures[$year][$part] / $figures[$year]['population'];
                $cells[] = [
                    'year' => $year,
                    'number' => self::number($figures[$year][$part]),
                    'share' => self::decimal($share * 100),
                    'width' => round($share * 100, 1),
                ];
            }
            $rows[] = ['label' => CensusFigures::INDICATORS[$part], 'cells' => $cells];
        }

        return ['years' => $years, 'rows' => $rows];
    }

/**
 * Households, average size and dwellings of each year that has them.
 *
 * @param array<int, array<string, int>> $figures Year => indicator => value.
 * @param array<int, int> $years Years.
 * @return array<int, array<string, mixed>>
 */
    private function _homes(array $figures, array $years): array {
        $rows = [];
        foreach ($years as $year) {
            $households = $figures[$year]['households'] ?? null;
            $dwellings = $figures[$year]['dwellings'] ?? null;
            if ($households === null && $dwellings === null) {
                continue;
            }
            $rows[] = [
                'year' => $year,
                'households' => $households === null ? null : self::number($households),
                'size' => $households ? self::decimal($figures[$year]['population'] / $households) : null,
                'dwellings' => $dwellings === null ? null : self::number($dwellings),
            ];
        }

        return $rows;
    }

/**
 * A whole number as written in Portugal (1 234).
 *
 * @param int $number Number.
 * @return string
 */
    public static function number(int $number): string {
        return number_format($number, 0, ',', ' ');
    }

/**
 * A number with one decimal place, with a comma (12,5).
 *
 * @param float $number Number.
 * @return string
 */
    public static function decimal(float $number): string {
        return number_format($number, 1, ',', ' ');
    }

}
