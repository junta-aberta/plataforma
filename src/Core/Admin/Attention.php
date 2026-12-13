<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Admin;

use App\Core\Calendar\BusinessDays;
use App\Core\Features\Features;
use App\Core\Hours\OpeningHours;
use Closure;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * "Precisa da sua atenção" on the home of the management area (/gestao): what
 * the junta should do soon, whatever module it comes from, one row per thing
 * to do, in four groups (GROUPS: late, due today or tomorrow, to approve or
 * review, can wait). The requests of the inbox are core and added by the
 * dashboard itself.
 *
 * The core never depends on a module: each module registers a provider in its
 * bootstrap (`Attention::register()`), which receives the id of the user who
 * is looking and returns the rows (none: nothing to do). A row has `group`
 * (a key of GROUPS), `kind` (what it is: «Notícia», «Correspondência ·
 * E-2/2026»), `title`, `url`, `icon` (one of ICONS) and, optionally, `when`
 * (the deadline or the age: «Há 3 dias», «Sai terça»), `who` (who has it, or
 * where it came from) and `actions` (at most MAX_ACTIONS: `label`, `url`,
 * `primary` when the decision is the user's own, `post` for a form with the
 * CSRF token, and `sr`, the rest of the label for screen readers). A provider
 * may also return `more` entries (`group`, `count`, `text`, `url`: «e mais 2
 * avisos que saem esta semana») for what it left out. Only the providers of
 * the enabled features run, by position.
 */
