<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Weather;

use DateTimeImmutable;
use DateTimeZone;
use Domain\Weather\Service\IpmaClient;
use Domain\Weather\Service\LocalWeather;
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

        // The forecast from today on.
        $this->assertSame(['2026-12-04', '2026-12-05'], array_column($weather['forecast'], 'date'));
        $this->assertSame(['min' => 3, 'max' => 17, 'description' => 'Céu pouco nublado'], array_intersect_key($weather['forecast'][0], ['min' => 1, 'max' => 1, 'description' => 1]));
        $this->assertSame(85, $weather['forecast'][1]['rain']);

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
 * A client reading the fixtures (or answering nothing).
 *
 * @param bool $answers Whether IPMA answers.
 * @return \Domain\Weather\Service\IpmaClient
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
