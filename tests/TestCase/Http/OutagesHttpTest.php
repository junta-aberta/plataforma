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
use Outages\Service\EredesImport;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Planned outages through real requests: the empty state, a subscription
 * confirmed through the emailed link, an outage published and emailed once
 * (in the alert band when it is close), and the cancellation through the
 * link of that email.
 */
class OutagesHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'cortes.localhost';

/**
 * Password of the staff account.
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
 * Tenant with the outages feature and a staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('cortes');
        $this->setFeatures($this->_tenant, ['outages' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@cortes.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
    }

/**
 * Subscribe, publish, email once, alert band, unsubscribe.
 *
 * @return void
 */
    public function testSubscriptionAndNotice(): void {
        $this->get(self::HOST, '/cortes');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Sem cortes previstos.', $this->body());

        $this->post(self::HOST, '/cortes', ['outage_subscription__main' => ['email' => 'Rita@Exemplo.test']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $link = $this->linkInLastEmail('/cortes/inscricao/');
        $this->get(self::HOST, $link);
        $this->assertStringContainsString('Confirmar', $this->body());
        $this->post(self::HOST, $link, ['confirm' => '1']);
        $this->assertSame(303, $this->statusCode());
        $this->assertNotNull($this->withTenant($this->_tenant, fn () => TableRegistry::get('Outages.OutageSubscriptions')->find()->first())->confirmed_at);

        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@cortes.example', 'password' => self::PASSWORD]]);
        $tomorrow = (new \DateTimeImmutable('tomorrow', new \DateTimeZone('Europe/Lisbon')))->format('Y-m-d');
        $this->get(self::HOST, '/gestao/cortes/novo');
        $this->post(self::HOST, '/gestao/cortes/novo', ['outage__main' => [
            'kind' => 'water',
            'area' => "Rua do Rio e Largo da Igreja\nTravessa do Moinho",
            'starts_at' => $tomorrow . 'T09:00',
            'ends_at' => $tomorrow . 'T13:00',
            'operator' => 'Serviços de Águas Fictícios',
            'source_url' => 'https://aguas.example/avisos/1',
            'notes' => '',
            'published' => '1',
            'notify' => '1',
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $emails = $this->sentEmails();
        $this->assertSame('rita@exemplo.test', end($emails)['to']);
        $this->assertStringContainsString('Zonas afetadas: Rua do Rio e Largo da Igreja; Travessa do Moinho.', end($emails)['body']);
        $this->get(self::HOST, '/gestao/cortes');
        $this->assertStringContainsString('enviado por email a 1 pessoa', $this->body());

        // Saving it again does not email it again.
        $outage = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Outages.Outages')->find()->first());
        $count = count($this->sentEmails());
        $this->get(self::HOST, '/gestao/cortes/' . $outage->id . '/editar');
        $this->post(self::HOST, '/gestao/cortes/' . $outage->id . '/editar', ['outage__main' => [
            'kind' => 'water',
            'area' => "Rua do Rio e Largo da Igreja\nTravessa do Moinho",
            'starts_at' => $tomorrow . 'T09:00',
            'ends_at' => $tomorrow . 'T14:00',
            'operator' => 'Serviços de Águas Fictícios',
            'source_url' => '',
            'notes' => '',
            'published' => '1',
            'notify' => '1',
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertCount($count, $this->sentEmails());

        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('Corte de água', $this->body());
        $this->assertStringContainsString('Rua do Rio e Largo da Igreja; Travessa do Moinho', $this->body());
        $this->get(self::HOST, '/cortes');
        $this->assertStringContainsString('<li>Rua do Rio e Largo da Igreja</li><li>Travessa do Moinho</li>', $this->body());

        // The link of the notice cancels the subscription.
        $emails = $this->sentEmails();
        $this->assertSame(1, preg_match('#/cortes/inscricao/[A-Za-z0-9_-]{43}#', end($emails)['body'], $match));
        $this->post(self::HOST, $match[0], ['cancel' => '1']);
        $this->assertSame(303, $this->statusCode());
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Outages.OutageSubscriptions')->find()->count()));
    }

/**
 * Outages imported from E-REDES: hidden until approved (the management's
 * "Precisa da sua atenção" and filter show them), approved (published and
 * emailed, with the source on the site), dismissed (deleting one dismisses
 * it); and where they come from is set in /gestao/cortes/e-redes.
 *
 * @return void
 */
    public function testImportedOutages(): void {
        $this->withTenant($this->_tenant, function () {
            TableRegistry::get('Outages.OutageSubscriptions')->save(['email' => 'rita@exemplo.test', 'token_hash' => str_repeat('a', 64), 'confirmed_at' => gmdate('Y-m-d H:i:s')]);
            $tomorrow = gmdate('Y-m-d', time() + 86400);
            foreach (['0000-001' => '09:00:00', '0000-002' => '14:00:00', '0000-003' => '16:00:00'] as $postcode => $time) {
                TableRegistry::get('Outages.Outages')->save([
                    'kind' => 'electricity',
                    'area' => 'Código postal: ' . $postcode . '.',
                    'starts_at' => $tomorrow . ' ' . $time,
                    'ends_at' => $tomorrow . ' ' . substr_replace($time, '30', 3, 2),
                    'operator' => EredesImport::OPERATOR,
                    'source_url' => EredesImport::INFO_URL,
                    'published' => 0,
                    'source' => EredesImport::SOURCE,
                    'source_key' => hash('sha256', $postcode),
                    'review' => 'pending',
                    'source_seen_at' => gmdate('Y-m-d H:i:s'),
                ]);
            }
        });
        $byPostcode = fn (string $postcode) => $this->withTenant($this->_tenant, fn () => TableRegistry::get('Outages.Outages')->find()->where(['Outages.area LIKE' => '%' . $postcode . '%'])->first());

        $this->get(self::HOST, '/cortes');
        $this->assertStringContainsString('Sem cortes previstos.', $this->body(), 'Nothing before the approval.');

        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@cortes.example', 'password' => self::PASSWORD]]);
        $this->get(self::HOST, '/gestao');
        $this->assertSame(3, substr_count($this->body(), 'Corte por aprovar · '));
        $this->get(self::HOST, '/gestao/cortes?estado=por-aprovar');
        $this->assertStringContainsString('Por aprovar (3)', $this->body());
        $this->assertSame(3, substr_count($this->body(), '/aprovar"'));

        // Approved: published and emailed once.
        $first = $byPostcode('0000-001');
        $this->get(self::HOST, '/gestao/cortes/' . $first->id . '/aprovar');
        $this->assertSame(405, $this->statusCode(), 'POST only.');
        $count = count($this->sentEmails());
        $this->post(self::HOST, '/gestao/cortes/' . $first->id . '/aprovar');
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame(['approved', 1], [$byPostcode('0000-001')->review, (int)$byPostcode('0000-001')->published]);
        $this->assertCount($count + 1, $this->sentEmails());
        $emails = $this->sentEmails();
        $this->assertStringContainsString('Fonte: ' . EredesImport::ATTRIBUTION, end($emails)['body']);

        // Dismissed, with the button or by deleting.
        $second = $byPostcode('0000-002');
        $this->post(self::HOST, '/gestao/cortes/' . $second->id . '/recusar');
        $this->assertSame(303, $this->statusCode());
        $third = $byPostcode('0000-003');
        $this->get(self::HOST, '/gestao/cortes/' . $third->id . '/apagar');
        $this->assertStringContainsString('Recusar corte', $this->body());
        $this->post(self::HOST, '/gestao/cortes/' . $third->id . '/apagar');
        $this->assertSame(303, $this->statusCode());
        $this->assertSame(['dismissed', 'dismissed'], [$byPostcode('0000-002')->review, $byPostcode('0000-003')->review], 'Kept, so not imported again.');
        $this->get(self::HOST, '/gestao');
        $this->assertStringNotContainsString('Corte por aprovar', $this->body());

        // Where they come from.
        $this->get(self::HOST, '/gestao/cortes/e-redes');
        $this->assertSame(200, $this->statusCode());
        $this->post(self::HOST, '/gestao/cortes/e-redes', ['eredes_settings__main' => ['municipality' => '', 'parish' => 'Vale']]);
        $this->assertStringContainsString('Escreva o concelho', $this->body());
        $this->post(self::HOST, '/gestao/cortes/e-redes', ['eredes_settings__main' => ['municipality' => 'Concelho Exemplo', 'parish' => 'Vale']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame(['municipality' => 'Concelho Exemplo', 'parish' => 'Vale'], $this->withTenant($this->_tenant, fn () => array_intersect_key(EredesImport::settings(), ['municipality' => 1, 'parish' => 1])));

        // On the site: only the approved one, with the source.
        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->get(self::HOST, '/cortes');
        $this->assertStringContainsString('0000-001', $this->body());
        $this->assertStringNotContainsString('0000-002', $this->body());
        $this->assertStringContainsString('Fonte: E-REDES, Portal de Dados Abertos (CC BY 4.0).', $this->body());
    }

}
