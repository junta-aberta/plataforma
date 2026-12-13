<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Weather;

use DateTimeImmutable;
use DateTimeZone;
use Weather\Service\IpmaClient;
use Weather\Service\LocalWeather;
use PHPUnit\Framework\TestCase;

/**
 * The weather of a concelho from IPMA's open data (fixtures with the shape of
 * the real answers): the district's forecast location, the warnings of its
 * area still in force (the orange and red ones apart, for the alert band),
 * the fire danger of the concelho, and nothing when IPMA does not answer.
 */
class LocalWeatherTest extends TestCase {

/**
 * Weather of a concelho of the district of Braga, at noon of 4 December.
 *
 * @return void
 */
    public function testBuildsTheWeatherOfTheConcelho(): void {
        $weather = (new LocalWeather($this->_client()))->build('0308', new DateTimeImmutable('2026-12-04 12:30:00', new DateTimeZone('Europe/Lisbon')));
        $this->assertNotNull($weather);
        $this->assertSame('Braga', $weather['place']);
        // The warnings are by district (IPMA's idAreaAviso), whatever the forecast location.
        $this->assertSame('distrito de Braga', $weather['area']);

        // The forecast from today on.
        $this->assertSame(['2026-12-04', '2026-12-05'], array_column($weather['forecast'], 'date'));
        $this->assertSame(['min' => 3, 'max' => 17, 'description' => 'Céu pouco nublado'], array_intersect_key($weather['forecast'][0], ['min' => 1, 'max' => 1, 'description' => 1]));
        $this->assertSame(85, $weather['forecast'][1]['rain']);
        $this->assertSame(['partly_cloudy', 'rain'], array_column($weather['forecast'], 'sky'));

        // Only the warnings of the area still in force, the most serious first;
        // green is no warning.
        $this->assertSame(['Vento', 'Nevoeiro'], array_column($weather['warnings'], 'type'));
        $this->assertSame('2026-12-05 06:00:00', $weather['warnings'][0]['starts_at']);
        $this->assertSame(['Vento'], array_column($weather['alerts'], 'type'));

        $this->assertSame(['level' => 4, 'label' => 'Muito elevado', 'date' => '2026-12-04', 'burning_forbidden' => true], $weather['fire']);
        $this->assertFalse($weather['fire_tomorrow']['burning_forbidden']);
    }

/**
 * A concelho without its own location uses the district's; without any
 * answer from IPMA there is nothing.
 *
 * @return void
 */
    public function testFallbacks(): void {
        $weather = (new LocalWeather($this->_client()))->build('0101', new DateTimeImmutable('2026-12-04 12:30:00', new DateTimeZone('Europe/Lisbon')));
        $this->assertSame('Aveiro', $weather['place']);
        $this->assertSame([], $weather['forecast']);
        $this->assertSame(['Precipitação'], array_column($weather['alerts'], 'type'));
        $this->assertNull($weather['fire']);

        $this->assertNull((new LocalWeather($this->_client(false)))->build('0308'));
    }

/**
 * The temperature now: the nearest station with a recent measurement (one
 * without the temperature, -99, or with an old one is skipped; of the same
 * station, the latest hour), never one too far; from the freguesia's point
 * or, without it, IPMA's forecast location. The bar shows it with today's sky.
 *
 * @return void
 */
    public function testTemperatureNow(): void {
        $now = new DateTimeImmutable('2026-12-04 12:30:00', new DateTimeZone('Europe/Lisbon'));
        $weather = (new LocalWeather($this->_client()))->build('0308', $now, [41.44, -8.29]);
        $this->assertSame('Estação próxima', $weather['current']['station']);
        $this->assertSame(10.7, $weather['current']['temperature']);
        $this->assertSame('2026-12-04 11:00:00', $weather['current']['observed_at']);

        // From Braga's forecast location (no point of the freguesia).
        $weather = (new LocalWeather($this->_client()))->build('0308', $now);
        $this->assertSame('Estação próxima', $weather['current']['station']);

        // Nothing near enough.
        $features = json_decode((string)file_get_contents(dirname(__DIR__, 2) . DS . 'fixtures' . DS . 'ipma' . DS . 'obs-surface.geojson'), true)['features'];
        $this->assertNull(LocalWeather::nearestObservation($features, 38.72, -9.14, $now));

        $item = LocalWeather::barItem($weather, $now);
        $this->assertSame('11°', $item['lead']);
        $this->assertSame('Temperatura agora: ', $item['sr']);
        $this->assertSame('pouco nublado', $item['text'] ?? $item['sr_text'], 'Today\'s sky beside it (only for screen readers with a warning).');
        $item = LocalWeather::barItem(['warnings' => []] + $weather, $now);
        $this->assertSame('pouco nublado', $item['text']);
        $this->assertArrayNotHasKey('alert', $item);

        // Without an observation: today's lowest and highest.
        $item = LocalWeather::barItem(['current' => null] + $weather, $now);
        $this->assertSame('3° a 17°', $item['lead']);
    }

/**
 * A client reading the fixtures (or answering nothing).
 *
 * @param bool $answers Whether IPMA answers.
 * @return \Weather\Service\IpmaClient
 */
    private function _client(bool $answers = true): IpmaClient {
        return new class ($answers) extends IpmaClient {

            /**
             * Constructor.
             *
             * @param bool $answers Whether IPMA answers.
             */
            public function __construct(private bool $answers) {
            }

            /**
             * The fixture of a URL.
             *
             * @param string $url URL.
             * @param int $timeout Seconds.
             * @return string|null
             */
            protected function fetch(string $url, int $timeout): ?string {
                if (!$this->answers) {
                    return null;
                }
                $files = [
                    '/distrits-islands.json' => 'distrits-islands.json',
                    '/forecast/meteorology/cities/daily/1030300.json' => 'forecast_1030300.json',
                    '/forecast/warnings/warnings_www.json' => 'warnings.json',
                    '/forecast/meteorology/rcm/rcm-d0.json' => 'rcm-d0.json',
                    '/forecast/meteorology/rcm/rcm-d1.json' => 'rcm-d1.json',
                    '/observation/meteorology/stations/obs-surface.geojson' => 'obs-surface.geojson',
                ];
                foreach ($files as $suffix => $file) {
                    if (str_ends_with($url, $suffix)) {
                        return (string)file_get_contents(dirname(__DIR__, 2) . DS . 'fixtures' . DS . 'ipma' . DS . $file);
                    }
                }

                return null;
            }

        };
    }

}
