<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Weather\Service;

use DateTimeImmutable;
use DateTimeZone;

/**
 * What /tempo shows, from the weather of LocalWeather::build(): the warnings
 * (one card each, the most serious first, with when in words and what to do),
 * the temperature now and today, the next days (each with exactly one sky and
 * one icon; the probability of rain is a field of its own and never changes
 * the icon) and the rural fire danger on a scale of five, with what it means
 * for burning today. Everything in words here; the template only lays it out.
 */
class WeatherPage {

/**
 * What to do, by phenomenon of IPMA's warnings (awarenessTypeName): two
 * recommendations each. «Em perigo imediato, ligue 112» and the link to the
 * Proteção Civil are on every card.
 *
 * @var array<string, array{0: string, 1: string}>
 */
    public const ADVICE = [
        'Precipitação' => ['Não atravesse zonas inundadas, a pé ou de carro.', 'Desobstrua sarjetas e algerozes junto a sua casa.'],
        'Vento' => ['Prenda ou recolha objetos soltos em varandas e quintais.', 'Afaste-se de árvores e estruturas que possam cair e não estacione debaixo delas.'],
        'Neve' => ['Evite viajar; se tiver de o fazer, leve correntes e informe-se do estado das estradas.', 'Cuidado com o gelo nos passeios e nas estradas.'],
        'Trovoada' => ['Abrigue-se num edifício ou num carro, longe de árvores isoladas e de postes.', 'Desligue da corrente os aparelhos elétricos de que não precisa.'],
        'Agitação Marítima' => ['Afaste-se da orla costeira, dos molhes e das arribas.', 'Não pesque nem pratique desportos náuticos junto à costa.'],
        'Nevoeiro' => ['Conduza devagar, com os médios ligados e mais distância do carro da frente.', 'Evite ultrapassagens.'],
        'Tempo Frio' => ['Agasalhe-se em camadas e proteja a cabeça, as mãos e os pés.', 'Areje a casa quando usar braseiras ou lareiras: o monóxido de carbono mata.'],
        'Tempo Quente' => ['Beba água com frequência, mesmo sem sede.', 'Evite o sol entre as 11h00 e as 17h00 e procure locais frescos.'],
    ];

/**
 * Recommendations of the Proteção Civil (every warning card).
 *
 * @var string
 */
    public const CIVIL_PROTECTION_URL = 'https://prociv.gov.pt';

/**
 * ICNF's platform to register a burning (queima de amontoados).
 *
 * @var string
 */
    public const ICNF_BURNING_URL = 'https://fogos.icnf.pt/queimasqueimadas';

/**
 * Probability of rain from which a day says it (below: «Sem chuva prevista»).
 *
 * @var int
 */
    public const RAIN_SHOWN_FROM = 20;

/**
 * IPMA's wind class from which a day says it (3: strong, about 36 km/h and up).
 *
 * @var int
 */
    public const WIND_SHOWN_FROM = 3;

/**
 * Months in which a reduced fire danger on both days puts the scale after the
 * forecast (the wet half of the year).
 *
 * @var array<int, int>
 */
    public const QUIET_FIRE_MONTHS = [11, 12, 1, 2, 3, 4];

