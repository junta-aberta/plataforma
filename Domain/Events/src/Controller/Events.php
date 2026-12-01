<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Events\Controller;

use App\Controller\App;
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
 * Upcoming events, soonest first, 10 per page.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Agenda');
        $this->set('events', $this->_paginatePublic(TableRegistry::get('Events.Events')->find('upcoming')));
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
    }

}
