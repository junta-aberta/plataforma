<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Pharmacies;

use App\Core\Features\Features;
use App\Core\Hours\OpeningHours;
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeImmutable;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use Pharmacies\Model\Table\PharmacyShifts;
use Pharmacies\Service\DutyPharmacies;
use Pharmacies\Service\ScheduleImport;
use TestCase\DatabaseTestCase;

/**
 * The pharmacy on duty by the window of its shift, never by the date: on
 * Sunday at 15h00 and on Monday at 3h00 it is Sunday's; the next one starts
 * at 9h00. A pharmacy of another freguesia; the distance from the junta; the
 * state of each pharmacy in the words of the junta's state; the holidays of a
 * shift; the import of a CSV file.
 */
class DutyPharmaciesTest extends DatabaseTestCase {

/**
 * Tenant of the test (no Calendas key: the holidays are computed).
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * A tenant with the feature and the point of the junta.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('farmacias', ['name' => 'Freguesia de Vale Teste']);
        $this->setFeatures($this->_tenant, ['pharmacies' => true]);
    }

/**
 * Weekly shifts from Sunday 9h00: on Sunday 13 December at 15h00 and on
 * Monday at 3h00 the pharmacy on duty is the one of the shift that began on
 * Sunday at 9h00; the one before ended then.
 *
 * @return void
 */
    public function testShiftByTheHour(): void {
        $this->withTenant($this->_tenant, function () {
            $central = $this->_pharmacy('Farmácia Central de Vale Teste', ['short_name' => 'Farmácia Central', 'latitude' => '41.440000', 'longitude' => '-8.300000']);
            $river = $this->_pharmacy('Farmácia do Rio', ['latitude' => '41.441000', 'longitude' => '-8.310000']);
            $this->_shift($river, '2026-12-06 09:00', '2026-12-13 09:00');
            $this->_shift($central, '2026-12-13 09:00', '2026-12-20 09:00', 'Aberta 24 horas');
            $this->_shift($river, '2026-12-20 09:00', '2026-12-27 09:00');

            foreach (['2026-12-13 15:00', '2026-12-14 03:00', '2026-12-20 08:59'] as $moment) {
                $current = (new DutyPharmacies(self::_local($moment)))->current();
                $this->assertCount(1, $current, $moment);
                $this->assertSame('Farmácia Central de Vale Teste', $current[0]['pharmacy']->name, $moment);
            }
            $this->assertSame('Farmácia do Rio', (new DutyPharmacies(self::_local('2026-12-13 08:59')))->current()[0]['pharmacy']->name, 'Until 9h00 on Sunday, the shift before.');
            $this->assertSame('Farmácia do Rio', (new DutyPharmacies(self::_local('2026-12-20 09:00')))->current()[0]['pharmacy']->name, 'The end is not part of the shift.');

            $sunday = new DutyPharmacies(self::_local('2026-12-13 15:00'));
            $shift = $sunday->current()[0]['shift'];
            $this->assertSame(['state' => 'duty', 'word' => 'De serviço agora', 'detail' => 'até domingo, 20 de dezembro, às 9h00'], $sunday->state($central, $shift));
            $this->assertSame('Turno de uma semana: de hoje às 9h00 até domingo, 20 de dezembro, às 9h00. Aberta 24 horas.', $sunday->shiftSentence($shift, $central));
            $monday = new DutyPharmacies(self::_local('2026-12-14 03:00'));
            $this->assertSame('até domingo às 9h00', $monday->state($central, $shift)['detail']);
            $this->assertSame('Turno de uma semana: de domingo, 13 de dezembro, às 9h00 até domingo às 9h00. Aberta 24 horas.', $monday->shiftSentence($shift, $central));

            // The next weeks start with the shift going on; Christmas is in the next one.
            $ahead = $monday->ahead(3);
            $this->assertCount(2, $ahead);
            $this->assertTrue($ahead[0]['current']);
            $this->assertFalse($ahead[1]['current']);
            $this->assertSame('13 a 19 de dezembro', DutyPharmacies::daysWords($ahead[0]['starts'], $ahead[0]['ends']));
            $this->assertSame('', $ahead[0]['note']);
            $this->assertSame('Inclui o feriado de 25 dez. (Natal)', $ahead[1]['note']);

            // Outside the shifts, the opening hours: open, closed, opens tomorrow.
            $this->assertSame(['state' => 'open', 'word' => 'Aberta', 'detail' => 'fecha às 19h00'], (new DutyPharmacies(self::_local('2026-12-14 10:00')))->state($river, null));
            $this->assertSame(['state' => 'closed', 'word' => 'Fechada', 'detail' => 'abre às 9h00'], $monday->state($river, null));
            $this->assertSame(['state' => 'closed', 'word' => 'Fechada', 'detail' => 'abre amanhã às 9h00'], $sunday->state($river, null));
            $this->assertSame([
                ['days' => 'Segunda a sexta', 'hours' => '9h00–19h00'],
                ['days' => 'Sábado', 'hours' => '9h00–13h00'],
                ['days' => 'Domingo e feriados', 'hours' => 'Só quando está de serviço'],
            ], $monday->hours($river));
        });
    }

/**
 * The schedule is the concelho's: the pharmacy on duty can be in another
 * freguesia, at a distance from the junta; with two on duty, the one of the
 * freguesia comes first.
 *
 * @return void
 */
    public function testPharmacyOfAnotherFreguesia(): void {
        $this->withTenant($this->_tenant, function () {
            $this->_junta('41.440000', '-8.300000');
            $central = $this->_pharmacy('Farmácia Central', ['latitude' => '41.442000', 'longitude' => '-8.301000']);
            $outside = $this->_pharmacy('Farmácia Nova do Outeiro', ['freguesia' => 'Outeiro Teste', 'latitude' => '41.470000', 'longitude' => '-8.320000']);
            $this->_shift($outside, '2026-12-13 09:00', '2026-12-20 09:00');
            $duty = new DutyPharmacies(self::_local('2026-12-14 03:00'));

            $current = $duty->current();
            $this->assertSame('Farmácia Nova do Outeiro', $current[0]['pharmacy']->name);
            $this->assertFalse($current[0]['pharmacy']->inFreguesia());
            $this->assertSame('Em Outeiro Teste, a 3,7 km da junta', $duty->where($outside));
            $this->assertSame('Na freguesia, a 240 m da junta', $duty->where($central));
            $this->assertSame(['Farmácia Central'], array_map(fn (array $row) => $row['pharmacy']->name, $duty->ofFreguesia()), 'The list of the freguesia leaves the other out.');
            $this->assertSame('Vale Teste', DutyPharmacies::freguesiaName());

            $this->_shift($central, '2026-12-13 09:00', '2026-12-14 09:00');
            $this->assertSame('Farmácia Central', $duty->current()[0]['pharmacy']->name, 'The one of the freguesia first.');
        });
    }

/**
 * Distances as people say them.
 *
 * @return void
 */
    public function testDistanceWords(): void {
        $this->assertSame('10 m', DutyPharmacies::distanceWords(3));
        $this->assertSame('300 m', DutyPharmacies::distanceWords(304));
        $this->assertSame('990 m', DutyPharmacies::distanceWords(994));
        $this->assertSame('1,0 km', DutyPharmacies::distanceWords(995));
        $this->assertSame('4,2 km', DutyPharmacies::distanceWords(4170));
        $this->assertSame('28 de dezembro a 3 de janeiro', DutyPharmacies::daysWords(self::_local('2026-12-28 09:00'), self::_local('2027-01-04 09:00')));
        $this->assertSame('13 de dezembro', DutyPharmacies::daysWords(self::_local('2026-12-13 09:00'), self::_local('2026-12-14 09:00')));
        $this->assertSame('domingo às 9h00', OpeningHours::momentWords(self::_local('2026-12-20 09:00'), self::_local('2026-12-14 03:00')));
    }

/**
 * The schedule ends: the dashboard warns 14 days before.
 *
 * @return void
 */
    public function testEndsSoon(): void {
        $this->withTenant($this->_tenant, function () {
            $this->assertNull((new DutyPharmacies(self::_local('2026-12-14 03:00')))->endsSoon(14), 'No schedule, no warning.');
            $this->_shift($this->_pharmacy('Farmácia Central'), '2026-12-13 09:00', '2026-12-27 09:00');
            $this->assertNull((new DutyPharmacies(self::_local('2026-12-12 09:00')))->endsSoon(14));
            $this->assertNotNull((new DutyPharmacies(self::_local('2026-12-14 03:00')))->endsSoon(14));
            $this->assertNotNull((new DutyPharmacies(self::_local('2027-01-02 03:00')))->endsSoon(14), 'Ended.');
        });
    }

/**
 * A CSV file: read whole, a wrong line and nothing is saved; saving
 * replaces the shifts inside its period, so the same file twice changes
 * nothing.
 *
 * @return void
 */
    public function testImport(): void {
        $this->withTenant($this->_tenant, function () {
            $this->_pharmacy('Farmácia Central de Vale Teste', ['short_name' => 'Farmácia Central']);
            $this->_pharmacy('Farmácia do Rio');
            $wrong = ScheduleImport::read("Farmácia;Início;Fim\nFarmácia Central;13/12/2026 09:00;20/12/2026 09:00\nFarmácia da Lua;20/12/2026 09:00;27/12/2026 09:00\nfarmacia do rio;27/12/2026 09:00;27/12/2026 08:00");
            $this->assertSame([
                'Linha 3: a farmácia «Farmácia da Lua» não está na lista das farmácias.',
                'Linha 4: o fim tem de ser depois do início.',
            ], $wrong->errors());
            $this->assertSame(0, $wrong->save());

            $file = "\xEF\xBB\xBFFarmácia;Início;Fim;Nota\r\nFARMÁCIA CENTRAL;13/12/2026 09:00;20/12/2026 9h00;Aberta 24 horas\r\nFarmácia do Rio;2026-12-20 09:00;2026-12-27 09:00;\r\n";
            $this->assertSame(2, ScheduleImport::read($file)->save());
            $this->assertSame(2, ScheduleImport::read($file)->save());
            $shifts = TableRegistry::get('Pharmacies.PharmacyShifts')->find()->order(['starts_at' => 'ASC'])->toArray();
            $this->assertCount(2, $shifts, 'The same file twice: the same shifts.');
            $this->assertSame('2026-12-13 09:00:00', PharmacyShifts::moment($shifts[0]->starts_at)->format('Y-m-d H:i:s'), 'Lisbon in winter is UTC.');
            $this->assertSame('Aberta 24 horas', $shifts[0]->notes);
            $this->assertSame('2026-07-01 08:00:00', ScheduleImport::moment('01/07/2026 09:00'), 'In summer, one hour less in UTC.');
            $this->assertNull(ScheduleImport::moment('31/02/2026 09:00'));
        });
    }

/**
 * A moment in Lisbon.
 *
 * @param string $moment Y-m-d H:i.
 * @return \DateTimeImmutable
 */
    private static function _local(string $moment): DateTimeImmutable {
        return new DateTimeImmutable($moment, OpeningHours::zone());
    }

/**
 * Saves a pharmacy, open on weekdays 9h00–19h00 and on Saturday morning.
 *
 * @param string $name Name.
 * @param array $data Other columns.
 * @return \Nata\ORM\Entity
 */
    private function _pharmacy(string $name, array $data = []): Entity {
        $week = [1 => [['09:00', '19:00']], 2 => [['09:00', '19:00']], 3 => [['09:00', '19:00']], 4 => [['09:00', '19:00']], 5 => [['09:00', '19:00']], 6 => [['09:00', '13:00']], 7 => []];

        return TableRegistry::get('Pharmacies.Pharmacies')->save(['name' => $name, 'opening_hours' => $week] + $data);
    }

/**
 * Saves a shift.
 *
 * @param \Nata\ORM\Entity $pharmacy Pharmacy.
 * @param string $starts Start, Y-m-d H:i in Lisbon.
 * @param string $ends End, Y-m-d H:i in Lisbon.
 * @param string|null $notes Note.
 * @return void
 */
    private function _shift(Entity $pharmacy, string $starts, string $ends, ?string $notes = null): void {
        TableRegistry::get('Pharmacies.PharmacyShifts')->save([
            'pharmacy_id' => (int)$pharmacy->id,
            'starts_at' => PharmacyShifts::utc(self::_local($starts)),
            'ends_at' => PharmacyShifts::utc(self::_local($ends)),
            'notes' => $notes,
        ]);
    }

/**
 * The point of the junta (the feature's configuration).
 *
 * @param string $latitude Latitude.
 * @param string $longitude Longitude.
 * @return void
 */
    private function _junta(string $latitude, string $longitude): void {
        Features::set('pharmacies', true, ['junta_latitude' => $latitude, 'junta_longitude' => $longitude]);
    }

}
