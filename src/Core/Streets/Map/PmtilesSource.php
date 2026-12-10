<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Streets\Map;

use RuntimeException;

/**
 * Bytes of a PMTiles file: a local file, or a URL read with HTTP ranges (the
 * Protomaps builds of the whole world, from which a freguesia's extract is
 * made, are over 100 GB).
 */
class PmtilesSource {

/**
 * Local path or URL.
 *
 * @var string
 */
    private string $_location;

/**
 * Seconds for each HTTP request.
 *
 * @var int
 */
    private int $_timeout;

/**
 * Number of reads done (for the command's summary).
 *
 * @var int
 */
    private int $_reads = 0;

/**
 * Constructor.
 *
 * @param string $location Local path or http(s) URL.
 * @param int $timeout Seconds for each HTTP request.
 */
    public function __construct(string $location, int $timeout = 120) {
        $this->_location = $location;
        $this->_timeout = $timeout;
    }

/**
 * Whether the location is a URL.
 *
 * @return bool
 */
    public function isRemote(): bool {
        return preg_match('#^https?://#i', $this->_location) === 1;
    }

/**
 * Local path or URL.
 *
 * @return string
 */
    public function location(): string {
        return $this->_location;
    }

/**
 * Number of reads done.
 *
 * @return int
 */
    public function reads(): int {
        return $this->_reads;
    }

/**
 * Whether the source exists (a 2xx answer to the first bytes).
 *
 * @return bool
 */
    public function exists(): bool {
        if (!$this->isRemote()) {
            return is_file($this->_location);
        }
        try {
            return strlen($this->read(0, Pmtiles::HEADER_BYTES)) === Pmtiles::HEADER_BYTES;
        } catch (RuntimeException) {
            return false;
        }
    }

/**
 * Reads bytes.
 *
 * @param int $offset First byte.
 * @param int $length Number of bytes.
 * @return string
 * @throws \RuntimeException The read failed.
 */
    public function read(int $offset, int $length): string {
        $this->_reads++;
        if ($length <= 0) {
            return '';
        }
        if (!$this->isRemote()) {
            $handle = @fopen($this->_location, 'rb');
            if ($handle === false) {
                throw new RuntimeException(sprintf('Cannot open %s.', $this->_location));
            }
            fseek($handle, $offset);
            $bytes = (string)fread($handle, $length);
            fclose($handle);

            return $bytes;
        }

        return $this->fetchRange($offset, $offset + $length - 1);
    }

/**
 * HTTP GET of a range of bytes (overridden in the tests).
 *
 * @param int $first First byte.
 * @param int $last Last byte (included).
 * @return string
 * @throws \RuntimeException Not a 206 answer with the bytes asked.
 */
    protected function fetchRange(int $first, int $last): string {
        $curl = curl_init($this->_location);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => $this->_timeout,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_RANGE => $first . '-' . $last,
            CURLOPT_USERAGENT => 'JuntaAberta',
        ]);
        $body = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);
        if (!is_string($body) || $status !== 206 || strlen($body) !== $last - $first + 1) {
            throw new RuntimeException(sprintf('Range %d-%d of %s: HTTP %d %s', $first, $last, $this->_location, $status, $error));
        }

        return $body;
    }

}
