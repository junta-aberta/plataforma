<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Hours;

use App\Core\Hours\HoursInput;
use App\Core\Hours\OpeningHours;
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeImmutable;
use DateTimeZone;
use TestCase\DatabaseTestCase;

/**
 * Opening hours: the week in lines, open now and the next opening, the
 * holidays (closed unless a special day opens them), the special days, and
 * the checks of the management forms.
 */
class OpeningHoursTest extends DatabaseTestCase {

/**
 * Tenant of the test (no Calendas key in the tests: the holidays are computed).
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * A tenant without a municipal holiday.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('horario');
    }

/**
 * Consecutive equal days together; a stored week is normalized (sorted, the
 * invalid ranges left out).
 *
 * @return void
 */
    public function testSummary(): void {
        $hours = new OpeningHours(OpeningHours::JUNTA, json_encode(self::_week() + [6 => [['09:00', '12:00'], ['bad', '13:00'], ['15:00', '14:00']]]));

        $this->assertSame([
            ['days' => 'Segunda a sexta', 'hours' => '9h00–12h30 e 14h00–17h30', 'closed' => false],
            ['days' => 'Sábado', 'hours' => '9h00–12h00', 'closed' => false],
            ['days' => 'Domingo', 'hours' => 'Encerrado', 'closed' => true],
        ], $hours->summary());
        $this->assertSame('Sábado e domingo', OpeningHours::daysLabel(6, 7));
        $this->assertSame('Terça a quinta', OpeningHours::daysLabel(2, 4));
        $this->assertFalse((new OpeningHours(OpeningHours::JUNTA, null))->isSet());
        $this->assertSame('{"1":[["09:00","12:30"],["14:00","17:30"]],"2"', substr($hours->weekJson(), 0, 46));
    }

/**
 * Open now until the end of the period; closed: when it opens next (today,
 * tomorrow, a day of the week).
 *
 * @return void
 */
    public function testStatus(): void {
        $this->withTenant($this->_tenant, function () {
            $hours = new OpeningHours(OpeningHours::JUNTA, self::_week());

            // Wednesday, 13 January 2027.
            $this->assertSame('Aberto agora, fecha às 12h30.', $hours->display(14, self::_at('2027-01-13 10:00'))['status']);
            $this->assertSame('Fechado agora. Abre hoje às 14h00.', $hours->display(14, self::_at('2027-01-13 13:00'))['status']);
            $this->assertSame('Fechado agora. Abre amanhã às 9h00.', $hours->display(14, self::_at('2027-01-13 18:00'))['status']);
            // Saturday: closed all weekend, opens on Monday.
            $this->assertSame('Fechado agora. Abre segunda-feira às 9h00.', $hours->display(14, self::_at('2027-01-16 10:00'))['status']);

            // The short form of the header.
            $this->assertSame('Aberto até às 12h30', $hours->display(14, self::_at('2027-01-13 10:00'))['short']);
            $this->assertSame('Fechado · abre hoje às 14h00', $hours->display(14, self::_at('2027-01-13 13:00'))['short']);
            $this->assertSame('Fechado · abre segunda-feira às 9h00', $hours->display(14, self::_at('2027-01-16 10:00'))['short']);
            $this->assertSame('Encerrado hoje (Imaculada Conceição) · abre amanhã às 9h00', $hours->display(14, self::_at('2027-12-08 10:00'))['short']);

            // The junta's footer says it in the words of the bar «agora»: the same now().
            $saturday = self::_at('2027-01-16 10:00');
            $this->assertSame($hours->now($saturday), $hours->display(14, $saturday)['now']);
            $this->assertSame(['state' => 'closed_today', 'word' => 'encerrada hoje', 'detail' => 'reabre segunda-feira às 9h00'], $hours->display(14, $saturday)['now']);
        });
    }

/**
 * The state of the bar «agora»: open until; closed, opening or reopening
 * later today or on another day; closed all day (a weekend, a holiday).
 *
 * @return void
 */
    public function testNow(): void {
        $this->withTenant($this->_tenant, function () {
            $hours = new OpeningHours(OpeningHours::JUNTA, self::_week());

            // Wednesday, 13 January 2027.
            $this->assertSame(['state' => 'open', 'word' => 'aberta', 'detail' => 'fecha às 12h30'], $hours->now(self::_at('2027-01-13 10:00')));
            $this->assertSame(['state' => 'closed', 'word' => 'fechada', 'detail' => 'abre às 9h00'], $hours->now(self::_at('2027-01-13 08:00')));
            $this->assertSame(['state' => 'closed', 'word' => 'fechada', 'detail' => 'reabre às 14h00'], $hours->now(self::_at('2027-01-13 13:00')));
            $this->assertSame(['state' => 'closed', 'word' => 'fechada', 'detail' => 'abre amanhã às 9h00'], $hours->now(self::_at('2027-01-13 18:00')));
            // Saturday, and a holiday on a Wednesday.
            $this->assertSame(['state' => 'closed_today', 'word' => 'encerrada hoje', 'detail' => 'reabre segunda-feira às 9h00'], $hours->now(self::_at('2027-01-16 10:00')));
            $this->assertSame(['state' => 'closed_today', 'word' => 'encerrada hoje', 'detail' => 'reabre amanhã às 9h00'], $hours->now(self::_at('2027-12-08 10:00')));

            $this->assertNull((new OpeningHours(OpeningHours::JUNTA, []))->now(self::_at('2027-01-13 10:00')), 'Without hours, nothing.');
        });
    }

/**
 * A holiday closes an open day (and shows among the days with other hours); a
 * special day replaces both the week and the holiday; it is saved once per date.
 *
 * @return void
 */
    public function testHolidaysAndSpecialDays(): void {
        $this->withTenant($this->_tenant, function () {
            $hours = new OpeningHours(OpeningHours::JUNTA, self::_week());

            // Wednesday, 8 December 2027: Imaculada Conceição.
            $display = $hours->display(3, self::_at('2027-12-08 10:00'));
            $this->assertSame('Encerrado hoje (Imaculada Conceição). Abre amanhã às 9h00.', $display['status']);
            $this->assertSame([['date' => '2027-12-08', 'when' => 'quarta-feira, 8 de dezembro', 'label' => 'Imaculada Conceição', 'hours' => 'Encerrado', 'today' => true]], $display['exceptions']);

            // Open in the morning of the holiday; closed the day after.
            $this->assertTrue($hours->saveSpecialDay('2027-12-08', 'Aberto de manhã', [['09:00', '12:00']]));
            $this->assertTrue($hours->saveSpecialDay('2027-12-09', 'Formação', []));
            $this->assertTrue($hours->saveSpecialDay('2027-12-09', 'Formação do pessoal', []));
            $this->assertCount(2, $hours->specialDays('2027-12-01'));
            $display = $hours->display(3, self::_at('2027-12-08 10:00'));
            $this->assertSame('Aberto agora, fecha às 12h00.', $display['status']);
            $this->assertSame(['Aberto de manhã', 'Formação do pessoal'], array_column($display['exceptions'], 'label'));
            $this->assertSame(['9h00–12h00', 'Encerrado'], array_column($display['exceptions'], 'hours'));
            $holidays = $hours->holidaysAhead('2027-12-01', 31);
            $this->assertSame(['2027-12-01', '2027-12-08', '2027-12-25'], array_column($holidays, 'date'));
            $this->assertTrue($holidays[1]['special']);

            // Another schedule does not see them; a deleted owner takes its days with it.
            $cemetery = new OpeningHours(OpeningHours::cemetery(7), self::_week());
            $this->assertSame([], $cemetery->specialDays('2027-12-01'));
            $cemetery->saveSpecialDay('2027-12-10', 'Obras', []);
            $this->assertSame(1, OpeningHours::forget(OpeningHours::cemetery(7)));
            $this->assertCount(2, $hours->specialDays('2027-12-01'));

            $id = (int)$hours->specialDays('2027-12-09')[0]->id;
            $this->assertFalse($cemetery->deleteSpecialDay($id), 'Only the days of its own schedule.');
            $this->assertTrue($hours->deleteSpecialDay($id));
        });
    }

/**
 * The notice of the home page: the junta's special days that change
 * something, from a week before until the day ends, the same reason and hours
 * together; never the days equal to the week, the holidays alone or another
 * schedule's days.
 *
 * @return void
 */
    public function testUpcomingSpecialDays(): void {
        $this->withTenant($this->_tenant, function () {
            $hours = new OpeningHours(OpeningHours::JUNTA, self::_week());
            // Friday 15 January 2027 closed; Monday 18 and Tuesday 19 in the morning only.
            $hours->saveSpecialDay('2027-01-15', 'Férias do assistente técnico', []);
            $hours->saveSpecialDay('2027-01-18', 'Formação do pessoal', [['09:00', '12:30']]);
            $hours->saveSpecialDay('2027-01-19', 'Formação do pessoal', [['09:00', '12:30']]);
            // A Saturday closed is the week: no notice. Another schedule: never.
            $hours->saveSpecialDay('2027-01-16', 'Sábado', []);
            (new OpeningHours(OpeningHours::cemetery(3), self::_week()))->saveSpecialDay('2027-01-14', 'Obras no cemitério', []);

            $this->assertSame([
                ['dates' => ['2027-01-15'], 'when' => 'Sexta-feira, 15 de janeiro', 'label' => 'Férias do assistente técnico', 'hours' => 'Encerrado', 'closed' => true, 'reopens' => 'segunda-feira às 9h00'],
                ['dates' => ['2027-01-18', '2027-01-19'], 'when' => 'De segunda-feira, 18 de janeiro, a terça-feira, 19 de janeiro', 'label' => 'Formação do pessoal', 'hours' => '9h00–12h30', 'closed' => false, 'reopens' => null],
            ], $hours->upcomingSpecialDays(7, self::_at('2027-01-13 10:00')));

            // A week before (the day is the seventh), not eight days before.
            $this->assertSame(['2027-01-15'], $hours->upcomingSpecialDays(7, self::_at('2027-01-09 10:00'))[0]['dates']);
            $this->assertSame([], $hours->upcomingSpecialDays(7, self::_at('2027-01-08 23:00')));

            // On the day, until it ends. Another closure of the same reason after
            // open days is another notice, with its own reopening.
            $hours->saveSpecialDay('2027-01-21', 'Férias do assistente técnico', []);
            $today = $hours->upcomingSpecialDays(7, self::_at('2027-01-15 23:30'));
            $this->assertSame(['Hoje, sexta-feira, 15 de janeiro', 'De segunda-feira, 18 de janeiro, a terça-feira, 19 de janeiro', 'Quinta-feira, 21 de janeiro'], array_column($today, 'when'));
            $this->assertSame(['segunda-feira às 9h00', null, 'sexta-feira, 22 de janeiro às 9h00'], array_column($today, 'reopens'));

            // Closed on Friday and on Monday: the weekend between is closed anyway, one notice.
            $hours->saveSpecialDay('2027-01-18', 'Férias do assistente técnico', []);
            $hours->saveSpecialDay('2027-01-19', 'Formação do pessoal', [['09:00', '12:30']]);
            $closure = $hours->upcomingSpecialDays(7, self::_at('2027-01-14 10:00'))[0];
            $this->assertSame(['2027-01-15', '2027-01-18'], $closure['dates']);
            $this->assertSame('Amanhã, sexta-feira, 15 de janeiro e segunda-feira, 18 de janeiro', $closure['when']);
            $this->assertSame('terça-feira às 9h00', $closure['reopens']);
            // The day after, gone; tomorrow is said.
            $this->assertSame('Amanhã, segunda-feira, 18 de janeiro', $hours->upcomingSpecialDays(2, self::_at('2027-01-17 10:00'))[0]['when']);
            $this->assertNotContains('2027-01-15', array_merge(...array_column($hours->upcomingSpecialDays(7, self::_at('2027-01-16 00:00')), 'dates')));
        });
    }

/**
 * The holidays alone are no notice (the footer lists them); a special day
 * that opens on a holiday is.
 *
 * @return void
 */
    public function testUpcomingSpecialDaysAndHolidays(): void {
        $this->withTenant($this->_tenant, function () {
            $hours = new OpeningHours(OpeningHours::JUNTA, self::_week());
            // Friday 1 January 2027: Ano Novo.
            $this->assertSame([], $hours->upcomingSpecialDays(7, self::_at('2026-12-29 10:00')));
            $this->assertSame(['2027-01-01'], array_column($hours->display(7, self::_at('2026-12-29 10:00'))['exceptions'], 'date'));

            $hours->saveSpecialDay('2027-01-01', 'Atendimento no feriado', [['09:00', '12:30'], ['14:00', '17:30']]);
            $notices = $hours->upcomingSpecialDays(7, self::_at('2026-12-29 10:00'));
            $this->assertSame('Atendimento no feriado', $notices[0]['label']);
            $this->assertSame('9h00–12h30 e 14h00–17h30', $notices[0]['hours']);

            // In the footer, today's comes first and is marked.
            $exceptions = $hours->display(7, self::_at('2027-01-01 08:00'))['exceptions'];
            $this->assertTrue($exceptions[0]['today']);
        });
    }
/**
 * schema.org: the days with the same period together, the holidays and the
 * special days as specialOpeningHoursSpecification (closed: 00:00 to 00:00);
 * the JSON-LD leaves out the empty values and never closes the script tag.
 *
 * @return void
 */
    public function testSchemaOrg(): void {
        $this->withTenant($this->_tenant, function () {
            $this->assertSame([], (new OpeningHours(OpeningHours::JUNTA, null))->schemaOrg());

            $hours = new OpeningHours(OpeningHours::JUNTA, self::_week());
            $hours->saveSpecialDay('2027-12-10', 'Formação', [['09:00', '12:00']]);
            $data = $hours->schemaOrg(5, self::_at('2027-12-06 10:00'));

            $this->assertCount(2, $data['openingHoursSpecification']);
            $this->assertSame(['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['https://schema.org/Monday', 'https://schema.org/Tuesday', 'https://schema.org/Wednesday', 'https://schema.org/Thursday', 'https://schema.org/Friday'], 'opens' => '09:00', 'closes' => '12:30'], $data['openingHoursSpecification'][0]);
            $this->assertSame([
                ['@type' => 'OpeningHoursSpecification', 'validFrom' => '2027-12-08', 'validThrough' => '2027-12-08', 'opens' => '00:00', 'closes' => '00:00'],
                ['@type' => 'OpeningHoursSpecification', 'validFrom' => '2027-12-10', 'validThrough' => '2027-12-10', 'opens' => '09:00', 'closes' => '12:00'],
            ], $data['specialOpeningHoursSpecification']);

            $json = OpeningHours::jsonLd(['@type' => 'Cemetery', 'name' => 'Cemitério </script>', 'address' => null, 'telephone' => ''] + $data);
            $this->assertStringNotContainsString('</script>', $json);
            $decoded = json_decode($json, true);
            $this->assertSame('https://schema.org', $decoded['@context']);
            $this->assertSame('Cemitério </script>', $decoded['name']);
            $this->assertArrayNotHasKey('address', $decoded);
            $this->assertArrayNotHasKey('telephone', $decoded);
        });
    }

/**
 * The checks of the forms (as in aobalcao).
 *
 * @return void
 */
    public function testInput(): void {
        $ranges = fn (array $slots): array => HoursInput::ranges(array_map(fn (array $slot): array => ['opens' => $slot[0], 'closes' => $slot[1]], $slots));

        $this->assertSame(['ranges' => [['09:00', '12:00'], ['14:00', '18:00']], 'error' => null], $ranges([['14:00', '18:00'], ['09:00', '12:00']]));
        $this->assertSame(['ranges' => [], 'error' => null], $ranges([['', ''], ['00:00', '00:00']]));
        $this->assertNotNull($ranges([['09:00', ''], ['', '']])['error']);
        $this->assertNotNull($ranges([['12:00', '12:00'], ['', '']])['error']);
        $this->assertNotNull($ranges([['09:00', '13:00'], ['12:00', '17:00']])['error']);
        $this->assertNotNull($ranges([['9h', '12:00'], ['', '']])['error']);

        $week = HoursInput::week(['hours' => [1 => [['opens' => '09:00', 'closes' => '17:00']], 2 => 'bad'], 'note' => str_repeat('a', 501)]);
        $this->assertSame([['09:00', '17:00']], $week['week'][1]);
        $this->assertSame([], $week['week'][2]);
        $this->assertArrayHasKey('note', $week['errors']);

        $day = HoursInput::specialDay(['date' => '2027-02-30', 'label' => '', 'opens_0' => '', 'closes_0' => '']);
        $this->assertSame(['date', 'label', 'hours'], array_keys($day['errors']));
        $day = HoursInput::specialDay(['date' => '2027-12-24', 'label' => 'Véspera de Natal', 'closed' => '1', 'opens_0' => '09:00']);
        $this->assertSame([], $day['errors']);
        $this->assertSame([], $day['ranges'], 'Closed: the times are ignored.');
    }

/**
 * Monday to Friday, two periods; the weekend closed.
 *
 * @return array<int, array>
 */
    private static function _week(): array {
        return array_fill_keys([1, 2, 3, 4, 5], [['14:00', '17:30'], ['09:00', '12:30']]) + [7 => []];
    }

/**
 * A local time in Lisbon.
 *
 * @param string $time Y-m-d H:i.
 * @return \DateTimeImmutable
 */
    private static function _at(string $time): DateTimeImmutable {
        return new DateTimeImmutable($time, new DateTimeZone('Europe/Lisbon'));
    }

}
