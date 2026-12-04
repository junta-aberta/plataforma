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
            'area' => 'Rua do Rio e Largo da Igreja',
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
        $this->assertStringContainsString('Rua do Rio e Largo da Igreja', end($emails)['body']);
        $this->get(self::HOST, '/gestao/cortes');
        $this->assertStringContainsString('enviado por email a 1 pessoa', $this->body());

        // Saving it again does not email it again.
        $outage = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Outages.Outages')->find()->first());
        $count = count($this->sentEmails());
        $this->get(self::HOST, '/gestao/cortes/' . $outage->id . '/editar');
        $this->post(self::HOST, '/gestao/cortes/' . $outage->id . '/editar', ['outage__main' => [
            'kind' => 'water',
            'area' => 'Rua do Rio e Largo da Igreja',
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
        $this->get(self::HOST, '/cortes');
        $this->assertStringContainsString('Rua do Rio e Largo da Igreja', $this->body());

        // The link of the notice cancels the subscription.
        $emails = $this->sentEmails();
        $this->assertSame(1, preg_match('#/cortes/inscricao/[A-Za-z0-9_-]{43}#', end($emails)['body'], $match));
        $this->post(self::HOST, $match[0], ['cancel' => '1']);
        $this->assertSame(303, $this->statusCode());
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Outages.OutageSubscriptions')->find()->count()));
    }

}
