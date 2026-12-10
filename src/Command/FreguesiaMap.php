<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Streets\Map\Geometry;
use App\Core\Streets\Map\OsmClient;
use App\Core\Streets\Map\PmtilesExtract;
use App\Core\Streets\Map\PmtilesSource;
use App\Core\Streets\StreetMap;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;
use Nata\Core\Configure;
use RuntimeException;
use Throwable;

/**
 * Makes the map of a freguesia (App\Core\Streets\StreetMap), once, or again to
 * bring it up to date: the boundary from the OpenStreetMap API, and the map
 * tiles of the area, copied from a Protomaps build of OpenStreetMap to
 * public/tenants/<id>/map/, with the named streets read from them. After it,
 * the issue form shows the map. Never on a request of a page.
 *
 * The relation is the number of the freguesia's boundary on OpenStreetMap
 * (search the freguesia on openstreetmap.org: the address of its page is
 * /relation/<number>). It is kept: the next runs may leave it out.
 *
 * Examples:
 *   bin/nata freguesia_map --tenant=vale-exemplo --relation=1234567
 *   bin/nata freguesia_map --tenant=vale-exemplo --source=/caminho/portugal.pmtiles
 */
class FreguesiaMap extends App {

/**
 * Description shown in the help.
 *
 * @var string
 */
    protected $_description = 'Faz (ou atualiza) o mapa de uma freguesia: o limite do OpenStreetMap e os mosaicos do mapa da zona, com as ruas, servidos pela instalação.';

/**
 * Days back to look for a Protomaps build.
 *
 * @var int
 */
    private const BUILD_DAYS_BACK = 7;

/**
 * Makes the map.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Input and output.
 * @return int|null Exit code.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $relationOption = trim((string)$args->getOption('relation'));
        if ($relationOption !== '' && !ctype_digit($relationOption)) {
            $io->err('--relation é o número da relação do OpenStreetMap (só algarismos).');

            return Command::CODE_ERROR;
        }

        try {
            return $this->_forTenant((string)$args->getOption('tenant'), function () use ($args, $io, $relationOption): int {
                $current = StreetMap::current();
                $relationId = $relationOption !== '' ? (int)$relationOption : (int)($current->osm_relation_id ?? 0);
                if ($relationId <= 0) {
                    $io->err('Indique --relation: o número da relação do limite da freguesia no OpenStreetMap.');

                    return Command::CODE_ERROR;
                }

                $io->out(sprintf('A ler o limite da relação %d do OpenStreetMap…', $relationId));
                $osm = $this->osm()->boundary($relationId);
                $boundary = ['relation_id' => $relationId, 'name' => $osm['name']] + StreetMap::boundary($osm['rings']);
                $io->out(sprintf('%s (admin_level %s).', $osm['name'], $osm['admin_level']));

                $source = $this->_tilesSource(trim((string)$args->getOption('source')));
                $io->out(sprintf('A copiar os mosaicos da zona de %s…', $source->location()));
                $path = StreetMap::newTilesPath();
                try {
                    $written = (new PmtilesExtract($source))->extract(
                        StreetMap::absolutePath($path),
                        Geometry::grow($boundary['bounds'], (float)Configure::read('Map.marginMetres')),
                        (int)Configure::read('Map.minZoom'),
                        (int)Configure::read('Map.maxZoom')
                    );
                    $streets = StreetMap::streetsFromTiles($written['last_zoom_tiles'], $written['max_zoom'], $written['tile_compression']);
                    $saved = StreetMap::replace($boundary, [
                        'path' => $path,
                        'min_zoom' => $written['min_zoom'],
                        'max_zoom' => $written['max_zoom'],
                        'source' => $source->location(),
                    ], $streets);
                } catch (Throwable $throwable) {
                    if (is_file(StreetMap::absolutePath($path))) {
                        unlink(StreetMap::absolutePath($path));
                    }

                    throw $throwable;
                }
                $io->out(sprintf(
                    'Mapa pronto: %d mosaicos (zoom %d a %d), %s KB, em public/%s; %d troços de %d ruas com nome.',
                    $written['tiles'],
                    $written['min_zoom'],
                    $written['max_zoom'],
                    number_format($written['bytes'] / 1024, 0, ',', ' '),
                    $path,
                    $saved['lines'],
                    $saved['names']
                ));

                return Command::CODE_SUCCESS;
            });
        } catch (RuntimeException $exception) {
            $io->err('Falhou: ' . $exception->getMessage());

            return Command::CODE_ERROR;
        }
    }

/**
 * Client of the OpenStreetMap API (overridden in the tests).
 *
 * @return \App\Core\Streets\Map\OsmClient
 */
    protected function osm(): OsmClient {
        return new OsmClient();
    }

/**
 * Source of the tiles: the one given, or the most recent Protomaps build.
 *
 * @param string $given Path or URL given with --source.
 * @return \App\Core\Streets\Map\PmtilesSource
 * @throws \RuntimeException No source found.
 */
    private function _tilesSource(string $given): PmtilesSource {
        if ($given !== '') {
            $source = new PmtilesSource($given);
            if (!$source->exists()) {
                throw new RuntimeException(sprintf('Não encontrei %s.', $given));
            }

            return $source;
        }
        $template = (string)Configure::read('Map.tilesSourceUrl');
        for ($daysBack = 0; $daysBack <= self::BUILD_DAYS_BACK; $daysBack++) {
            $source = new PmtilesSource(str_replace('{date}', gmdate('Ymd', time() - $daysBack * 86400), $template));
            if ($source->exists()) {
                return $source;
            }
        }

        throw new RuntimeException(sprintf('Nenhuma build do mapa em %s nos últimos %d dias. Indique outra com --source.', $template, self::BUILD_DAYS_BACK));
    }

/**
 * Command options.
 *
 * @param \Nata\Console\OptionParser $optionParser Parser.
 * @return \Nata\Console\OptionParser
 */
    protected function _buildOptionParser(OptionParser $optionParser): OptionParser {
        $optionParser->addOptions([
            'tenant' => ['help' => 'Slug da freguesia.'],
            'relation' => ['help' => 'Número da relação do limite da freguesia no OpenStreetMap (fica guardado: pode ficar de fora nas vezes seguintes).'],
            'source' => ['help' => 'Ficheiro ou endereço PMTiles de onde copiar os mosaicos (por omissão, a build mais recente do Protomaps).'],
        ]);

        return $optionParser;
    }

}
