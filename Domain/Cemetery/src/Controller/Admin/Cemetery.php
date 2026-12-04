<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Cemetery\Controller\Admin;

use App\Controller\Admin\App;
use App\Core\Calendar\BusinessDays;
use DateTimeImmutable;
use DateTimeZone;
use Domain\Cemetery\Model\Table\CemeteryPlots;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

/**
 * Cemetery: the overview of the management area (/gestao/cemiterio). The
 * plots by status, the temporary concessions ending soon (the junta warns the
 * holder and decides on renewal or exhumation) and the list of plots,
 * filtered by cemetery, status and location.
 */
class Cemetery extends App {

/**
 * The overview.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Cemitério');
        $cemeteries = TableRegistry::get('Cemetery.Cemeteries')->names();
        $plots = TableRegistry::get('Cemetery.CemeteryPlots');

        $cemeteryFilter = (int)$this->request->query('cemiterio');
        $cemeteryFilter = isset($cemeteries[$cemeteryFilter]) ? $cemeteryFilter : 0;
        $statusFilter = (string)$this->request->query('estado');
        $statusFilter = isset(CemeteryPlots::STATUSES[$statusFilter]) ? $statusFilter : '';
        $location = trim(mb_substr((string)$this->request->query('local'), 0, 60));

        $query = $plots->find()->order(['CemeteryPlots.cemetery_id' => 'ASC', 'CemeteryPlots.section' => 'ASC', 'CemeteryPlots.number' => 'ASC']);
        if ($cemeteryFilter > 0) {
            $query->andWhere(['CemeteryPlots.cemetery_id' => $cemeteryFilter]);
        }
        if ($statusFilter !== '') {
            $query->andWhere(['CemeteryPlots.status' => $statusFilter]);
        }
        if ($location !== '') {
            $pattern = '%' . addcslashes($location, '%_\\') . '%';
            $query->andWhere(['OR' => [['CemeteryPlots.section LIKE' => $pattern], ['CemeteryPlots.number LIKE' => $pattern]]]);
        }
        $this->paginate = ['limit' => 25, 'maxLimit' => 25, 'whitelist' => ['page']];
        $rows = $this->paginate($query)->toArray();
        $pagination = $this->_pagination('CemeteryPlots');
        $pagination['query'] = http_build_query(array_filter([
            'cemiterio' => $cemeteryFilter ?: null,
            'estado' => $statusFilter,
            'local' => $location,
        ]));

        $today = BusinessDays::today();
        $until = (new DateTimeImmutable($today, new DateTimeZone('UTC')))->modify(sprintf('+%d days', (int)Configure::read('Cemetery.endingNoticeDays')))->format('Y-m-d');
        $ending = TableRegistry::get('Cemetery.CemeteryConcessions')->find('ending', ['from' => $today, 'until' => $until])->toArray();
        $endingPlots = [];
        $plotIds = array_values(array_unique(array_map(fn ($concession) => (int)$concession->plot_id, $ending)));
        if ($plotIds !== []) {
            foreach ($plots->find()->where(['CemeteryPlots.id IN' => $plotIds])->toArray() as $plot) {
                $endingPlots[(int)$plot->id] = $plot;
            }
        }

        $this->set([
            'cemeteries' => $cemeteries,
            'counts' => $plots->countByStatus($cemeteryFilter ?: null),
            'statuses' => CemeteryPlots::STATUSES,
            'rows' => $rows,
            'pagination' => $pagination,
            'cemetery_filter' => $cemeteryFilter,
            'status_filter' => $statusFilter,
            'location' => $location,
            'ending' => $ending,
            'ending_plots' => $endingPlots,
            'ending_days' => (int)Configure::read('Cemetery.endingNoticeDays'),
            'flash' => $this->_takeFlash(),
        ]);
    }

}
