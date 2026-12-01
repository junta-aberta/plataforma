<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Auth;

use App\Command\App as ConsoleCommand;
use App\Core\Audit\AuditLogger;
use App\Core\Auth\Actor;
use App\Core\Auth\LoginService;
use App\Core\Auth\PasswordSetup;
use App\Core\Auth\Permissions;
use App\Core\Auth\Roles;
use App\Core\Tenancy\Model\Entity\Tenant;
use InvalidArgumentException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\DatabaseTestCase;
use TestCase\MemorySession;

/**
 * Roles, per-module permissions, links to set the password and retention period of
 * the audit log.
 */
class AccountsTest extends DatabaseTestCase {

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Creates the tenant.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('contas');
    }

/**
 * Assigning and revoking roles is audited, with who did it.
 *
 * @return void
 */
    public function testRoleChangesAreAudited(): void {
        $account = $this->_account('papeis@exemplo.pt');
        $admin = $this->_account('admin@exemplo.pt');

        $this->withTenant($this->_tenant, function () use ($account, $admin) {
            Roles::assign((int)$account->id, Roles::STAFF, Actor::user($admin));
            Roles::assign((int)$account->id, Roles::STAFF, Actor::user($admin));
            $this->assertSame([Roles::STAFF], Roles::forUser((int)$account->id));
            Roles::revoke((int)$account->id, Roles::STAFF, Actor::user($admin));
            $this->assertSame([], Roles::forUser((int)$account->id));
        });

        $events = self::_connection()->fetchAllAssociative("SELECT action, actor_type, actor_id, details FROM audit_log WHERE action LIKE 'auth.role_%' ORDER BY id");
        $this->assertSame(['auth.role_assigned', 'auth.role_revoked'], array_column($events, 'action'), 'Assigning a role the user already has does not create an event.');
        $this->assertSame((string)$admin->id, $events[0]['actor_id']);
        $this->assertSame('user', $events[0]['actor_type']);
        $this->assertEquals(['user_id' => (int)$account->id, 'role' => 'staff'], json_decode($events[0]['details'], true));

        $this->expectException(InvalidArgumentException::class);
        $this->withTenant($this->_tenant, fn () => Roles::assign((int)$account->id, 'superuser', Actor::anonymous()));
    }

/**
 * Being staff is not enough for sensitive data (e.g. acao social): the module
 * permission is required, and granting/revoking it is audited.
 *
 * @return void
 */
    public function testRoleIsNotEnoughForSensitiveData(): void {
        $staffMember = $this->_account('funcionario@exemplo.pt');
        $actor = Actor::console(new ConsoleCommand());

        $this->withTenant($this->_tenant, function () use ($staffMember, $actor) {
            Roles::assign((int)$staffMember->id, Roles::STAFF, $actor);
            Roles::assign((int)$staffMember->id, Roles::EXECUTIVO, $actor);
            $this->assertFalse(Permissions::has((int)$staffMember->id, 'acao_social', 'view'));

            Permissions::grant((int)$staffMember->id, 'acao_social', 'view', $actor);
            $this->assertTrue(Permissions::has((int)$staffMember->id, 'acao_social', 'view'));
            $this->assertFalse(Permissions::has((int)$staffMember->id, 'acao_social', 'edit'));

            Permissions::revoke((int)$staffMember->id, 'acao_social', 'view', $actor);
            $this->assertFalse(Permissions::has((int)$staffMember->id, 'acao_social', 'view'));
        });

        $this->assertSame(
            ['auth.permission_granted', 'auth.permission_revoked'],
            self::_connection()->fetchFirstColumn("SELECT action FROM audit_log WHERE action LIKE 'auth.permission_%' ORDER BY id")
        );
    }

/**
 * A permission in one tenant is not valid in another.
 *
 * @return void
 */
    public function testPermissionsArePerTenant(): void {
        $account = $this->_account('perm@exemplo.pt');
        $this->withTenant($this->_tenant, fn () => Permissions::grant((int)$account->id, 'acao_social', 'view', Actor::anonymous()));
        $otherTenant = $this->createTenant('outra-contas');

        $this->assertFalse($this->withTenant($otherTenant, fn () => Permissions::has((int)$account->id, 'acao_social', 'view')));
    }

