<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Notices\Controller;

use App\Controller\App;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Notices: public pages.
 */
class Notices extends App {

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
 * Notices in force, urgent first, 10 per page.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Avisos');
        $this->set('notices', $this->_paginatePublic(TableRegistry::get('Notices.Notices')->find('current')));
    }

/**
 * A notice in force.
 *
 * @param string|null $id Id.
 * @return void
 * @throws \NotFoundException Unknown, not yet started or already ended.
 */
    public function view($id = null): void {
        $notice = TableRegistry::get('Notices.Notices')->find('current')
            ->andWhere(['Notices.id' => (int)$id])
            ->first();
        if ($notice === null) {
            throw new NotFoundException('Aviso não encontrado.');
        }

        $this->_title((string)$notice->title);
        $this->set('notice', $notice);
    }

}
