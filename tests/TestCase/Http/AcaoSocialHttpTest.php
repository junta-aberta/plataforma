<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use AcaoSocial\Service\Households;
use App\Command\App as ConsoleCommand;
use App\Core\Auth\Actor;
use App\Core\Auth\Permissions;
use App\Core\Auth\Roles;
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * The acao social through real requests: a process with its household, the
 * supports and the contacts, the figures of the year, closing it, each
 * opening in the audit log; only with the permission (not the role), view
 * without edit, another freguesia's process out of reach, 404 with the
 * feature off; the closed processes deleted after the period.
 */
class AcaoSocialHttpTest extends HttpTestCase {

/**
 * Password of the test accounts.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * Host of the freguesia.
 *
 * @var string
 */
    private const HOST = 'social.localhost';

/**
 * Host of the other freguesia.
 *
 * @var string
 */
    private const OTHER_HOST = 'outra-social.localhost';

/**
 * The freguesia.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * The other freguesia.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_otherTenant;

/**
 * Two freguesias with the feature: a staff account that edits, one that only
 * views, one without permission and an administrator without permission.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('social', ['domain' => self::HOST]);
        $this->_otherTenant = $this->createTenant('outra-social', ['domain' => self::OTHER_HOST]);
        foreach ([$this->_tenant, $this->_otherTenant] as $tenant) {
            $this->setFeatures($tenant, ['acao_social' => true]);
            $this->_account($tenant, 'tecnica@social.example', Roles::STAFF, ['edit']);
            $this->_account($tenant, 'consulta@social.example', Roles::STAFF, ['view']);
            $this->_account($tenant, 'balcao@social.example', Roles::STAFF, []);
            $this->_account($tenant, 'admin@social.example', Roles::JUNTA_ADMIN, []);
        }
    }

/**
 * A process: the household (a wrong year refused), a support with its
 * value, a contact, the figures, closed.
 *
 * @return void
 */
    public function testProcessSupportsContactsAndFigures(): void {
        $today = (new DateTimeImmutable('now', new DateTimeZone('Europe/Lisbon')))->format('Y-m-d');
        $this->_login(self::HOST, 'tecnica@social.example');
        $this->get(self::HOST, '/gestao/acao-social/novo');
        $this->assertSame(200, $this->statusCode());
        $fields = ['holder_name' => 'Maria Fictícia', 'nif' => '123456789', 'members_text' => "Rui Fictício; filho; 15\nAna Fictícia; filha; 2016", 'monthly_income' => '820,50', 'opened_on' => $today, 'status' => 'open'];
        $this->post(self::HOST, '/gestao/acao-social/novo', ['household__main' => $fields]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Linha 1: o ano de nascimento', $this->body());
        $fields['members_text'] = "Rui Fictício; filho; 2014\nAna Fictícia; filha; 2016";
        $this->post(self::HOST, '/gestao/acao-social/novo', ['household__main' => $fields]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $household = $this->_household();
        $this->assertSame(1, (int)$household->number);
        $this->assertSame('820.50', number_format((float)$household->monthly_income, 2, '.', ''));
        $this->assertCount(2, Households::members($household->members));

        $this->get(self::HOST, '/gestao/acao-social/' . $household->id);
        $this->assertStringContainsString('3 pessoas', $this->body());
        $this->assertStringContainsString('Rui Fictício, filho (2014)', $this->body());
        $this->assertSame(1, $this->_audits('acao_social.viewed'));

        $this->post(self::HOST, '/gestao/acao-social/' . $household->id, ['support__main' => ['kind' => 'food', 'given_on' => $today, 'description' => 'Cabaz de Natal', 'amount' => 'muito']]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Escreva um valor em euros', $this->body());
        $this->post(self::HOST, '/gestao/acao-social/' . $household->id, ['support__main' => ['kind' => 'food', 'given_on' => $today, 'description' => 'Cabaz de Natal', 'amount' => '25,50']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->post(self::HOST, '/gestao/acao-social/' . $household->id, ['support__main' => ['kind' => 'school', 'given_on' => $today, 'amount' => '']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->post(self::HOST, '/gestao/acao-social/' . $household->id, ['contact__main' => ['kind' => 'home_visit', 'happened_on' => $today, 'notes' => 'Casa sem aquecimento.']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/gestao/acao-social/' . $household->id);
        $this->assertStringContainsString('Cabaz de Natal', $this->body());
        $this->assertStringContainsString('25,50 €', $this->body());
        $this->assertStringContainsString('Casa sem aquecimento.', $this->body());

        $this->get(self::HOST, '/gestao/acao-social/numeros?ano=' . substr($today, 0, 4));
        $body = $this->body();
        $this->assertStringContainsString('Alimentação (cabaz, refeições)</th><td>1</td><td>1</td><td>25,50 €', $body);
        $this->assertStringContainsString('Total</th><td>2</td><td>1</td><td>25,50 €', $body);
        $this->assertStringNotContainsString('Maria Fictícia', $body, 'No names.');

        $school = $this->withTenant($this->_tenant, fn () => TableRegistry::get('AcaoSocial.AcaoSocialSupports')->find()->andWhere(['AcaoSocialSupports.kind' => 'school'])->first());
        $this->post(self::HOST, '/gestao/acao-social/apoio/' . $school->id . '/apagar', []);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame(1, $this->withTenant($this->_tenant, fn (): int => TableRegistry::get('AcaoSocial.AcaoSocialSupports')->find()->count()));

        $this->post(self::HOST, '/gestao/acao-social/' . $household->id . '/editar', ['household__main' => ['status' => 'closed', 'closed_reason' => 'Situação resolvida'] + $fields]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame($today, Households::ymd($this->_household()->closed_on));
        $this->get(self::HOST, '/gestao/acao-social');
        $this->assertStringNotContainsString('Maria Fictícia', $this->body());
        $this->get(self::HOST, '/gestao/acao-social?estado=encerrados');
        $this->assertStringContainsString('Maria Fictícia', $this->body());
    }

/**
 * Only with the permission: not staff, not the administrator; view without
 * edit; another freguesia's process out of reach; 404 with the feature off.
 *
 * @return void
 */
    public function testPermissionsIsolationAndFeature(): void {
        $id = (int)$this->withTenant($this->_tenant, fn () => TableRegistry::get('AcaoSocial.AcaoSocialHouseholds')->save(['number' => 1, 'holder_name' => 'Nome Reservado', 'opened_on' => '2026-12-01', 'status' => 'open'])->id);
        foreach (['balcao@social.example', 'admin@social.example'] as $email) {
            $this->_login(self::HOST, $email);
            $this->get(self::HOST, '/gestao/acao-social');
            $this->assertSame(403, $this->statusCode(), $email);
            $this->get(self::HOST, '/gestao/acao-social/' . $id);
            $this->assertSame(403, $this->statusCode(), $email);
            $this->assertStringNotContainsString('Nome Reservado', $this->body());
        }

        $this->_login(self::HOST, 'consulta@social.example');
        $this->get(self::HOST, '/gestao/acao-social/' . $id);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Nome Reservado', $this->body());
        $this->assertStringNotContainsString('Registar um apoio', $this->body());
        $this->get(self::HOST, '/gestao/acao-social/novo');
        $this->assertSame(403, $this->statusCode());
        $this->post(self::HOST, '/gestao/acao-social/' . $id, ['support__main' => ['kind' => 'food', 'given_on' => '2026-12-01']]);
        $this->assertSame(405, $this->statusCode());

        $this->_login(self::OTHER_HOST, 'tecnica@social.example');
        $this->get(self::OTHER_HOST, '/gestao/acao-social/' . $id);
        $this->assertSame(404, $this->statusCode());

        $this->setFeatures($this->_otherTenant, ['acao_social' => false]);
        $this->get(self::OTHER_HOST, '/gestao/acao-social');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * The closed processes are deleted after the period, with their supports.
 *
 * @return void
 */
    public function testPurge(): void {
        $this->withTenant($this->_tenant, function (): void {
            $table = TableRegistry::get('AcaoSocial.AcaoSocialHouseholds');
            $old = $table->save(['number' => 1, 'holder_name' => 'Antigo', 'opened_on' => '2018-01-01', 'status' => 'closed', 'closed_on' => '2020-06-01']);
            TableRegistry::get('AcaoSocial.AcaoSocialSupports')->save(['household_id' => (int)$old->id, 'kind' => 'food', 'given_on' => '2019-01-01']);
            $table->save(['number' => 2, 'holder_name' => 'Recente', 'opened_on' => '2023-01-01', 'status' => 'closed', 'closed_on' => '2025-06-01']);
            $table->save(['number' => 3, 'holder_name' => 'Aberto', 'opened_on' => '2015-01-01', 'status' => 'open']);
        });
        $this->assertSame(1, $this->withTenant($this->_tenant, fn (): int => Households::purge(5, '2026-12-11')));
        $this->assertSame(0, $this->withTenant($this->_tenant, fn (): int => TableRegistry::get('AcaoSocial.AcaoSocialSupports')->find()->count()));
        $this->assertSame(2, $this->withTenant($this->_tenant, fn (): int => TableRegistry::get('AcaoSocial.AcaoSocialHouseholds')->find()->count()));
    }

/**
 * The (last) process of the freguesia.
 *
 * @return \Nata\ORM\Entity
 */
    private function _household() {
        $household = $this->withTenant($this->_tenant, fn () => TableRegistry::get('AcaoSocial.AcaoSocialHouseholds')->find()->order(['AcaoSocialHouseholds.id' => 'DESC'])->first());
        $this->assertNotNull($household);

        return $household;
    }

/**
 * How many entries of an action the audit log has for the freguesia.
 *
 * @param string $action Action.
 * @return int
 */
    private function _audits(string $action): int {
        return TableRegistry::get('Audit.AuditLog')->find()->where(['AuditLog.action' => $action, 'AuditLog.tenant_id' => (int)$this->_tenant->id])->count();
    }

/**
 * Logs in.
 *
 * @param string $host Host.
 * @param string $email Account.
 * @return void
 */
    private function _login(string $host, string $email): void {
        $this->_cookies = [];
        $this->get($host, '/entrar');
        $this->post($host, '/entrar', ['auth__login' => ['email' => $email, 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode(), 'Login on ' . $host);
    }

/**
 * Creates an account with a role and permissions of the acao social.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia.
 * @param string $email Email.
 * @param string $role Role.
 * @param array<int, string> $permissions view, edit.
 * @return void
 */
    private function _account(Tenant $tenant, string $email, string $role, array $permissions): void {
        $this->withTenant($tenant, function () use ($email, $role, $permissions): void {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => $email,
                'name' => 'Conta de teste',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            $actor = Actor::console(new ConsoleCommand());
            Roles::assign((int)$account->id, $role, $actor);
            foreach ($permissions as $permission) {
                Permissions::grant((int)$account->id, Households::MODULE, $permission, $actor);
            }
        });
    }

}