/**
 * Link to set the password: single use, with an expiry, with the policy applied;
 * afterwards the account can log in.
 *
 * @return void
 */
    public function testLinkToSetThePassword(): void {
        $account = $this->_account('nova@exemplo.pt');
        $token = $this->withTenant($this->_tenant, fn () => PasswordSetup::createToken((int)$account->id, Actor::console(new ConsoleCommand())));
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $token);
        $this->assertNotSame($token, self::_connection()->fetchOne('SELECT token_hash FROM account_tokens'), 'Only the hash is stored.');

        $this->withTenant($this->_tenant, function () use ($token) {
            $this->assertStringContainsString('12 caracteres', (string)PasswordSetup::setPassword($token, 'curta', '203.0.113.9'));
            $this->assertStringContainsString('fácil', (string)PasswordSetup::setPassword($token, 'aaaaaaaaaaaaaa', '203.0.113.9'));
            $this->assertStringContainsString('email', (string)PasswordSetup::setPassword($token, 'nova@exemplo.pt-2026', '203.0.113.9'));
            $this->assertNull(PasswordSetup::setPassword($token, 'uma frase longa e minha', '203.0.113.9'));
            $this->assertStringContainsString('já não é válido', (string)PasswordSetup::setPassword($token, 'outra frase longa e minha', '203.0.113.9'), 'Single use.');
        });

        $loggedIn = $this->withTenant($this->_tenant, fn () => (new LoginService())->login('nova@exemplo.pt', 'uma frase longa e minha', '203.0.113.9', new MemorySession()));
        $this->assertNotNull($loggedIn);

        // In another tenant the same token does not work.
        $otherToken = $this->withTenant($this->_tenant, fn () => PasswordSetup::createToken((int)$account->id, Actor::anonymous()));
        $otherTenant = $this->createTenant('outra-token');
        $this->assertNull($this->withTenant($otherTenant, fn () => PasswordSetup::userForToken($otherToken)));

        // An expired token does not work.
        self::_connection()->executeStatement("UPDATE account_tokens SET expires_at = '2000-01-01 00:00:00'");
        $this->assertNull($this->withTenant($this->_tenant, fn () => PasswordSetup::userForToken($otherToken)));
    }

/**
 * Retention period: login and 2FA failures older than 90 days are deleted; recent
 * ones and the other actions stay.
 *
 * @return void
 */
    public function testRetentionOfLoginFailures(): void {
        $now = time();
        $old = gmdate('Y-m-d H:i:s', $now - 91 * 86400);
        $recent = gmdate('Y-m-d H:i:s', $now - 89 * 86400);
        foreach ([['auth.login_failed', $old], ['auth.login_failed', $recent], ['auth.2fa_failed', $old], ['auth.login', $old], ['tenancy.without_scoping', $old]] as [$action, $created]) {
            self::_connection()->insert('audit_log', ['action' => $action, 'actor_type' => 'anonymous', 'actor_id' => '', 'reason' => 'teste', 'created' => $created]);
        }

        $deleted = AuditLogger::applyRetention($now);

        $this->assertSame(['auth.login_failed' => 1, 'auth.2fa_failed' => 1], $deleted);
        $this->assertEqualsCanonicalizing(
            ['auth.login_failed', 'auth.login', 'tenancy.without_scoping'],
            self::_connection()->fetchFirstColumn('SELECT action FROM audit_log')
        );
    }

/**
 * Creates an account (with an unknown password) in the test tenant.
 *
 * @param string $email Email.
 * @return \Nata\ORM\Entity
 */
    private function _account(string $email): Entity {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('Auth.Users')->save([
            'email' => $email,
            'name' => 'Conta de teste',
            'active' => 1,
        ]));
    }

}
