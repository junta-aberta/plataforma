<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Events\Controller;

use App\Controller\App;
use App\Core\Content\OpenGraph;
use DateTimeImmutable;
use DateTimeZone;
use Events\MonthCalendar;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Events (agenda): public pages.
 */
class Events extends App {

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index', 'view']);

        return $result;
    }

/**
 * The agenda: the upcoming events, soonest first, 10 per page, or, with
 * `?vista=mes`, a month as a calendar (`&mes=2026-12`, default this month).
 *
 * @return void
 * @throws \NotFoundException A month out of range.
 */
    public function index(): void {
        $this->_title('Agenda');
        if ((string)$this->request->query('vista') === 'mes') {
            $this->_month();

            return;
        }
        $this->set([
            'view_mode' => 'list',
            'current_month' => $this->_today()->format('Y-m'),
            'events' => $this->_paginatePublic(TableRegistry::get('Events.Events')->find('upcoming')),
        ]);
    }

/**
 * A month of the agenda as a calendar.
 *
 * @return void
 * @throws \NotFoundException A month out of range.
 */
    private function _month(): void {
        $today = $this->_today();
        $requested = (string)$this->request->query('mes');
        $month = $requested === '' ? $today->format('Y-m') : MonthCalendar::parse($requested, $today);
        if ($month === null) {
            throw new NotFoundException('Mês não encontrado.');
        }
        $calendar = new MonthCalendar($month, $today->getTimezone());
        [$from, $until] = $calendar->utcRange();
        $events = TableRegistry::get('Events.Events')->find('inPeriod', ['from' => $from, 'until' => $until])->toArray();
        $months = $calendar->months();
        $this->_title('Agenda de ' . $this->_monthName($months['first']));
        $this->set([
            'view_mode' => 'month',
            'current_month' => $today->format('Y-m'),
            'month' => $months,
            'month_name' => $this->_monthName($months['first']),
            'previous_name' => $this->_monthName($months['first']->modify('first day of previous month')),
            'next_name' => $this->_monthName($months['first']->modify('first day of next month')),
            'has_previous' => MonthCalendar::parse($months['previous'], $today) !== null,
            'has_next' => MonthCalendar::parse($months['next'], $today) !== null,
            'weeks' => $calendar->weeks($events, $today->format('Y-m-d')),
            'event_count' => count($events),
        ]);
    }

/**
 * Today, local.
 *
 * @return \DateTimeImmutable
 */
    private function _today(): DateTimeImmutable {
        return new DateTimeImmutable('now', new DateTimeZone((string)(Configure::read('Config.displayTimezone') ?: 'Europe/Lisbon')));
    }

/**
 * "dezembro de 2026".
 *
 * @param \DateTimeImmutable $first A day of the month.
 * @return string
 */
    private function _monthName(DateTimeImmutable $first): string {
        $names = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

        return $names[(int)$first->format('n') - 1] . ' de ' . $first->format('Y');
    }

/**
 * An event (also after it ended: links to it keep working).
 *
 * @param string|null $id Id.
 * @return void
 * @throws \NotFoundException Unknown.
 */
    public function view($id = null): void {
        $event = TableRegistry::get('Events.Events')->find()
            ->where(['Events.id' => (int)$id])
            ->first();
        if ($event === null) {
            throw new NotFoundException('Evento não encontrado.');
        }

        $this->_title((string)$event->title);
        $this->set('event', $event);
        // Shared on the social networks with its cover.
        $this->_openGraph(['image' => OpenGraph::photo($event->cover(), (string)$event->title)]);
    }

}
