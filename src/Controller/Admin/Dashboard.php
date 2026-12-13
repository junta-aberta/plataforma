<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin;

use App\Core\Admin\Attention;
use App\Core\Admin\DayAgenda;
use App\Core\Admin\SiteNow;
use App\Core\Auth\Roles;
use App\Core\Calendar\BusinessDays;
use App\Core\Hours\OpeningHours;
use App\Core\Inbox\Inbox as InboxService;
use App\Core\Inbox\InboxStatistics;
use App\Core\Inbox\InboxTypes;
use App\Core\Inbox\Model\Table\InboxItems;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Home page of the management area (/gestao).
 */
class Dashboard extends App {

/**
 * Most requests of the inbox in each group of "Precisa da sua atenção" (the
 * others: «e mais N», to the inbox).
 *
 * @var int
 */
    public const INBOX_LIMIT = 5;

/**
 * Home page of the management area: the greeting and a sentence with what
 * waits; "Precisa da sua atenção" (the open requests late or due by tomorrow,
 * then the rows of the modules, Attention, in groups); and on the side «Na
 * junta» (DayAgenda), «No site agora» (SiteNow) and «Esta semana» (the inbox
 * since Monday, compared with the same days of the week before).
 *
 * @return void
 */
    public function index(): void {
        $user = $this->_requireManagement();
        $this->_title('Gestão');
        $userId = (int)$user->id;

        $now = new DateTimeImmutable('now', OpeningHours::zone());
        $hour = (int)$now->format('G');
        $words = preg_split('/\s+/u', trim((string)$user->name), -1, PREG_SPLIT_NO_EMPTY) ?: [''];

        $hasInbox = InboxTypes::enabled() !== [];
        $inboxRows = [];
        $inbox = null;
        if ($hasInbox) {
            $inbox = $this->_inbox($userId);
            $inboxRows = $inbox['rows'];
        }
        $groups = Attention::groups($userId, $inboxRows);

        $this->set([
            'roles' => Roles::labels(Roles::forUser($userId)),
            'greeting' => ($hour >= 5 && $hour < 13 ? 'Bom dia' : ($hour >= 13 && $hour < 20 ? 'Boa tarde' : 'Boa noite')) . ', ' . $words[0],
            'today' => $now,
            'summary' => self::summary($groups),
            'groups' => $groups,
            'inbox' => $inbox,
            'days' => DayAgenda::days($now),
            'site_now' => SiteNow::lines(),
            'week' => $hasInbox ? self::week($userId, $now) : null,
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * The sentence under the greeting: «2 atrasados, 3 vencem até amanhã e 4
 * para aprovar ou rever.»; nothing late nor due: «Nada atrasado nem a
 * vencer.».
 *
 * @param array<int, array{key: string, count: int}> $groups Groups of Attention::groups().
 * @return string
 */
    public static function summary(array $groups): string {
        $counts = array_column($groups, 'count', 'key');
        $parts = [];
        if (($counts['late'] ?? 0) > 0) {
            $parts[] = $counts['late'] === 1 ? '1 atrasado' : $counts['late'] . ' atrasados';
        }
        if (($counts['due'] ?? 0) > 0) {
            $parts[] = $counts['due'] === 1 ? '1 vence até amanhã' : $counts['due'] . ' vencem até amanhã';
        }
        if (($counts['review'] ?? 0) > 0) {
            $parts[] = $counts['review'] . ' para aprovar ou rever';
        }
        if ($parts === []) {
            return ($counts['later'] ?? 0) > 0 ? 'Nada atrasado nem a vencer.' : 'Nada atrasado nem a vencer, e nada por aprovar.';
        }
        $last = array_pop($parts);

        return ($parts === [] ? $last : implode(', ', $parts) . ' e ' . $last) . '.';
    }

/**
 * «Esta semana»: the requests received and closed since Monday and the
 * average time to the first answer of those received, each compared with the
 * same days of the week before («mais 5», «menos 2»).
 *
 * @param int $userId User (the requests they may see).
 * @param \DateTimeImmutable $now Now (display zone).
 * @return array<int, array{label: string, value: string, change: string}>
 */
    public static function week(int $userId, DateTimeImmutable $now): array {
        $monday = $now->setTime(0, 0)->modify('-' . ((int)$now->format('N') - 1) . ' days');
        $current = self::_weekFigures($userId, $monday, $now);
        $previous = self::_weekFigures($userId, $monday->modify('-7 days'), $now->modify('-7 days'));

        $answer = $current['answer'] === null ? '—' : self::_days($current['answer']);
        $answerChange = 'sem respostas para comparar';
        if ($current['answer'] !== null && $previous['answer'] !== null) {
            $difference = round($current['answer'] - $previous['answer'], 1);
            $answerChange = abs($difference) < 0.05 ? 'o mesmo que na semana anterior' : ($difference > 0 ? 'mais ' : 'menos ') . self::_days(abs($difference));
        }

        return [
            ['label' => 'Pedidos recebidos', 'value' => (string)$current['received'], 'change' => self::change($current['received'], $previous['received'])],
            ['label' => 'Pedidos fechados', 'value' => (string)$current['closed'], 'change' => self::change($current['closed'], $previous['closed'])],
            ['label' => 'Até à 1.ª resposta', 'value' => $answer, 'change' => $answerChange],
        ];
    }

/**
 * A count compared with the one before, in words: «mais 5», «menos 2», «o
 * mesmo que na semana anterior».
 *
 * @param int $current This week.
 * @param int $previous The week before.
 * @return string
 */
    public static function change(int $current, int $previous): string {
        if ($current === $previous) {
            return 'o mesmo que na semana anterior';
        }

        return ($current > $previous ? 'mais ' : 'menos ') . abs($current - $previous);
    }

/**
 * The requests of the inbox on the home page: the open ones the user may see
 * that are late (group late) or due by tomorrow (group due), at most
 * INBOX_LIMIT in each group, as rows of Attention; how many open in all and,
 * without any of those, the next deadline.
 *
 * @param int $userId User.
 * @return array{rows: array<int, array>, open: int, urgent: int, next: \Nata\ORM\Entity|null}
 */
    private function _inbox(int $userId): array {
        $today = BusinessDays::today();
        $tomorrow = (new DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d');
        $open = fn () => InboxService::visibleTo($userId)->andWhere(['InboxItems.status IN' => InboxItems::OPEN]);

        $items = $open()
            ->andWhere(['InboxItems.due_on IS NOT' => null, 'InboxItems.due_on <=' => $tomorrow])
            ->order(['InboxItems.due_on' => 'ASC', 'InboxItems.created' => 'ASC'])
            ->toArray();
        $assignees = InboxService::assignees();

        $rows = [];
        $left = ['late' => 0, 'due' => 0];
        $shown = ['late' => 0, 'due' => 0];
        foreach ($items as $item) {
            $deadline = $item->deadline($today);
            $group = $deadline['state'] === 'late' ? 'late' : 'due';
            if ($shown[$group] >= self::INBOX_LIMIT) {
                $left[$group]++;
                continue;
            }
            $shown[$group]++;
            $rows[] = self::_inboxRow($item, $group, $deadline['label'], $userId, $assignees);
        }
        foreach ($left as $group => $count) {
            if ($count > 0) {
                $rows[] = Attention::more($group, $count, $count === 1 ? 'e mais 1 pedido' : sprintf('e mais %d pedidos', $count), '/gestao/pedidos');
            }
        }

        $next = null;
        if ($items === []) {
            $next = $open()
                ->andWhere(['InboxItems.due_on IS NOT' => null, 'InboxItems.due_on >' => $tomorrow])
                ->order(['InboxItems.due_on' => 'ASC', 'InboxItems.created' => 'ASC'])
                ->first();
        }

        return ['rows' => $rows, 'open' => $open()->count(), 'urgent' => count($items), 'next' => $next];
    }

/**
 * A request as a row: who has it decides the actions. Theirs: «Responder»
 * (the decision is the user's); someone else's: «Lembrar {nome}» and
 * «Reatribuir»; nobody's: «Atribuir a mim».
 *
 * @param \Nata\ORM\Entity $item Request.
 * @param string $group late or due.
 * @param string $when Its deadline in words.
 * @param int $userId User looking.
 * @param array<int, string> $assignees Id => name.
 * @return array
 */
    private static function _inboxRow($item, string $group, string $when, int $userId, array $assignees): array {
        $path = $item->adminPath();
        $title = (string)$item->title;
        [$who, $actions] = Attention::ownerActions(
            $item->assignee_id === null ? null : (int)$item->assignee_id,
            $userId,
            $assignees,
            $title,
            ['label' => 'Responder', 'url' => $path],
            '/gestao/pedidos/' . $item->id . '/lembrar',
            $path . '#inbox-follow-up-title',
            '/gestao/pedidos/' . $item->id . '/atribuir-a-mim',
        );

        return Attention::row($group, 'inbox', 'Pedido · ' . $item->typeLabel(), $title, $path, $when, $who, $actions);
    }

/**
 * The figures of a period: received and closed (the requests the user may
 * see) and the average days to the first answer of those received.
 *
 * @param int $userId User.
 * @param \DateTimeImmutable $from Start (display zone).
 * @param \DateTimeImmutable $to End (display zone).
 * @return array{received: int, closed: int, answer: float|null}
 */
    private static function _weekFigures(int $userId, DateTimeImmutable $from, DateTimeImmutable $to): array {
        $utc = new DateTimeZone('UTC');
        $start = $from->setTimezone($utc)->format('Y-m-d H:i:s');
        $end = $to->setTimezone($utc)->format('Y-m-d H:i:s');

        return [
            'received' => InboxService::visibleTo($userId)->andWhere(['InboxItems.created >=' => $start, 'InboxItems.created <=' => $end])->count(),
            'closed' => InboxService::visibleTo($userId)->andWhere(['InboxItems.status IN' => InboxItems::CLOSED, 'InboxItems.closed_at >=' => $start, 'InboxItems.closed_at <=' => $end])->count(),
            'answer' => InboxStatistics::summary($from, $to)['averageDaysToAnswer'],
        ];
    }

/**
 * Days with one decimal: «1,8 dias», «1 dia».
 *
 * @param float $days Days.
 * @return string
 */
    private static function _days(float $days): string {
        $rounded = round($days, 1);

        return str_replace('.', ',', (string)$rounded) . ($rounded == 1.0 ? ' dia' : ' dias');
    }

}