    private const WEEKDAYS = [1 => 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado', 'domingo'];

    private const WEEKDAYS_SHORT = [1 => 'seg.', 'ter.', 'qua.', 'qui.', 'sex.', 'sáb.', 'dom.'];

    private const DAY_NAMES = [1 => 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo'];

    private const MONTHS = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

    private const MONTHS_SHORT = [1 => 'jan.', 'fev.', 'mar.', 'abr.', 'mai.', 'jun.', 'jul.', 'ago.', 'set.', 'out.', 'nov.', 'dez.'];

/**
 * The page.
 *
 * @param array $weather LocalWeather::build().
 * @param string $placeName Short name of the freguesia («Vale Exemplo»).
 * @param \DateTimeImmutable|null $now Now.
 * @param bool $juntaRegisters Whether the junta registers burns for people (fire()).
 * @return array{intro: string, area: string|null, warnings: array, now: array|null, today: array|null, days: array, fire: array|null, links: array<string, string>}
 */
    public static function build(array $weather, string $placeName, ?DateTimeImmutable $now = null, bool $juntaRegisters = false): array {
        $lisbon = new DateTimeZone('Europe/Lisbon');
        $now = ($now ?? new DateTimeImmutable('now'))->setTimezone($lisbon);
        $todayForecast = null;
        foreach ((array)($weather['forecast'] ?? []) as $day) {
            if ($day['date'] === $now->format('Y-m-d')) {
                $todayForecast = $day;
            }
        }
        $current = $weather['current'] ?? null;
        $observedAt = $current === null ? null : (new DateTimeImmutable((string)$current['observed_at'], new DateTimeZone('UTC')))->setTimezone($lisbon);

        $intro = trim($placeName) === '' ? 'Dados do IPMA' : trim($placeName) . ' · dados do IPMA';
        $intro .= $current === null
            ? '; sem dados recentes da estação.'
            : sprintf(', estação de %s, atualizados às %s.', $current['station'], $observedAt->format('G\hi'));

        return [
            'intro' => $intro,
            'area' => $weather['area'] ?? null,
            'warnings' => array_map(fn (array $warning, int $index) => self::warning($warning, $index, $now), array_values((array)($weather['warnings'] ?? [])), array_keys(array_values((array)($weather['warnings'] ?? [])))),
            'now' => self::_now($current, $observedAt, $todayForecast),
            'today' => self::_today($todayForecast, $weather['point'] ?? null, $now),
            'days' => self::days((array)($weather['forecast'] ?? []), $now),
            'fire' => self::fire($weather['fire'] ?? null, $weather['fire_tomorrow'] ?? null, $now, $juntaRegisters),
            'links' => ['civil_protection' => self::CIVIL_PROTECTION_URL, 'burning' => self::ICNF_BURNING_URL],
        ];
    }

/**
 * One warning card: the level (`yellow`, … for the colours; «Aviso laranja»
 * in words), the phenomenon, when in words, IPMA's text and what to do.
 *
 * @param array $warning A warning of LocalWeather::build().
 * @param int $index Position (for the ids).
 * @param \DateTimeImmutable $now Now (Lisbon).
 * @return array{id: string, level: string, label: string, title: string, when: string, text: string, advice: array<int, string>}
 */
    public static function warning(array $warning, int $index, DateTimeImmutable $now): array {
        $type = trim((string)$warning['type']);

        return [
            'id' => 'weather-warning-' . ($index + 1),
            'level' => (string)$warning['level'],
            'label' => 'Aviso ' . mb_strtolower((string)$warning['label']),
            'title' => $type,
            'when' => self::period((string)$warning['starts_at'], (string)$warning['ends_at'], $now),
            'text' => (string)$warning['text'],
            'advice' => self::ADVICE[$type] ?? [],
        ];
    }

/**
 * When a warning is in force, in words: «De hoje, domingo, às 15h00 até
 * amanhã, segunda-feira, às 6h00.»; within one day: «Amanhã, quarta-feira,
 * das 9h00 às 15h00.»; one already in force: «Em vigor até amanhã,
 * segunda-feira, às 6h00.»
 *
 * @param string $start Start (UTC).
 * @param string $end End (UTC).
 * @param \DateTimeImmutable $now Now (Lisbon).
 * @return string
 */
    public static function period(string $start, string $end, DateTimeImmutable $now): string {
        $zone = $now->getTimezone();
        $utc = new DateTimeZone('UTC');
        $endLocal = (new DateTimeImmutable($end, $utc))->setTimezone($zone);
        $startLocal = $start === '' ? null : (new DateTimeImmutable($start, $utc))->setTimezone($zone);
        if ($startLocal === null || $startLocal <= $now) {
            return 'Em vigor até ' . self::_moment($endLocal, $now) . '.';
        }

        if ($startLocal->format('Y-m-d') === $endLocal->format('Y-m-d')) {
            return self::_upperFirst(self::_day($startLocal, $now)) . ', das ' . $startLocal->format('G\hi') . ' às ' . $endLocal->format('G\hi') . '.';
        }

        return 'De ' . self::_moment($startLocal, $now) . ' até ' . self::_moment($endLocal, $now) . '.';
    }

/**
 * The first letter in capitals («amanhã» → «Amanhã»).
 *
 * @param string $text The text.
 * @return string
 */
    private static function _upperFirst(string $text): string {
        return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
    }

/**
 * The next days: «Hoje», «Amanhã», then the weekday («Terça»), each with
 * its date, its sky (one value, one icon), the highest and lowest, the rain
 * from RAIN_SHOWN_FROM % and the wind from WIND_SHOWN_FROM.
 *
 * @param array $forecast LocalWeather::build()['forecast'].
 * @param \DateTimeImmutable $now Now (Lisbon).
 * @return array<int, array{date: string, name: string, date_label: string, today: bool, sky: string, sky_label: string, max: int, min: int, rain: int|null, wind: string|null}>
 */
    public static function days(array $forecast, DateTimeImmutable $now): array {
        $today = $now->format('Y-m-d');
        $tomorrow = $now->modify('+1 day')->format('Y-m-d');
        $days = [];
        foreach ($forecast as $day) {
            $date = new DateTimeImmutable((string)$day['date'], $now->getTimezone());
            $weekday = (int)$date->format('N');
            $short = $date->format('j') . ' ' . self::MONTHS_SHORT[(int)$date->format('n')];
            $near = $day['date'] === $today || $day['date'] === $tomorrow;
            $sky = (string)($day['sky'] ?? LocalWeather::sky((int)($day['type'] ?? 0)));
            $days[] = [
                'date' => (string)$day['date'],
                'name' => $day['date'] === $today ? 'Hoje' : ($day['date'] === $tomorrow ? 'Amanhã' : self::DAY_NAMES[$weekday]),
                'date_label' => $near ? self::WEEKDAYS_SHORT[$weekday] . ', ' . $short : $short,
                'today' => $day['date'] === $today,
                'sky' => $sky,
                'sky_label' => self::skyLabel($day['description'] ?? null, $sky),
                'max' => (int)$day['max'],
                'min' => (int)$day['min'],
                'rain' => (int)$day['rain'] >= self::RAIN_SHOWN_FROM ? (int)$day['rain'] : null,
                'wind' => (int)($day['wind_class'] ?? 0) >= self::WIND_SHOWN_FROM ? ((int)$day['wind_class'] >= 4 ? 'Vento muito forte' : 'Vento forte') : null,
            ];
        }

        return $days;
    }

/**
 * The sky in words, without IPMA's «Céu» in front («Pouco nublado»), except
 * «Céu limpo».
 *
 * @param string|null $description LocalWeather::WEATHER_TYPES.
 * @param string $sky LocalWeather::SKIES.
 * @return string
 */
    public static function skyLabel(?string $description, string $sky): string {
        if ($description === null || $description === '') {
            return ['clear' => 'Céu limpo', 'partly_cloudy' => 'Pouco nublado', 'cloudy' => 'Nublado', 'showers' => 'Aguaceiros', 'rain' => 'Chuva', 'fog' => 'Nevoeiro', 'snow' => 'Neve', 'thunder' => 'Trovoada'][$sky] ?? 'Nublado';
        }
        if ($description === 'Céu limpo') {
            return $description;
        }
        $label = preg_replace('/^Céu /u', '', $description);

        return mb_strtoupper(mb_substr($label, 0, 1)) . mb_substr($label, 1);
    }

/**
 * The rural fire danger of today and tomorrow on the scale of five, what it
 * means for burning (generated from the levels) and whether it goes after
 * the forecast (reduced on both days, from November to April).
 *
 * @param array|null $today LocalWeather::build()['fire'].
 * @param array|null $tomorrow LocalWeather::build()['fire_tomorrow'].
 * @param \DateTimeImmutable $now Now (Lisbon).
 * @param bool $juntaRegisters Whether the junta registers burns for people (ActionLinks 'burn.request').
 * @return array{days: array, text: string, burning_forbidden: bool, after_forecast: bool}|null
 */
    public static function fire(?array $today, ?array $tomorrow, DateTimeImmutable $now, bool $juntaRegisters = false): ?array {
        if ($today === null && $tomorrow === null) {
            return null;
        }
        $days = [];
        foreach (['Hoje' => $today, 'Amanhã' => $tomorrow] as $label => $fire) {
            if ($fire === null) {
                continue;
            }
            $scale = [];
            foreach (LocalWeather::FIRE_LEVELS as $level => $name) {
                $scale[] = ['level' => $level, 'label' => $name, 'current' => $level === (int)$fire['level']];
            }
            $days[] = ['label' => $label, 'level' => (int)$fire['level'], 'name' => (string)$fire['label'], 'scale' => $scale];
        }
        $forbiddenToday = $today !== null && (int)$today['level'] >= LocalWeather::FIRE_BURNING_FORBIDDEN;
        $forbiddenTomorrow = $tomorrow !== null && (int)$tomorrow['level'] >= LocalWeather::FIRE_BURNING_FORBIDDEN;
        if ($forbiddenToday) {
            $text = sprintf('Hoje o perigo é %s: não é permitido fazer queimas nem queimadas.', mb_strtolower((string)$today['label']));
        } else {
            // The rules of ICNF's platform Queimas e Queimadas (manual of May 2022).
            $text = $today === null ? '' : sprintf('Hoje o perigo é %s. ', mb_strtolower((string)$today['label']));
            $text .= 'Uma queima de sobrantes agrícolas ou florestais tem de ser registada antes de se fazer, na plataforma do ICNF' . ($juntaRegisters ? ' ou através da junta' : '') . '. Entre 1 de junho e 31 de outubro, ou com o tempo desfavorável, precisa da autorização da câmara municipal.' . ($juntaRegisters ? '' : ' Em caso de dúvida, contacte a junta.');
            if ($forbiddenTomorrow) {
                $text .= sprintf(' Amanhã o perigo é %s: não é permitido fazer queimas nem queimadas.', mb_strtolower((string)$tomorrow['label']));
            }
        }
        $levels = array_column($days, 'level');

        return [
            'days' => $days,
            'text' => $text,
            'burning_forbidden' => $forbiddenToday,
            'after_forecast' => in_array((int)$now->format('n'), self::QUIET_FIRE_MONTHS, true) && $levels !== [] && max($levels) === 1,
        ];
    }

/**
 * The temperature now (rounded), the sky of today, the feeling (wind chill,
 * only when it is colder than the thermometer), the wind and the humidity.
 *
 * @param array|null $current LocalWeather::build()['current'].
 * @param \DateTimeImmutable|null $observedAt When it was measured (Lisbon).
 * @param array|null $today Today's forecast.
 * @return array|null Null without an observation nor a forecast for today.
 */
    private static function _now(?array $current, ?DateTimeImmutable $observedAt, ?array $today): ?array {
        if ($current === null && $today === null) {
            return null;
        }
        $sky = $today === null ? LocalWeather::SKY_UNKNOWN : (string)($today['sky'] ?? LocalWeather::sky((int)($today['type'] ?? 0)));
        $now = ['sky' => $sky, 'sky_label' => self::skyLabel($today['description'] ?? null, $sky), 'temperature' => null, 'feels' => null, 'wind' => null, 'humidity' => null, 'observed' => null, 'observed_iso' => null, 'station' => null];
        if ($current === null) {
            return $now;
        }
        $temperature = (float)$current['temperature'];
        $wind = $current['wind_kmh'] ?? null;
        $feels = null;
        if ($wind !== null && $temperature <= 10 && $wind > 4.8) {
            $chill = 13.12 + 0.6215 * $temperature - 11.37 * $wind ** 0.16 + 0.3965 * $temperature * $wind ** 0.16;
            $feels = (int)round($chill) < (int)round($temperature) ? (int)round($chill) : null;
        }
        if ($wind === null) {
            $windText = null;
        } elseif ($wind < 2) {
            $windText = 'Sem vento';
        } else {
            $windText = $wind . ' km/h' . (($current['wind_direction'] ?? null) === null ? '' : ' de ' . $current['wind_direction']);
        }

        return [
            'temperature' => (int)round($temperature),
            'feels' => $feels,
            'wind' => $windText,
            'humidity' => $current['humidity'] ?? null,
            'observed' => $observedAt?->format('G\hi'),
            'observed_iso' => $observedAt?->format('c'),
            'station' => (string)$current['station'],
        ] + $now;
    }

/**
 * Today: the weekday, the lowest and highest, the rain and the sun (rise and
 * set, calculated for the freguesia's point).
 *
 * @param array|null $today Today's forecast.
 * @param array|null $point Latitude and longitude.
 * @param \DateTimeImmutable $now Now (Lisbon).
 * @return array|null
 */
    private static function _today(?array $today, ?array $point, DateTimeImmutable $now): ?array {
        if ($today === null) {
            return null;
        }
        $sunrise = null;
        $sunset = null;
        if (is_array($point) && count($point) === 2) {
            $sun = date_sun_info($now->setTime(12, 0)->getTimestamp(), (float)$point[0], (float)$point[1]);
            if (is_int($sun['sunrise'] ?? null) && is_int($sun['sunset'] ?? null)) {
                $sunrise = (new DateTimeImmutable('@' . $sun['sunrise']))->setTimezone($now->getTimezone())->format('G\hi');
                $sunset = (new DateTimeImmutable('@' . $sun['sunset']))->setTimezone($now->getTimezone())->format('G\hi');
            }
        }

        return [
            'weekday' => self::WEEKDAYS[(int)$now->format('N')],
            'min' => (int)$today['min'],
            'max' => (int)$today['max'],
            'rain' => (int)$today['rain'],
            'sunrise' => $sunrise,
            'sunset' => $sunset,
        ];
    }

/**
 * A moment in words, relative to today: «hoje, domingo, às 15h00», «amanhã,
 * segunda-feira, às 6h00», «quarta-feira, 16 de dezembro, às 9h00».
 *
 * @param \DateTimeImmutable $moment Moment (Lisbon).
 * @param \DateTimeImmutable $now Now (Lisbon).
 * @return string
 */
    private static function _moment(DateTimeImmutable $moment, DateTimeImmutable $now): string {
        return self::_day($moment, $now) . ', às ' . $moment->format('G\hi');
    }

/**
 * The day of a moment, relative to now: «hoje, domingo», «amanhã,
 * segunda-feira», «quarta-feira, 16 de dezembro».
 *
 * @param \DateTimeImmutable $moment The moment (Lisbon).
 * @param \DateTimeImmutable $now Now (Lisbon).
 * @return string
 */
    private static function _day(DateTimeImmutable $moment, DateTimeImmutable $now): string {
        $days = (int)$now->setTime(0, 0)->diff($moment->setTime(0, 0))->format('%r%a');
        $weekday = self::WEEKDAYS[(int)$moment->format('N')];
        if ($days === 0) {
            return 'hoje, ' . $weekday;
        }
        if ($days === 1) {
            return 'amanhã, ' . $weekday;
        }

        return $weekday . ', ' . $moment->format('j') . ' de ' . self::MONTHS[(int)$moment->format('n')];
    }

}
