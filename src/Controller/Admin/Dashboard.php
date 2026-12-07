<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin;

use App\Core\Admin\Attention;
use App\Core\Auth\Roles;
use App\Core\Calendar\BusinessDays;
use App\Core\Inbox\Inbox as InboxService;
use App\Core\Inbox\InboxTypes;
use App\Core\Inbox\Model\Table\InboxItems;
use DateTimeImmutable;
use DateTimeZone;
use Nata\Core\Configure;

/**
 * Home page of the management area (/gestao).
 */
class Dashboard extends App {

/**
 * Most requests listed under "Precisa da sua atenção" (the late ones and those
 * due today or tomorrow, by deadline).
 *
 * @var int
 */
    public const DUE_LIMIT = 3;

/**
 * Home page of the management area: the greeting, the shortcuts of the
 * modules, what needs attention (the open requests that are late or due by
 * tomorrow, then the entries of the modules, Attention) and the figures of the
 * last 7 days of the inbox.
 *
 * @return void
 */
    public function index(): void {
        $user = $this->_requireManagement();
        $this->_title('Gestão');

        $now = new DateTimeImmutable('now', new DateTimeZone((string)(Configure::read('Config.displayTimezone') ?: 'Europe/Lisbon')));
        $hour = (int)$now->format('G');
        $words = preg_split('/\s+/u', trim((string)$user->name), -1, PREG_SPLIT_NO_EMPTY) ?: [''];

        $inbox = null;
        if (InboxTypes::enabled() !== []) {
            $inbox = $this->_inbox((int)$user->id);
        }

        $this->set([
            'roles' => Roles::labels(Roles::forUser((int)$user->id)),
            'greeting' => ($hour >= 5 && $hour < 13 ? 'Bom dia' : ($hour >= 13 && $hour < 20 ? 'Boa tarde' : 'Boa noite')) . ', ' . $words[0],
            'today' => $now,
            'shortcuts' => self::shortcuts(),
            'inbox' => $inbox,
            'attention' => Attention::forCurrentTenant(),
        ]);
    }

/**
 * The inbox on the home page: the open requests the user may see, the late
 * ones and those due by tomorrow (at most DUE_LIMIT, by deadline), and the
 * figures of the last 7 days.
 *
 * @param int $userId User.
 * @return array{open: int, due: array<int, \Nata\ORM\Entity>, due_count: int, received: int, closed: int}
 */
    private function _inbox(int $userId): array {
        $tomorrow = (new DateTimeImmutable(BusinessDays::today()))->modify('+1 day')->format('Y-m-d');
        $weekAgo = gmdate('Y-m-d H:i:s', time() - 7 * 86400);

        $dueQuery = fn () => InboxService::visibleTo($userId)
            ->andWhere(['InboxItems.status IN' => InboxItems::OPEN, 'InboxItems.due_on IS NOT' => null, 'InboxItems.due_on <=' => $tomorrow]);

        return [
            'open' => InboxService::visibleTo($userId)->andWhere(['InboxItems.status IN' => InboxItems::OPEN])->count(),
            'due_count' => $dueQuery()->count(),
            'due' => $dueQuery()->order(['InboxItems.due_on' => 'ASC', 'InboxItems.created' => 'ASC'])->limit(self::DUE_LIMIT)->toArray(),
            'received' => InboxService::visibleTo($userId)->andWhere(['InboxItems.created >=' => $weekAgo])->count(),
            'closed' => InboxService::visibleTo($userId)->andWhere(['InboxItems.status IN' => InboxItems::CLOSED, 'InboxItems.closed_at >=' => $weekAgo])->count(),
        ];
    }

}
