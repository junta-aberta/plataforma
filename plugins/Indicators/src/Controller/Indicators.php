<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Indicators\Controller;

use App\Controller\App;
use App\Core\Inbox\InboxStatistics;
use App\Core\Indicators\PublicIndicators;
use DateTimeImmutable;
use DateTimeZone;
use Nata\Core\Configure;

/**
 * Public indicators (/indicadores): how the junta answers the requests that
 * reach it (received, resolved, the average time to the first answer and to
 * the end, within the deadline, by type), from the inbox, and the tables of
 * the modules (the issues by category). Only counts and averages, never who
 * asked or what. By default the last 12 months; ?ano=AAAA, a year with
 * requests.
 */
class Indicators extends App {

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
 * The page.
 *
 * @return void
 */
    public function index(): void {
        $timezone = new DateTimeZone((string)(Configure::read('Config.displayTimezone') ?: 'Europe/Lisbon'));
        $years = InboxStatistics::years();
        $year = (int)$this->request->query('ano');
        if (in_array($year, $years, true)) {
            $from = new DateTimeImmutable(sprintf('%04d-01-01 00:00:00', $year), $timezone);
            $to = $from->modify('+1 year');
            $periodLabel = sprintf('Em %d', $year);
        } else {
            $year = null;
            $to = (new DateTimeImmutable('tomorrow', $timezone));
            $from = $to->modify('-12 months');
            $periodLabel = 'Nos últimos 12 meses';
        }
        $summary = InboxStatistics::summary($from, $to);

        $this->_title('Indicadores');
        $this->set([
            'description' => 'Quantos pedidos chegaram à junta, quantos foram resolvidos e quanto tempo demorou a resposta.',
            'years' => array_reverse($years),
            'year' => $year,
            'period_label' => $periodLabel,
            'summary' => $summary,
            'answer_time' => self::days($summary['averageDaysToAnswer']),
            'close_time' => self::days($summary['averageDaysToClose']),
            'on_time_percent' => $summary['withDeadline'] > 0 ? (int)round(100 * $summary['onTime'] / $summary['withDeadline']) : null,
            'type_close_times' => array_map(fn (array $row): ?string => self::days($row['averageDaysToClose']), $summary['types']),
            'tables' => PublicIndicators::forPeriod($from, $to),
        ]);
    }

/**
 * An average number of days, as people read it: "menos de 1 dia",
 * "1 dia", "3,5 dias" (null: no value).
 *
 * @param float|null $days Days.
 * @return string|null
 */
    public static function days(?float $days): ?string {
        if ($days === null) {
            return null;
        }
        if ($days < 1) {
            return 'menos de 1 dia';
        }
        $number = rtrim(rtrim(number_format($days, 1, ',', ' '), '0'), ',');

        return $number === '1' ? '1 dia' : $number . ' dias';
    }

}
