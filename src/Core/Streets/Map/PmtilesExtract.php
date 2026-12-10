<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Streets\Map;

use RuntimeException;

/**
 * Copies the tiles of an area, between two zooms, from a PMTiles source (a
 * Protomaps build of OpenStreetMap) to a new PMTiles file: the map of a
 * freguesia, a few MB served by the installation. The tiles are copied as
 * they are (same compression and type); a content repeated in the source
 * (sea, empty land) is written once.
 */
class PmtilesExtract {

/**
 * Tiles whose bytes are this close in the source are read in one request.
 *
 * @var int
 */
    private const MERGE_GAP_BYTES = 256 * 1024;

/**
 * Largest read.
 *
 * @var int
 */
    private const MAX_READ_BYTES = 16 * 1024 * 1024;

/**
 * Source.
 *
 * @var \App\Core\Streets\Map\PmtilesSource
 */
    private PmtilesSource $_source;

/**
 * Header of the source.
 *
 * @var array<string, int>
 */
    private array $_header = [];

/**
 * Leaf directories already read, by offset.
 *
 * @var array<int, array>
 */
    private array $_leaves = [];

/**
 * Constructor.
 *
 * @param \App\Core\Streets\Map\PmtilesSource $source Source.
 */
    public function __construct(PmtilesSource $source) {
        $this->_source = $source;
    }

/**
 * Writes the extract.
 *
 * @param string $target Path of the new file.
 * @param array{0: float, 1: float, 2: float, 3: float} $bounds West, south, east, north.
 * @param int $minZoom First zoom.
 * @param int $maxZoom Last zoom (at most the source's).
 * @return array{tiles: int, contents: int, bytes: int, min_zoom: int, max_zoom: int, tile_compression: int, tile_type: int, last_zoom_tiles: array<int, array{x: int, y: int, bytes: string}>} What was written, and the tiles of the last zoom as in the source (compressed as tile_compression).
 * @throws \RuntimeException The source cannot be read, or the area has no tiles.
 */
    public function extract(string $target, array $bounds, int $minZoom, int $maxZoom): array {
        $this->_header = Pmtiles::decodeHeader($this->_source->read(0, Pmtiles::HEADER_BYTES));
        $root = Pmtiles::decodeDirectory(Pmtiles::decompress(
            $this->_source->read($this->_header['root_offset'], $this->_header['root_length']),
            $this->_header['internal_compression']
        ));
        $maxZoom = min($maxZoom, $this->_header['max_zoom']);
        $minZoom = max($minZoom, $this->_header['min_zoom']);
        if ($minZoom > $maxZoom) {
            throw new RuntimeException('No zoom of the source in the range asked.');
        }

        // The tile of each id inside the area, in the source.
        $located = [];
        $tiles = $this->_tileIds($bounds, $minZoom, $maxZoom);
        foreach (array_keys($tiles) as $tileId) {
            $entry = $this->_find($root, $tileId, 0);
            if ($entry !== null) {
                $located[$tileId] = $entry;
            }
        }
        if ($located === []) {
            throw new RuntimeException('The source has no tiles in this area.');
        }
        ksort($located);
        $contents = $this->_readContents($located);

        // The tiles of the last zoom, for whoever reads their content (the streets).
        $lastZoomTiles = [];
        foreach ($located as $tileId => $sourceRange) {
            if ($tiles[$tileId][0] === $maxZoom) {
                $lastZoomTiles[] = ['x' => $tiles[$tileId][1], 'y' => $tiles[$tileId][2], 'bytes' => $contents[$sourceRange[0]]];
            }
        }

        // Data in tile id order; a content repeated in the source is written once.
        $data = '';
        $written = [];
        $entries = [];
        foreach ($located as $tileId => $sourceRange) {
            $key = md5($contents[$sourceRange[0]]);
            if (!isset($written[$key])) {
                $written[$key] = [strlen($data), strlen($contents[$sourceRange[0]])];
                $data .= $contents[$sourceRange[0]];
            }
            [$offset, $length] = $written[$key];
            $last = count($entries) - 1;
            if ($last >= 0 && $entries[$last]['offset'] === $offset && $entries[$last]['tile_id'] + $entries[$last]['run_length'] === $tileId) {
                $entries[$last]['run_length']++;
                continue;
            }
            $entries[] = ['tile_id' => $tileId, 'offset' => $offset, 'length' => $length, 'run_length' => 1];
        }

        $rootBytes = gzencode(Pmtiles::encodeDirectory($entries), 9);
        if (Pmtiles::HEADER_BYTES + strlen($rootBytes) > Pmtiles::ROOT_BYTES) {
            throw new RuntimeException('The area is too large for a single directory: use a smaller area or fewer zooms.');
        }
        $metadata = gzencode($this->_metadata(), 9);
        $rootOffset = Pmtiles::HEADER_BYTES;
        $metadataOffset = $rootOffset + strlen($rootBytes);
        $dataOffset = $metadataOffset + strlen($metadata);
        $header = [
            'root_offset' => $rootOffset,
            'root_length' => strlen($rootBytes),
            'metadata_offset' => $metadataOffset,
            'metadata_length' => strlen($metadata),
            'leaf_offset' => $dataOffset,
            'leaf_length' => 0,
            'data_offset' => $dataOffset,
            'data_length' => strlen($data),
            'addressed_tiles' => count($located),
            'tile_entries' => count($entries),
            'tile_contents' => count($written),
            'clustered' => 1,
            'internal_compression' => Pmtiles::COMPRESSION_GZIP,
            'tile_compression' => $this->_header['tile_compression'],
            'tile_type' => $this->_header['tile_type'],
            'min_zoom' => $minZoom,
            'max_zoom' => $maxZoom,
            'min_lon_e7' => (int)round($bounds[0] * 1e7),
            'min_lat_e7' => (int)round($bounds[1] * 1e7),
            'max_lon_e7' => (int)round($bounds[2] * 1e7),
            'max_lat_e7' => (int)round($bounds[3] * 1e7),
            'center_zoom' => max($minZoom, min($maxZoom, 13)),
            'center_lon_e7' => (int)round(($bounds[0] + $bounds[2]) / 2 * 1e7),
            'center_lat_e7' => (int)round(($bounds[1] + $bounds[3]) / 2 * 1e7),
        ];
        $file = Pmtiles::encodeHeader($header) . $rootBytes . $metadata . $data;
        if (file_put_contents($target, $file) !== strlen($file)) {
            throw new RuntimeException(sprintf('Cannot write %s.', $target));
        }

        return [
            'tiles' => count($located),
            'contents' => count($written),
            'bytes' => strlen($file),
            'min_zoom' => $minZoom,
            'max_zoom' => $maxZoom,
            'tile_compression' => $this->_header['tile_compression'],
            'tile_type' => $this->_header['tile_type'],
            'last_zoom_tiles' => $lastZoomTiles,
        ];
    }

/**
 * Ids of the tiles that cover the area, zoom by zoom.
 *
 * @param array{0: float, 1: float, 2: float, 3: float} $bounds West, south, east, north.
 * @param int $minZoom First zoom.
 * @param int $maxZoom Last zoom.
 * @return array<int, array{0: int, 1: int, 2: int}> Zoom, column and row by tile id.
 */
    private function _tileIds(array $bounds, int $minZoom, int $maxZoom): array {
        $ids = [];
        for ($zoom = $minZoom; $zoom <= $maxZoom; $zoom++) {
            [$west, $north] = Pmtiles::tileAt($bounds[0], $bounds[3], $zoom);
            [$east, $south] = Pmtiles::tileAt($bounds[2], $bounds[1], $zoom);
            for ($x = $west; $x <= $east; $x++) {
                for ($y = $north; $y <= $south; $y++) {
                    $ids[Pmtiles::tileId($zoom, $x, $y)] = [$zoom, $x, $y];
                }
            }
        }

        return $ids;
    }

/**
 * Bytes of a tile in the source (absolute offset and length), following the
 * leaf directories.
 *
 * @param array $directory Directory.
 * @param int $tileId Tile id.
 * @param int $depth Leaf depth.
 * @return array{0: int, 1: int}|null
 * @throws \RuntimeException Leaf directories nested too deep.
 */
    private function _find(array $directory, int $tileId, int $depth): ?array {
        $entry = Pmtiles::findEntry($directory, $tileId);
        if ($entry === null) {
            return null;
        }
        if ($entry['run_length'] > 0) {
            return [$this->_header['data_offset'] + $entry['offset'], $entry['length']];
        }
        if ($depth > 3) {
            throw new RuntimeException('PMTiles leaf directories nested too deep.');
        }
        $offset = $this->_header['leaf_offset'] + $entry['offset'];
        if (!isset($this->_leaves[$offset])) {
            $this->_leaves[$offset] = Pmtiles::decodeDirectory(Pmtiles::decompress(
                $this->_source->read($offset, $entry['length']),
                $this->_header['internal_compression']
            ));
        }

        return $this->_find($this->_leaves[$offset], $tileId, $depth + 1);
    }

/**
 * Reads the contents of the tiles, joining the reads of nearby bytes.
 *
 * @param array<int, array{0: int, 1: int}> $located Bytes of each tile.
 * @return array<int, string> Content by source offset.
 */
    private function _readContents(array $located): array {
        $ranges = [];
        foreach ($located as $range) {
            $ranges[$range[0]] = $range[1];
        }
        ksort($ranges);

        $contents = [];
        $batch = [];
        $flush = function () use (&$batch, &$contents): void {
            if ($batch === []) {
                return;
            }
            $start = array_key_first($batch);
            $end = 0;
            foreach ($batch as $offset => $length) {
                $end = max($end, $offset + $length);
            }
            $bytes = $this->_source->read($start, $end - $start);
            foreach ($batch as $offset => $length) {
                $contents[$offset] = substr($bytes, $offset - $start, $length);
            }
            $batch = [];
        };
        foreach ($ranges as $offset => $length) {
            if ($batch !== []) {
                $start = array_key_first($batch);
                $lastOffset = array_key_last($batch);
                $end = $lastOffset + $batch[$lastOffset];
                if ($offset - $end > self::MERGE_GAP_BYTES || $offset + $length - $start > self::MAX_READ_BYTES) {
                    $flush();
                }
            }
            $batch[$offset] = $length;
        }
        $flush();

        return $contents;
    }

/**
 * Metadata of the source (JSON: the layers of the tiles, the attribution).
 *
 * @return string
 */
    private function _metadata(): string {
        if ($this->_header['metadata_length'] === 0) {
            return '{}';
        }

        return Pmtiles::decompress(
            $this->_source->read($this->_header['metadata_offset'], $this->_header['metadata_length']),
            $this->_header['internal_compression']
        );
    }

}
