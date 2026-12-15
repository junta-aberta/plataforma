<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Weather;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Weather\Service\LocalWeather;
use Weather\Service\WeatherPage;

/**
 * What /tempo shows: one sky (one icon) per day, decided by IPMA's weather
 * type alone and never by the probability of rain; the period of a warning
 * in words, with what to do; the fire danger and what it means for burning;
 * the line under the title.
 */
class WeatherPageTest extends TestCase {

/**
 * Every weather type of IPMA, and an unknown one, gives exactly one sky, with
 * its icon; the probability of rain never changes it.
 *
 * @return void
 */
    public function testEveryDayHasExactlyOneSky(): void {
        $icons = (string)file_get_contents(dirname(__DIR__, 3) . DS . 'templates' . DS . 'http' . DS . 'shared' . DS . '_icon.tpl');
        foreach (array_merge(array_keys(LocalWeather::WEATHER_TYPES), [0, -99, 99]) as $type) {
            $sky = LocalWeather::sky($type);
            $this->assertIsString($sky);
            $this->assertStringContainsString("\$name === 'sky-" . $sky . "'", $icons, 'The icon of ' . $sky);
        }
        $now = self::_at('2026-12-13 10:00');
        $days = WeatherPage::days([
            ['date' => '2026-12-13', 'min' => 4, 'max' => 15, 'type' => 2, 'sky' => 'partly_cloudy', 'description' => 'Céu pouco nublado', 'rain' => 0, 'wind_class' => 1],
            ['date' => '2026-12-14', 'min' => 4, 'max' => 15, 'type' => 2, 'sky' => 'partly_cloudy', 'description' => 'Céu pouco nublado', 'rain' => 96, 'wind_class' => 1],
            ['date' => '2026-12-15', 'min' => 3, 'max' => 11, 'type' => 9, 'description' => 'Chuva', 'rain' => 10, 'wind_class' => 3],
        ], $now);
        $this->assertSame(['partly_cloudy', 'partly_cloudy', 'rain'], array_column($days, 'sky'), 'The rain is a field of its own.');
        $this->assertSame([null, 96, null], array_column($days, 'rain'), 'Only from 20 %.');
        $this->assertSame(['Hoje', 'Amanhã', 'Terça'], array_column($days, 'name'));
        $this->assertSame(['dom., 13 dez.', 'seg., 14 dez.', '15 dez.'], array_column($days, 'date_label'));
        $this->assertSame(['Pouco nublado', 'Pouco nublado', 'Chuva'], array_column($days, 'sky_label'));
        $this->assertSame([null, null, 'Vento forte'], array_column($days, 'wind'));
        $this->assertSame([true, false, false], array_column($days, 'today'));
    }

/**
 * A warning in words: the level, when (relative to today) and what to do.
 *
 * @return void
 */
    public function testWarning(): void {
        $now = self::_at('2026-12-13 10:00');
        $warning = WeatherPage::warning(['type' => 'Precipitação', 'level' => 'orange', 'label' => 'Laranja', 'starts_at' => '2026-12-13 15:00:00', 'ends_at' => '2026-12-14 06:00:00', 'text' => 'Chuva forte.'], 0, $now);
        $this->assertSame('Aviso laranja', $warning['label']);
        $this->assertSame('De hoje, domingo, às 15h00 até amanhã, segunda-feira, às 6h00.', $warning['when']);
        $this->assertCount(2, $warning['advice']);
        $this->assertSame('Em vigor até quarta-feira, 16 de dezembro, às 9h00.', WeatherPage::period('2026-12-13 08:00:00', '2026-12-16 09:00:00', $now));
        $this->assertSame('Amanhã, segunda-feira, das 9h00 às 15h00.', WeatherPage::period('2026-12-14 09:00:00', '2026-12-14 15:00:00', $now));
        $this->assertSame('Hoje, domingo, das 15h00 às 18h00.', WeatherPage::period('2026-12-13 15:00:00', '2026-12-13 18:00:00', $now));
        $this->assertSame([], WeatherPage::warning(['type' => 'Outro', 'level' => 'yellow', 'label' => 'Amarelo', 'starts_at' => '', 'ends_at' => '2026-12-14 06:00:00', 'text' => ''], 1, $now)['advice']);
    }

/**
 * The fire danger: what it means for burning today (and tomorrow, when it
 * gets worse), and after the forecast only when reduced on both days in the
 * wet months.
 *
 * @return void
 */
    public function testFire(): void {
        $reduced = ['level' => 1, 'label' => 'Reduzido'];
        $veryHigh = ['level' => 4, 'label' => 'Muito elevado'];
        $fire = WeatherPage::fire($reduced, $reduced, self::_at('2026-12-13 10:00'));
        $this->assertTrue($fire['after_forecast']);
        $this->assertSame('Hoje o perigo é reduzido. Uma queima de sobrantes agrícolas ou florestais tem de ser registada antes de se fazer, na plataforma do ICNF. Entre 1 de junho e 31 de outubro, ou com o tempo desfavorável, precisa da autorização da câmara municipal. Em caso de dúvida, contacte a junta.', $fire['text']);
        $this->assertStringContainsString('na plataforma do ICNF ou através da junta.', WeatherPage::fire($reduced, $reduced, self::_at('2026-12-13 10:00'), true)['text'], 'When the junta registers them.');
        $this->assertSame([true, false, false, false, false], array_column($fire['days'][0]['scale'], 'current'));
        $this->assertFalse(WeatherPage::fire($reduced, $reduced, self::_at('2026-07-13 10:00'))['after_forecast'], 'In the summer it stays before.');

        $fire = WeatherPage::fire($reduced, $veryHigh, self::_at('2026-12-13 10:00'));
        $this->assertFalse($fire['after_forecast']);
        $this->assertStringEndsWith('Amanhã o perigo é muito elevado: não é permitido fazer queimas nem queimadas.', $fire['text']);
        $fire = WeatherPage::fire($veryHigh, null, self::_at('2026-08-13 10:00'));
        $this->assertSame('Hoje o perigo é muito elevado: não é permitido fazer queimas nem queimadas.', $fire['text']);
        $this->assertTrue($fire['burning_forbidden']);
        $this->assertNull(WeatherPage::fire(null, null, self::_at('2026-08-13 10:00')));
    }

/**
 * The line under the title says where the data is from and when it was
 * measured, or that the station has nothing recent; the temperature is
 * rounded, with the wind and the humidity.
 *
 * @return void
 */
    public function testIntroAndNow(): void {
        $now = self::_at('2026-12-13 18:20');
        $weather = [
            'area' => 'distrito de Braga',
            'point' => [41.44, -8.29],
            'current' => ['temperature' => 10.4, 'station' => 'Guimarães', 'observed_at' => '2026-12-13 18:00:00', 'km' => 3.0, 'humidity' => 81, 'wind_kmh' => 8, 'wind_direction' => 'noroeste'],
            'forecast' => [['date' => '2026-12-13', 'min' => 4, 'max' => 16, 'type' => 1, 'sky' => 'clear', 'description' => 'Céu limpo', 'rain' => 0, 'wind_class' => 1]],
            'warnings' => [],
            'fire' => null,
            'fire_tomorrow' => null,
        ];
        $page = WeatherPage::build($weather, 'Vale Exemplo', $now);
        $this->assertSame('Vale Exemplo · dados do IPMA, estação de Guimarães, atualizados às 18h00.', $page['intro']);
        $this->assertSame(10, $page['now']['temperature']);
        $this->assertSame('8 km/h de noroeste', $page['now']['wind']);
        $this->assertSame(81, $page['now']['humidity']);
        $this->assertSame('Céu limpo', $page['now']['sky_label']);
        $this->assertSame('domingo', $page['today']['weekday']);
        $this->assertMatchesRegularExpression('/^[78]h\d\d$/', (string)$page['today']['sunrise']);
        $this->assertMatchesRegularExpression('/^17h\d\d$/', (string)$page['today']['sunset']);

        $page = WeatherPage::build(['current' => null] + $weather, 'Vale Exemplo', $now);
        $this->assertSame('Vale Exemplo · dados do IPMA; sem dados recentes da estação.', $page['intro']);
        $this->assertNull($page['now']['temperature']);
    }

/**
 * A moment in Lisbon.
 *
 * @param string $time Y-m-d H:i.
 * @return \DateTimeImmutable
 */
    private static function _at(string $time): DateTimeImmutable {
        return new DateTimeImmutable($time, new DateTimeZone('Europe/Lisbon'));
    }

}
