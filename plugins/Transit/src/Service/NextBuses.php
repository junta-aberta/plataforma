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
 * The next buses for the site, from the current batch of the import: per
 * chosen stop, the departures of the next Transit.windowHours hours (at most
 * Transit.perStop), or the next one later; the source and the date of the
 * data. Nothing when no network was imported or the schedule has no
 * departure ahead (the feed expired): the site then hides the block.
 */
class NextBuses {

/**
 * The moment of reference (UTC).
 *
 * @var \DateTimeImmutable
 */
    private DateTimeImmutable $_now;

/**
 * The reader, at a moment.
 *
 * @param \DateTimeImmutable|null $now Now (tests).
 */
    public function __construct(?DateTimeImmutable $now = null) {
        $this->_now = ($now ?? new DateTimeImmutable('now'))->setTimezone(new DateTimeZone('UTC'));
    }

/**
 * The chosen stops with their next departures, or [] without a schedule
 * ahead.
 *
 * @return array<int, array{name: string, routes: string|null, departures: array<int, array>, next: array|null}>
 */
    public function stops(): array {
        $batch = TransitImport::settings()['batch'];
        if ($batch === null || TransitImport::network() === null) {
            return [];
        }
        $stops = TableRegistry::get('Transit.TransitStops')->find('selected')->andWhere(['TransitStops.missing' => 0])->toArray();
        if ($stops === []) {
            return [];
        }
        $from = $this->_now->format('Y-m-d H:i:s');
        $windowEnd = $this->_now->modify(sprintf('+%d hours', max(1, (int)Configure::read('Transit.windowHours'))))->format('Y-m-d H:i:s');
        $all = TableRegistry::get('Transit.TransitDepartures')->find('between', ['batch' => $batch, 'from' => $from, 'until' => '9999-12-31 00:00:00'])->toArray();
        if ($all === []) {
            return [];
        }
        $perStop = max(1, (int)Configure::read('Transit.perStop'));
        $byStop = [];
        foreach ($all as $departure) {
            $byStop[(string)$departure->stop_code][] = $departure;
        }
        $result = [];
        foreach ($stops as $stop) {
            $departures = $byStop[(string)$stop->stop_code] ?? [];
            $soon = [];
            foreach ($departures as $departure) {
                if ($this->_moment($departure->departs_at) < $windowEnd && count($soon) < $perStop) {
                    $soon[] = $this->_item($departure);
                }
            }
            $result[] = [
                'name' => (string)$stop->name,
                'routes' => $stop->routes === null ? null : (string)$stop->routes,
                'departures' => $soon,
                'next' => $soon === [] && $departures !== [] ? $this->_item($departures[0]) : null,
            ];
        }

        return $result;
    }

/**
 * The next departures of all the chosen stops together, for the home page.
 *
 * @param int $limit Maximum.
 * @return array<int, array>
 */
    public function next(int $limit): array {
        $items = [];
        foreach ($this->stops() as $stop) {
            foreach ($stop['departures'] as $departure) {
                $items[] = $departure + ['stop' => $stop['name']];
            }
        }
        usort($items, fn (array $first, array $second): int => $first['departs_at'] <=> $second['departs_at']);

        return array_slice($items, 0, $limit);
    }

/**
 * Source of the data of the current network: the network's name, who
 * publishes, the licence, until when the schedule is valid and when it was
 * imported.
 *
 * @return array{label: string, source: string, sourceUrl: string, licence: string, licenceUrl: string, valid_until: string|null, imported_at: string|null}|null
 */
    public function source(): ?array {
        $network = TransitImport::network();
        if ($network === null) {
            return null;
        }
        $settings = TransitImport::settings();

        return [
            'label' => (string)$network['label'],
            'source' => (string)$network['source'],
            'sourceUrl' => (string)$network['sourceUrl'],
            'licence' => (string)$network['licence'],
            'licenceUrl' => (string)$network['licenceUrl'],
            'valid_until' => $settings['valid_until'],
            'imported_at' => $settings['imported_at'],
        ];
    }

/**
 * A departure as the site shows it: the local time, "amanhã" or the
 * weekday when not today, the line and the destination (on a circular trip,
 * the name of the line).
 *
 * @param \Nata\ORM\Entity $departure Departure.
 * @return array{departs_at: string, time: string, iso: string, day: string|null, route: string, headsign: string|null, circular: bool}
 */
    private function _item(Entity $departure): array {
        $moment = $this->_moment($departure->departs_at);
        $local = Content::toDisplayTimezone($moment);
        $today = Content::toDisplayTimezone($this->_now);
        $day = null;
        if ($local !== null && $today !== null && $local->format('Y-m-d') !== $today->format('Y-m-d')) {
            $day = $local->format('Y-m-d') === $today->modify('+1 day')->format('Y-m-d') ? 'amanhã' : Content::format($moment, 'weekdayOnly');
        }

        return [
            'departs_at' => $moment,
            'time' => $local === null ? '' : $local->format('H\hi'),
            'iso' => $local === null ? '' : $local->format('c'),
            'day' => $day,
            'route' => (string)$departure->route,
            'headsign' => $departure->headsign === null ? null : (string)$departure->headsign,
            'circular' => (bool)$departure->circular,
        ];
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
