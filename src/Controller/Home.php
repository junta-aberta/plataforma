<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Home\HomeSections;
use App\Core\Home\HomeTasks;
use App\Core\Home\NoticeStrip;
use App\Core\Home\UpcomingDays;

/**
 * Public home page of the tenant, and every notice of the next days.
 */
class Home extends App {

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index', 'notices']);

        return $result;
    }

/**
 * What the resident comes to do: the notices of the next days first
 * (NoticeStrip: urgent notices, outages, the junta's closures and other hours;
 * the nearest three), the main tasks of the enabled modules (HomeTasks) with
 * the search, the next days in the freguesia (UpcomingDays: events, notices
 * with a date), then the sections the modules register (HomeSections), by
 * region: highlights, news and documents in the main column and the useful
 * contacts at the side. The name, coat of arms, opening hours and contacts are
 * in the layout (header and footer), never repeated here.
 *
 * @return void
 */
    public function index(): void {
        $this->set([
            'notice_strip' => NoticeStrip::strip(),
            'home_tasks' => HomeTasks::forCurrentTenant(),
            'upcoming_days' => UpcomingDays::forCurrentTenant(5),
            'home_regions' => HomeSections::byRegionForCurrentTenant(),
        ]);
    }

/**
 * Every notice of the next days (/proximos-avisos), linked from the strip of
 * the home page («Todos os avisos»), in the same form.
 *
 * @return void
 */
    public function notices(): void {
        $this->_title('Avisos para os próximos dias');
        $this->set('notices', NoticeStrip::forCurrentTenant());
    }

}
