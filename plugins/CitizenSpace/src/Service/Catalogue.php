<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace CitizenSpace\Service;

use App\Core\Search\SearchProviders;

/**
 * The catalogue of the services of the Espaços Cidadão, the same for every
 * junta and kept by the platform (plugins/CitizenSpace/config/catalogue.php,
 * from the official sources it names): the services by entity, each with its
 * official page, and the counters that are often next to an Espaço Cidadão.
 * The junta only says which ones its Espaço Cidadão offers.
 */
class Catalogue {

/**
 * The catalogue, read once.
 *
 * @var array|null
 */
    private static ?array $_catalogue = null;

/**
 * The whole catalogue: 'source', 'entities' (key => label, services) and
 * 'counters'.
 *
 * @return array
 */
    public static function all(): array {
        if (self::$_catalogue === null) {
            self::$_catalogue = require dirname(__DIR__, 2) . DS . 'config' . DS . 'catalogue.php';
        }

        return self::$_catalogue;
    }

/**
 * The entities, in the order of the catalogue: key => [label, services].
 *
 * @return array<string, array{label: string, services: array<string, array{name: string, url: string}>}>
 */
    public static function entities(): array {
        return (array)self::all()['entities'];
    }

/**
 * Every service: key => [name, url, entity (key), entity_label].
 *
 * @return array<string, array{name: string, url: string, entity: string, entity_label: string}>
 */
    public static function services(): array {
        $services = [];
        foreach (self::entities() as $entityKey => $entity) {
            foreach ($entity['services'] as $key => $service) {
                $services[$key] = $service + ['entity' => $entityKey, 'entity_label' => $entity['label']];
            }
        }

        return $services;
    }

/**
 * The counters: key => [label, description, url].
 *
 * @return array<string, array{label: string, description: string, url: string}>
 */
    public static function counters(): array {
        return (array)self::all()['counters'];
    }

/**
 * Where the catalogue comes from: [label, url, checked_on].
 *
 * @return array{label: string, url: string, checked_on: string}
 */
    public static function source(): array {
        return (array)self::all()['source'];
    }

/**
 * The given services grouped by entity, in the order of the catalogue,
 * optionally only those whose name or entity has every word
 * (SearchProviders: without distinguishing upper case nor accents).
 *
 * @param array<int, string> $keys Keys of the services.
 * @param string $search Words to look for ('' for all).
 * @return array<string, array{label: string, services: array<string, array>}>
 */
    public static function grouped(array $keys, string $search = ''): array {
        $wanted = array_flip($keys);
        $words = SearchProviders::words($search);
        $groups = [];
        foreach (self::entities() as $entityKey => $entity) {
            foreach ($entity['services'] as $key => $service) {
                if (!isset($wanted[$key]) || ($words !== [] && !SearchProviders::matchesAll($words, $service['name'] . ' ' . $entity['label']))) {
                    continue;
                }
                $groups[$entityKey]['label'] = $entity['label'];
                $groups[$entityKey]['services'][$key] = $service;
            }
        }

        return $groups;
    }

}
