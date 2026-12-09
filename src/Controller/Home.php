<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Home\HomeSections;
use App\Core\Home\HomeTasks;
use App\Core\Home\UpcomingDays;
use App\Core\Tenancy\TenantContext;

/**
 * Public home page of the tenant.
 */
class Home extends App {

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
 * What the resident comes to do: urgent notices first (the junta's special
 * days of the next week, then those of the modules), the main tasks of the
 * enabled modules (HomeTasks) with the search, the next days in the freguesia
 * (UpcomingDays: events, notices with a date), then the sections the modules
 * register (HomeSections), by region: highlights, news and documents in the
 * main column and the useful contacts at the side. The name, coat of arms,
 * opening hours and contacts are in the layout (header and footer), never
 * repeated here.
 *
 * @return void
 */
    public function index(): void {
        $this->set([
            'special_days' => TenantContext::current()->openingHours()->upcomingSpecialDays(7),
            'home_tasks' => HomeTasks::forCurrentTenant(),
            'upcoming_days' => UpcomingDays::forCurrentTenant(5),
            'home_regions' => HomeSections::byRegionForCurrentTenant(),
        ]);
    }

}
