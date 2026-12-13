<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Command\App as ConsoleCommand;
use App\Core\Auth\Actor;
use App\Core\Auth\Roles;
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use DogLicences\Service\Licences;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use Services\Service\ServiceTemplates;
use TestCase\HttpTestCase;

/**
 * The register of the dog licences through real requests: a request of the
 * ready-made «Licença de canídeo» concluded by the junta creates the licence
 * from its answers (once), the list shows it «por averbar no SIAC» until the
 * junta marks it, a renewal of the same dog starts when the licence ends, a
 * licence written by hand is «a caducar» and its holder gets the reminder
 * once and only by day, an old one is «caducada» and is deleted after
 * DogLicences.keepYears; another freguesia never sees them.
 */
class DogLicencesHttpTest extends HttpTestCase {

    use RequestsServices;

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'caes.localhost';

/**
 * Password of every test account.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * The published service made from the template.
 *
 * @var \Nata\ORM\Entity
 */
    private Entity $_service;

/**
 * A tenant with the services and the register, a junta admin, a fregues and
 * the service «Licença de canídeo» published with its fees.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('caes', ['domain' => self::HOST, 'email' => 'geral@caes.example']);
        $this->setFeatures($this->_tenant, ['services' => true, 'dog_licences' => true]);
        $this->_service = $this->withTenant($this->_tenant, function (): Entity {
            $actor = Actor::console(new ConsoleCommand());
            foreach (['admin@caes.example' => Roles::JUNTA_ADMIN, 'ana@caes.example' => Roles::FREGUES] as $email => $role) {
                $account = TableRegistry::get('Auth.Users')->save([
                    'email' => $email,
                    'name' => 'Ana Exemplo',
                    'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                    'active' => 1,
                ]);
                Roles::assign((int)$account->id, $role, $actor);
            }
            $service = ServiceTemplates::create('dog_licence');
            $service->set('fee_table', "Cão de companhia; 5,00\nCão de caça; 7,50\nCão de guarda; 7,50\nCão perigoso ou potencialmente perigoso; 15,00");
            $service->set('published', 1);
            TableRegistry::get('Services.Services')->save($service);

            return $service;
        });
    }

/**
 * A concluded request creates its licence once; the junta marks it as
 * recorded in SIAC; a renewal of the same dog starts the day after.
 *
 * @return void
 */
    public function testConcludedRequestCreatesTheLicence(): void {
        $requestId = $this->_askForLicence('Farrusco', '900 000 000 000 001');
        $this->_login('admin@caes.example');
        $path = '/gestao/servicos/pedidos/' . $requestId;
        $this->post(self::HOST, $path . '/identidade');
        $this->post(self::HOST, $path . '/concluir');
        $this->assertSame(303, $this->statusCode(), $this->body());

        $licence = $this->_licence('900000000000001');
        $today = $this->_today();
        $this->assertSame('1/' . substr($today, 0, 4), $licence->code());
        $this->assertSame('Farrusco', $licence->dog_name);
        $this->assertSame('Cão de companhia', $licence->category);
        $this->assertSame('renewal', $licence->kind);
        $this->assertSame('31/2025', $licence->previous_number);
        $this->assertSame('5.00', (string)$licence->fee);
        $this->assertNull($licence->exemption);
        $this->assertSame('ana@caes.example', $licence->email);
        $this->assertNotNull($licence->user_id);
        $this->assertSame($today, $this->_ymd($licence->valid_from));
        $this->assertSame((new DateTimeImmutable($today))->modify('+1 year -1 day')->format('Y-m-d'), $this->_ymd($licence->valid_until));
        $this->assertSame('Pedido n.º 1', $licence->source_reference);

        // Once per request, whatever happens to it later.
        $this->assertNull($this->withTenant($this->_tenant, fn () => (new Licences())->createFromOutcome(['source_key' => 'services:' . $requestId, 'answers' => ['nome_cao' => 'Outro', 'transponder' => '1', 'categoria' => 'Cão de caça']])));

        // To record in SIAC: listed, on the dashboard, then marked.
        $this->get(self::HOST, '/gestao/licencas-caes?estado=por-averbar');
        $this->assertSame(200, $this->statusCode(), $this->body());
        $this->assertStringContainsString('Farrusco', $this->body());
        $this->assertStringContainsString('Por averbar no SIAC (1)', $this->body());
        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('1 licença de canídeo por averbar no SIAC', $this->body());
        $this->get(self::HOST, '/gestao/licencas-caes/' . $licence->id . '/averbar');
        $this->assertSame(405, $this->statusCode());
        $this->post(self::HOST, '/gestao/licencas-caes/' . $licence->id . '/averbar');
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame($today, $this->_ymd($this->_licence('900000000000001')->siac_recorded_on));
        $this->get(self::HOST, '/gestao/licencas-caes?estado=por-averbar');
        $this->assertStringContainsString('Nenhuma licença por averbar no SIAC.', $this->body());

        // A renewal while it is valid starts the day after it ends.
        $renewal = $this->withTenant($this->_tenant, fn () => (new Licences())->createFromOutcome([
            'source_key' => 'services:999',
            'name' => 'Ana Exemplo',
            'answers' => ['pedido' => 'Renovação', 'nome_cao' => 'Farrusco', 'transponder' => '900000000000001', 'categoria' => 'Cão perigoso ou potencialmente perigoso', 'isencao' => 'Cães-guia'],
            'fees' => ['Cão perigoso ou potencialmente perigoso' => '15,00'],
        ]));
        $this->assertNotNull($renewal);
        $this->assertSame(2, (int)$renewal->number);
        $this->assertSame((new DateTimeImmutable($this->_ymd($licence->valid_until)))->modify('+1 day')->format('Y-m-d'), $this->_ymd($renewal->valid_from));
        $this->assertNull($renewal->fee, 'Exempt.');
        $this->assertSame('Isenta', $renewal->feeLabel());
    }

/**
 * Without the feature of the register, a concluded request creates nothing.
 *
 * @return void
 */
    public function testNoLicenceWithoutTheFeature(): void {
        $this->setFeatures($this->_tenant, ['dog_licences' => false]);
        $requestId = $this->_askForLicence('Bobi', '900000000000009');
        $this->_login('admin@caes.example');
        $path = '/gestao/servicos/pedidos/' . $requestId;
        $this->post(self::HOST, $path . '/identidade');
        $this->post(self::HOST, $path . '/concluir');
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('DogLicences.DogLicences')->find()->count()));
        $this->get(self::HOST, '/gestao/licencas-caes');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * A licence written by hand that ends soon: «a caducar», with the reminder
 * once, only by day, with the link to the service; an old one is
 * «caducada» and deleted after DogLicences.keepYears; another freguesia
 * never sees them.
 *
 * @return void
 */
    public function testExpiringReminderAndExpired(): void {
        $this->_login('admin@caes.example');
        $today = $this->_today();
        $this->get(self::HOST, '/gestao/licencas-caes/nova');
        $this->assertSame(200, $this->statusCode(), $this->body());
        $values = [
            'kind' => 'first',
            'previous_number' => '',
            'name' => 'Rui Exemplo',
            'email' => 'rui@exemplo.test',
            'phone' => '',
            'dog_name' => 'Pirata',
            'transponder' => '900000000000003',
            'breed' => 'Cruzado',
            'category' => 'Cão de caça',
            'insurance' => '',
            'fee' => '7,5',
            'exemption' => '',
            'valid_from' => (new DateTimeImmutable($today))->modify('-350 days')->format('Y-m-d'),
            'siac_recorded_on' => (new DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d'),
            'notes' => '',
        ];
        $this->post(self::HOST, '/gestao/licencas-caes/nova', ['dog_licence__main' => $values]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('O averbamento não pode ser num dia que ainda não chegou.', $this->body());
        $values['siac_recorded_on'] = $today;
        $this->get(self::HOST, '/gestao/licencas-caes/nova');
        $this->post(self::HOST, '/gestao/licencas-caes/nova', ['dog_licence__main' => $values]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $expiring = $this->_licence('900000000000003');
        $this->assertSame('7.50', (string)$expiring->fee);

        $this->get(self::HOST, '/gestao/licencas-caes/nova');
        $this->post(self::HOST, '/gestao/licencas-caes/nova', ['dog_licence__main' => ['dog_name' => 'Velho', 'transponder' => '900000000000004', 'valid_from' => (new DateTimeImmutable($today))->modify('-400 days')->format('Y-m-d')] + $values]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        $this->get(self::HOST, '/gestao/licencas-caes?estado=a-caducar');
        $this->assertStringContainsString('Pirata', $this->body());
        $this->assertStringNotContainsString('Velho', $this->body());
        $this->get(self::HOST, '/gestao/licencas-caes?estado=caducadas');
        $this->assertStringContainsString('Velho', $this->body());
        $this->assertStringNotContainsString('Pirata', $this->body());
        $this->get(self::HOST, '/gestao/licencas-caes?q=Pirata');
        $this->assertStringContainsString('Pirata', $this->body());
        $this->assertStringNotContainsString('Velho', $this->body());

        $now = new DateTimeImmutable($today . ' 10:00:00', new DateTimeZone('Europe/Lisbon'));
        $this->assertSame(0, $this->withTenant($this->_tenant, fn (): int => (new Licences($now->setTime(22, 0)))->remind()), 'Not at night.');
        // Sent from this process: its own email log (LOGS), not the server's.
        clearstatcache();
        $logSize = is_file(LOGS . 'email.log') ? (int)filesize(LOGS . 'email.log') : 0;
        $this->assertSame(1, $this->withTenant($this->_tenant, fn (): int => (new Licences($now))->remind()), 'Only the one that ends soon.');
        $email = (string)substr((string)file_get_contents(LOGS . 'email.log'), $logSize);
        $this->assertStringContainsString('To: rui@exemplo.test', $email);
        $this->assertStringContainsString('Subject: A licença de Pirata caduca a', $email);
        $this->assertStringContainsString('/servicos/' . $this->_service->slug, $email);
        $this->assertSame(0, $this->withTenant($this->_tenant, fn (): int => (new Licences($now))->remind()), 'Once.');

        // Another freguesia: 404.
        $other = $this->createTenant('outra', ['domain' => 'outra-caes.localhost']);
        $this->setFeatures($other, ['dog_licences' => true]);
        $this->withTenant($other, function (): void {
            $account = TableRegistry::get('Auth.Users')->save(['email' => 'admin@outra.example', 'name' => 'Outra', 'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT), 'active' => 1]);
            Roles::assign((int)$account->id, Roles::JUNTA_ADMIN, Actor::console(new ConsoleCommand()));
        });
        $this->_cookies = [];
        $this->_login('admin@outra.example', 'outra-caes.localhost');
        $this->get('outra-caes.localhost', '/gestao/licencas-caes/' . $expiring->id);
        $this->assertSame(404, $this->statusCode());

        $deleted = $this->withTenant($this->_tenant, fn (): int => (new Licences($now->modify('+2 years')))->purge());
        $this->assertSame(1, $deleted, 'Only the one that ended more than two years before.');
    }

/**
 * A fregues asks for the renewal of a companion dog; the id of the request.
 *
 * @param string $dogName Name of the dog.
 * @param string $transponder Transponder.
 * @return int
 */
    private function _askForLicence(string $dogName, string $transponder): int {
        $this->_login('ana@caes.example');
        $this->_sendServiceRequest(self::HOST, (string)$this->_service->slug, [
            'name' => 'Ana Exemplo',
            'phone' => '',
            'field_pedido' => 'Renovação',
            'field_categoria' => 'Cão de companhia',
            'field_nome_cao' => $dogName,
            'field_transponder' => $transponder,
            'field_raca' => 'Cruzado',
            'field_licenca_anterior' => '31/2025',
            'field_seguro' => '',
            'field_pede_isencao' => 'Não peço isenção',
            'field_isencao' => '',
        ], ['attachments' => [['name' => 'diac.pdf', 'type' => 'application/pdf', 'content' => "%PDF-1.4\n%%EOF\n"]]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->_cookies = [];

        return (int)$this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.ServiceRequests')->find()->order(['ServiceRequests.id' => 'DESC'])->first())->id;
    }

/**
 * The licence of a transponder.
 *
 * @param string $transponder Transponder (as stored).
 * @return \Nata\ORM\Entity
 */
    private function _licence(string $transponder): Entity {
        $licence = $this->withTenant($this->_tenant, fn () => TableRegistry::get('DogLicences.DogLicences')->find()->where(['DogLicences.transponder' => $transponder])->order(['DogLicences.id' => 'ASC'])->first());
        $this->assertNotNull($licence);

        return $licence;
    }

/**
 * Logs in.
 *
 * @param string $email Email.
 * @param string $host Host.
 * @return void
 */
    private function _login(string $email, string $host = self::HOST): void {
        $this->_cookies = [];
        $this->get($host, '/entrar');
        $this->post($host, '/entrar', ['auth__login' => ['email' => $email, 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
    }

/**
 * Today (local).
 *
 * @return string Y-m-d.
 */
    private function _today(): string {
        return (new Licences())->today();
    }

/**
 * A stored date as Y-m-d.
 *
 * @param mixed $value Value.
 * @return string
 */
    private function _ymd(mixed $value): string {
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d') : substr((string)$value, 0, 10);
    }

}
