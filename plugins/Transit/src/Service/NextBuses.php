<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Transit\Service;

use App\View\Helper\Content;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * The next buses and trains for the site, from the current batch of each
 * network: per chosen stop, every departure left today (the first
 * Transit.perStop at once, the others behind «Ver todas», the last of the
 * day always in sight) or, with none today, the next one; the sources and
 * the date of the data. Nothing when no network was imported or the
 * schedules have no departure ahead (the feeds expired): the site then hides
 * the block.
 */
class NextBuses {

/**
 * The moment of reference (UTC).
 *
 * @var \DateTimeImmutable
 */
    private DateTimeImmutable $_now;

/**
 * The networks of the tenant (TransitImport::chosen()).
 *
 * @var array<string, array>|null
 */
    private ?array $_networks = null;

/**
 * The reader, at a moment.
 *
 * @param \DateTimeImmutable|null $now Now (tests).
 */
    public function __construct(?DateTimeImmutable $now = null) {
        $this->_now = ($now ?? new DateTimeImmutable('now'))->setTimezone(new DateTimeZone('UTC'));
    }

/**
 * The chosen stops with their departures, the bus stops first, or [] without
 * a schedule ahead.
 *
 * @return array<int, array{name: string, main: bool, routes: string|null, mode: string, network: string, departures: array<int, array>, more: array<int, array>, last: array|null, next: array|null}>
 */
    public function stops(): array {
        $batches = [];
        foreach ($this->_networks() as $key => $network) {
            if ($network['state']['batch'] !== null) {
                $batches[(string)$key] = $network['state']['batch'];
            }
        }
        if ($batches === []) {
            return [];
        }
        $stops = TableRegistry::get('Transit.TransitStops')->find('selected')
            ->andWhere(['TransitStops.missing' => 0, 'TransitStops.network IN' => array_keys($batches)])
            ->toArray();
        if ($stops === []) {
            return [];
        }
        $from = $this->_now->modify('-1 minute')->format('Y-m-d H:i:s');
        $all = TableRegistry::get('Transit.TransitDepartures')->find('between', ['batches' => array_values($batches), 'from' => $from, 'until' => '9999-12-31 00:00:00'])->toArray();
        if ($all === []) {
            return [];
        }
        $byStop = [];
        foreach ($all as $departure) {
            $byStop[(string)$departure->network . '|' . (string)$departure->stop_code][] = $departure;
        }
        $perStop = max(1, (int)Configure::read('Transit.perStop'));
        $today = Content::toDisplayTimezone($this->_now)?->format('Y-m-d');
        $result = [];
        foreach ($stops as $stop) {
            $departures = $byStop[(string)$stop->network . '|' . (string)$stop->stop_code] ?? [];
            $todays = [];
            foreach ($departures as $departure) {
                $item = $this->_item($departure);
                if ($item['local_day'] !== $today) {
                    break;
                }
                $todays[] = $item;
            }
            $more = array_slice($todays, $perStop);
            $result[] = [
                'name' => (string)$stop->name,
                'main' => (bool)$stop->main,
                'routes' => $stop->routes === null ? null : (string)$stop->routes,
                'mode' => (string)$stop->mode === 'rail' ? 'rail' : 'bus',
                'network' => (string)($this->_networks()[(string)$stop->network]['label'] ?? ''),
                'departures' => array_slice($todays, 0, $perStop),
                'more' => $more,
                'last' => $more === [] ? null : $more[count($more) - 1],
                'next' => $todays === [] && $departures !== [] ? $this->_item($departures[0]) : null,
            ];
        }
        usort($result, fn (array $first, array $second): int => [$first['mode'] === 'rail', $first['name']] <=> [$second['mode'] === 'rail', $second['name']]);

        return $result;
    }

/**
 * The next departures left today at all the chosen stops together, for the
 * home page.
 *
 * @param int $limit Maximum.
 * @return array<int, array>
 */
    public function next(int $limit): array {
        $items = [];
        foreach ($this->stops() as $stop) {
            foreach (array_merge($stop['departures'], $stop['more']) as $departure) {
                $items[] = $departure + ['stop' => $stop['name']];
            }
        }
        usort($items, fn (array $first, array $second): int => $first['departs_at'] <=> $second['departs_at']);

        return array_slice($items, 0, $limit);
    }

/**
 * The next departure left today at the main stop (the one the junta marks),
 * for the bar «agora»; without a main stop, the next of all the chosen stops.
 * Null when nothing leaves today.
 *
 * @return array|null The departure, with `stop` (its name).
 */
    public function nextAtMainStop(): ?array {
        $stops = $this->stops();
        $main = array_values(array_filter($stops, fn (array $stop): bool => $stop['main']));
        if ($main === []) {
            return $this->next(1)[0] ?? null;
        }
        $departure = $main[0]['departures'][0] ?? null;

        return $departure === null ? null : $departure + ['stop' => $main[0]['name']];
    }

/**
 * The sources of the data, one per network of the tenant: its name, who
 * publishes, the licence, until when the schedule is valid and when it was
 * imported.
 *
 * @return array<int, array{label: string, mode: string, source: string, sourceUrl: string, licence: string, licenceUrl: string, valid_until: string|null, imported_at: string|null}>
 */
    public function sources(): array {
        $sources = [];
        foreach ($this->_networks() as $network) {
            $sources[] = [
                'label' => (string)$network['label'],
                'mode' => TransitImport::mode($network),
                'source' => (string)$network['source'],
                'sourceUrl' => (string)$network['sourceUrl'],
                'licence' => (string)$network['licence'],
                'licenceUrl' => (string)$network['licenceUrl'],
                'valid_until' => $network['state']['valid_until'],
                'imported_at' => $network['state']['imported_at'],
            ];
        }

        return $sources;
    }

/**
 * The networks of the tenant, read once.
 *
 * @return array<string, array>
 */
    private function _networks(): array {
        return $this->_networks ??= TransitImport::chosen();
    }

/**
 * A departure as the site shows it: the local time, «amanhã» or the weekday
 * when not today, how long until it leaves («dentro de 4 min», «agora»: only
 * up to Transit.relativeMinutes), the line and the destination (on a
 * circular trip, the name of the line) and, for a train, its kind and number
 * («Regional 860»).
 *
 * @param \Nata\ORM\Entity $departure Departure.
 * @return array{departs_at: string, time: string, iso: string, local_day: string|null, day: string|null, minutes: int, relative: string|null, relative_minutes: int, route: string, mode: string, train: string|null, headsign: string|null, circular: bool}
 */
    private function _item(Entity $departure): array {
        $moment = $this->_moment($departure->departs_at);
        $local = Content::toDisplayTimezone($moment);
        $today = Content::toDisplayTimezone($this->_now);
        $day = null;
        if ($local !== null && $today !== null && $local->format('Y-m-d') !== $today->format('Y-m-d')) {
            $day = $local->format('Y-m-d') === $today->modify('+1 day')->format('Y-m-d') ? 'amanhã' : Content::format($moment, 'weekdayOnly');
        }
        $seconds = (new DateTimeImmutable($moment, new DateTimeZone('UTC')))->getTimestamp() - $this->_now->getTimestamp();
        $minutes = intdiv(max(0, $seconds), 60);
        $relative = null;
        if ($day === null && $seconds < 60) {
            $relative = 'agora';
        } elseif ($day === null && $minutes <= max(0, (int)Configure::read('Transit.relativeMinutes'))) {
            $relative = sprintf('dentro de %d min', $minutes);
        }
        $mode = (string)$departure->mode === 'rail' ? 'rail' : 'bus';

        return [
            'departs_at' => $moment,
            'time' => $local === null ? '' : $local->format('H\hi'),
            'iso' => $local === null ? '' : $local->format('c'),
            'local_day' => $local?->format('Y-m-d'),
            'day' => $day,
            'minutes' => $minutes,
            'relative' => $relative,
            'relative_minutes' => max(0, (int)Configure::read('Transit.relativeMinutes')),
            'route' => (string)$departure->route,
            'mode' => $mode,
            'train' => $mode === 'rail' ? $this->_trainName((string)$departure->network, (string)$departure->route, $departure->trip_name === null ? null : (string)$departure->trip_name) : null,
            'headsign' => $departure->headsign === null ? null : (string)$departure->headsign,
            'circular' => (bool)$departure->circular,
        ];
    }

/**
 * A train as people call it: the kind of train (the network's routeNames:
 * «Regional», «Intercidades»; a key ending in « *» matches its start) and
 * the number. Without a name for the kind, the route as the feed writes it.
 *
 * @param string $network Key of the network.
 * @param string $route route_short_name.
 * @param string|null $number trip_short_name.
 * @return string
 */
    private function _trainName(string $network, string $route, ?string $number): string {
        $names = (array)($this->_networks()[$network]['routeNames'] ?? []);
        $kind = $names[$route] ?? null;
        if ($kind === null) {
            foreach ($names as $pattern => $name) {
                if (str_ends_with((string)$pattern, ' *') && str_starts_with($route, substr((string)$pattern, 0, -1))) {
                    $kind = (string)$name;
                    break;
                }
            }
        }
        $kind ??= $route;

        return trim($kind . ' ' . (string)$number);
    }

/**
 * A stored moment as Y-m-d H:i:s (UTC).
 *
 * @param mixed $value Value.
 * @return string
 */
    private function _moment(mixed $value): string {
        return $value instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($value)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s') : substr((string)$value, 0, 19);
    }

}