class Attention {

/**
 * Groups, in the order of the page: key => title.
 *
 * @var array<string, string>
 */
    public const GROUPS = [
        'late' => 'Atrasado',
        'due' => 'Vence hoje ou amanhã',
        'review' => 'Para aprovar ou rever',
        'later' => 'Pode esperar',
    ];

/**
 * Icons a row may use (drawn by shared/_icon.tpl).
 *
 * @var array<int, string>
 */
    public const ICONS = ['inbox', 'mail', 'power', 'news', 'notice', 'calendar', 'document', 'image', 'warning', 'clock'];

/**
 * Most actions in a row.
 *
 * @var int
 */
    public const MAX_ACTIONS = 2;

/**
 * Registered providers: name => definition.
 *
 * @var array<string, array{feature: string, position: int, provider: \Closure}>
 */
    private static array $_providers = [];

/**
 * Registers the provider of a module.
 *
 * @param string $name Unique name (e.g. 'documents.drafts').
 * @param string $feature Feature that enables it.
 * @param int $position Order inside a group (lower first).
 * @param \Closure $provider fn (int $userId): array, the rows (and `more` entries).
 * @return void
 */
    public static function register(string $name, string $feature, int $position, Closure $provider): void {
        self::$_providers[$name] = ['feature' => $feature, 'position' => $position, 'provider' => $provider];
    }

/**
 * A row (for the providers): the fields checked and completed.
 *
 * @param string $group Key of GROUPS.
 * @param string $icon One of ICONS.
 * @param string $kind What it is.
 * @param string $title Title.
 * @param string $url Its page.
 * @param string|null $when Deadline or age.
 * @param string|null $who Who has it.
 * @param array<int, array{label: string, url: string, primary?: bool, post?: bool, sr?: string}> $actions Actions.
 * @return array{group: string, icon: string, kind: string, title: string, url: string, when: string|null, who: string|null, actions: array<int, array{label: string, url: string, primary: bool, post: bool, sr: string|null}>}
 */
    public static function row(string $group, string $icon, string $kind, string $title, string $url, ?string $when = null, ?string $who = null, array $actions = []): array {
        $clean = [];
        foreach (array_slice($actions, 0, self::MAX_ACTIONS) as $action) {
            $clean[] = [
                'label' => (string)$action['label'],
                'url' => (string)$action['url'],
                'primary' => !empty($action['primary']),
                'post' => !empty($action['post']),
                'sr' => isset($action['sr']) && $action['sr'] !== '' ? (string)$action['sr'] : null,
            ];
        }

        return [
            'group' => isset(self::GROUPS[$group]) ? $group : 'later',
            'icon' => in_array($icon, self::ICONS, true) ? $icon : 'document',
            'kind' => $kind,
            'title' => $title,
            'url' => $url,
            'when' => $when !== null && $when !== '' ? $when : null,
            'who' => $who !== null && $who !== '' ? $who : null,
            'actions' => $clean,
        ];
    }

/**
 * A "more" entry (for the providers): what a provider left out of its rows.
 *
 * @param string $group Key of GROUPS.
 * @param int $count How many were left out.
 * @param string $text The link («e mais 2 avisos que saem esta semana»).
 * @param string $url Where they are.
 * @return array{more: true, group: string, count: int, text: string, url: string}
 */
    public static function more(string $group, int $count, string $text, string $url): array {
        return ['more' => true, 'group' => isset(self::GROUPS[$group]) ? $group : 'later', 'count' => $count, 'text' => $text, 'url' => $url];
    }

/**
 * Who has something and the actions that follow (for the providers): the
 * user's own, the main action as a primary button (the decision is theirs);
 * someone else's, «Lembrar {nome}» and «Reatribuir»; nobody's, the way to
 * take it (when there is one) or to give it to someone.
 *
 * @param int|null $assigneeId Who has it.
 * @param int $userId User looking.
 * @param array<int, string> $names Id => name of the management accounts.
 * @param string $title Title (for screen readers).
 * @param array{label: string, url: string} $own Main action of the one who has it («Responder»).
 * @param string $remindUrl POST «Lembrar».
 * @param string $reassignUrl Where to change who has it.
 * @param string|null $takeUrl POST «Atribuir a mim» (null: «Atribuir», to $reassignUrl).
 * @return array{0: string, 1: array<int, array>} Who («Você», a name, «Sem responsável») and the actions.
 */
    public static function ownerActions(?int $assigneeId, int $userId, array $names, string $title, array $own, string $remindUrl, string $reassignUrl, ?string $takeUrl = null): array {
        $subject = ' «' . $title . '»';
        if ($assigneeId === $userId) {
            return ['Você', [['label' => $own['label'], 'url' => $own['url'], 'primary' => true, 'sr' => ':' . $subject]]];
        }
        if ($assigneeId !== null) {
            $name = $names[$assigneeId] ?? 'outra pessoa';

            return [$name, [
                ['label' => Reminders::label($name), 'url' => $remindUrl, 'post' => true, 'sr' => ':' . $subject],
                ['label' => 'Reatribuir', 'url' => $reassignUrl, 'sr' => ':' . $subject],
            ]];
        }
        if ($takeUrl !== null) {
            return ['Sem responsável', [['label' => 'Atribuir a mim', 'url' => $takeUrl, 'post' => true, 'sr' => ':' . $subject]]];
        }

        return ['Sem responsável', [['label' => 'Atribuir', 'url' => $reassignUrl, 'sr' => ':' . $subject]]];
    }

/**
 * The group and the words of a deadline (for the providers): before today,
 * late («Há 3 dias»); today or tomorrow, due («Hoje», «Amanhã»); later, can
 * wait («Até 15/12»).
 *
 * @param string $due Y-m-d (local).
 * @param string|null $today Y-m-d (local; null: today).
 * @return array{0: string, 1: string} Group and words.
 */
    public static function deadline(string $due, ?string $today = null): array {
        $today ??= BusinessDays::today();
        $days = (int)(new DateTimeImmutable($today))->diff(new DateTimeImmutable($due))->format('%r%a');
        if ($days < 0) {
            return ['late', $days === -1 ? 'Há 1 dia' : sprintf('Há %d dias', -$days)];
        }
        if ($days <= 1) {
            return ['due', $days === 0 ? 'Hoje' : 'Amanhã'];
        }

        return ['later', 'Até ' . (new DateTimeImmutable($due))->format('d/m')];
    }

/**
 * How long ago something happened, in words (for the providers): «hoje»,
 * «ontem», «há 3 dias», «há 2 meses».
 *
 * @param mixed $moment A stored date and time (UTC) or date.
 * @param string|null $today Y-m-d (local; null: today).
 * @return string
 */
    public static function age(mixed $moment, ?string $today = null): string {
        $today ??= BusinessDays::today();
        if ($moment instanceof DateTimeInterface) {
            $date = DateTimeImmutable::createFromInterface($moment)->setTimezone(OpeningHours::zone())->format('Y-m-d');
        } elseif (strlen((string)$moment) > 10) {
            $date = (new DateTimeImmutable((string)$moment, new DateTimeZone('UTC')))->setTimezone(OpeningHours::zone())->format('Y-m-d');
        } else {
            $date = (string)$moment;
        }
        $days = (int)(new DateTimeImmutable($date))->diff(new DateTimeImmutable($today))->format('%r%a');
        if ($days <= 0) {
            return 'hoje';
        }
        if ($days === 1) {
            return 'ontem';
        }
        if ($days < 60) {
            return sprintf('há %d dias', $days);
        }

        return sprintf('há %d meses', intdiv($days, 30));
    }

/**
 * The rows of the current tenant for a user, in groups (GROUPS order, only
 * the groups with something), each with its rows (by provider position), its
 * "more" links and its count (rows plus what was left out).
 *
 * @param int $userId User looking.
 * @param array<int, array> $first Rows to put first in their groups (the requests of the inbox).
 * @return array<int, array{key: string, name: string, count: int, rows: array<int, array>, more: array<int, array{count: int, text: string, url: string}>}>
 */
    public static function groups(int $userId, array $first = []): array {
        $providers = self::$_providers;
        uasort($providers, fn (array $one, array $other): int => $one['position'] <=> $other['position']);

        $entries = $first;
        foreach ($providers as $definition) {
            if (!Features::enabled($definition['feature'])) {
                continue;
            }
            foreach ((array)($definition['provider'])($userId) as $entry) {
                $entries[] = $entry;
            }
        }

        $groups = [];
        foreach (self::GROUPS as $key => $name) {
            $groups[$key] = ['key' => $key, 'name' => $name, 'count' => 0, 'rows' => [], 'more' => []];
        }
        foreach ($entries as $entry) {
            $key = isset($groups[$entry['group'] ?? '']) ? (string)$entry['group'] : 'later';
            if (!empty($entry['more'])) {
                $groups[$key]['more'][] = ['count' => (int)$entry['count'], 'text' => (string)$entry['text'], 'url' => (string)$entry['url']];
                $groups[$key]['count'] += (int)$entry['count'];
            } else {
                $groups[$key]['rows'][] = $entry;
                $groups[$key]['count']++;
            }
        }

        return array_values(array_filter($groups, fn (array $group): bool => $group['count'] > 0));
    }

/**
 * Forgets every provider (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_providers = [];
    }

}
