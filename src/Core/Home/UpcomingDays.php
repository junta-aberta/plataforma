<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Home;

use App\Core\Features\Surfaces;
use App\Core\Features\Features;
use Closure;
use DateTimeInterface;
use LogicException;

/**
 * "Próximos dias na freguesia" on the home page: what happens next, whatever
 * module it comes from (events of the agenda, notices with a date, ...), in one
 * list by date.
 *
 * The core never depends on a module: each module registers a provider in its
 * bootstrap (`UpcomingDays::register()`), which returns its next items, only
 * public ones: `starts_at` and `ends_at` (UTC), `title`, `url`, `place`
 * (optional) and `kind` (one of KINDS: the label and the colour of the item).
 * Only the providers of the enabled features run.
 */
class UpcomingDays {

/**
 * Kinds of item: key => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const KINDS = [
        'event' => 'Evento',
        'notice' => 'Aviso',
        'service' => 'Serviço',
    ];

/**
 * Registered providers: name => definition.
 *
 * @var array<string, array{feature: string, provider: \Closure}>
 */
    private static array $_providers = [];

/**
 * Registers the provider of a module.
 *
 * @param string $name Unique name (e.g. 'events').
 * @param string $feature Feature that enables it.
 * @param \Closure $provider fn (int $limit): array, the next items of the module.
 * @return void
 */
    public static function register(string $name, string $feature, Closure $provider): void {
        if (!Surfaces::admit($feature, Surfaces::HOME, $name)) {
            return;
        }
        self::$_providers[$name] = ['feature' => $feature, 'provider' => $provider];
    }

/**
 * The next items of the current tenant, by start, without those shown
 * elsewhere on the page (by address: the next meeting beside them, the notices
 * of the next days above).
 *
 * @param int $limit Maximum.
 * @param array<int, string> $exceptUrls Addresses to leave out.
 * @return array<int, array{starts_at: mixed, ends_at: mixed, title: string, url: string, place: string|null, kind: string, kind_label: string}>
 * @throws \LogicException An item of an unknown kind.
 */
    public static function forCurrentTenant(int $limit = 5, array $exceptUrls = []): array {
        $items = [];
        foreach (self::$_providers as $definition) {
            if (!Features::enabled($definition['feature'])) {
                continue;
            }
            foreach (($definition['provider'])($limit + count($exceptUrls)) as $item) {
                if (in_array((string)$item['url'], $exceptUrls, true)) {
                    continue;
                }
                if (!isset(self::KINDS[$item['kind']])) {
                    throw new LogicException(sprintf('Unknown kind of upcoming item: %s', $item['kind']));
                }
                $items[] = [
                    'starts_at' => $item['starts_at'],
                    'ends_at' => $item['ends_at'] ?? null,
                    'title' => (string)$item['title'],
                    'url' => (string)$item['url'],
                    'place' => isset($item['place']) && $item['place'] !== '' ? (string)$item['place'] : null,
                    'kind' => (string)$item['kind'],
                    'kind_label' => self::KINDS[$item['kind']],
                ];
            }
        }
        usort($items, fn (array $first, array $second) => self::_sortKey($first['starts_at']) <=> self::_sortKey($second['starts_at']));

        return array_slice($items, 0, $limit);
    }

/**
 * Removes every registration (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_providers = [];
    }

/**
 * Comparable value of a start (DateTimeInterface or "Y-m-d H:i:s").
 *
 * @param mixed $start Start.
 * @return string
 */
    private static function _sortKey(mixed $start): string {
        return $start instanceof DateTimeInterface ? $start->format('Y-m-d H:i:s') : (string)$start;
    }

}
