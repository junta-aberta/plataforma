<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Streets\Map;

use Nata\Core\Configure;
use RuntimeException;

/**
 * Reads the boundary of a freguesia from the OpenStreetMap API
 * (`Map.osmApiUrl`): one request for the relation with its ways and nodes.
 * Used only by the freguesia_map command, once per freguesia: never on a
 * request of a page.
 */
class OsmClient {

/**
 * Boundary of a freguesia.
 *
 * @param int $relationId OpenStreetMap relation of the freguesia's boundary.
 * @return array{name: string, admin_level: string, rings: array<int, array<int, array{0: float, 1: float}>>}
 * @throws \RuntimeException The API failed, or the relation is not a closed administrative boundary.
 */
    public function boundary(int $relationId): array {
        $body = $this->fetch(rtrim((string)Configure::read('Map.osmApiUrl'), '/') . '/relation/' . $relationId . '/full.json');
        $data = json_decode($body, true);
        if (!is_array($data) || !isset($data['elements']) || !is_array($data['elements'])) {
            throw new RuntimeException('Resposta inválida da API do OpenStreetMap.');
        }

        $nodes = [];
        $ways = [];
        $relation = null;
        foreach ($data['elements'] as $element) {
            $type = $element['type'] ?? '';
            if ($type === 'node' && isset($element['lat'], $element['lon'])) {
                $nodes[(int)$element['id']] = [round((float)$element['lon'], 7), round((float)$element['lat'], 7)];
            } elseif ($type === 'way') {
                $ways[(int)$element['id']] = array_map('intval', (array)($element['nodes'] ?? []));
            } elseif ($type === 'relation' && (int)($element['id'] ?? 0) === $relationId) {
                $relation = $element;
            }
        }
        if ($relation === null || ($relation['tags']['boundary'] ?? '') !== 'administrative') {
            throw new RuntimeException(sprintf('A relação %d do OpenStreetMap não é um limite administrativo.', $relationId));
        }

        $outer = [];
        foreach ((array)($relation['members'] ?? []) as $member) {
            if (($member['type'] ?? '') !== 'way' || !in_array($member['role'] ?? '', ['outer', ''], true) || !isset($ways[(int)$member['ref']])) {
                continue;
            }
            $points = [];
            foreach ($ways[(int)$member['ref']] as $nodeId) {
                if (isset($nodes[$nodeId])) {
                    $points[] = $nodes[$nodeId];
                }
            }
            $outer[] = $points;
        }
        $rings = Geometry::rings($outer);
        if ($rings === []) {
            throw new RuntimeException(sprintf('A relação %d do OpenStreetMap não tem um limite fechado.', $relationId));
        }

        return [
            'name' => (string)($relation['tags']['name'] ?? ''),
            'admin_level' => (string)($relation['tags']['admin_level'] ?? ''),
            'rings' => $rings,
        ];
    }

/**
 * GET of a URL of the API (overridden in the tests).
 *
 * @param string $url URL.
 * @return string Body of a 200 answer.
 * @throws \RuntimeException Any other answer.
 */
    protected function fetch(string $url): string {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_USERAGENT => 'JuntaAberta',
        ]);
        $body = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);
        if ($status === 404 || $status === 410) {
            throw new RuntimeException('Essa relação não existe no OpenStreetMap.');
        }
        if (!is_string($body) || $status !== 200) {
            throw new RuntimeException(sprintf('A API do OpenStreetMap respondeu HTTP %d %s. Tente de novo mais tarde.', $status, $error));
        }

        return $body;
    }

}
