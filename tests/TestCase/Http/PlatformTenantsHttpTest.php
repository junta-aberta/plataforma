<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Auth\Platform\Clock;
use App\Core\Auth\Platform\Totp;
use App\Core\Auth\Secrets;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Management of the freguesias in the platform administration, through real
 * requests: dashboard, list with filters, creation with the first junta admin,
 * the page of a freguesia, identification, modules, invitations, state and the
 * audit page. Every change is in the audit_log, with the platform administrator.
 */
class PlatformTenantsHttpTest extends HttpTestCase {

/**
 * Password of the test administrator.
 *
 * @var string
 */
    private const PASSWORD = 'administrador de teste longo';

/**
 * TOTP secret of the test administrator.
 *
 * @var string
 */
    private const SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

/**
 * Without a platform session, every page sends to the login; a tenant host
 * never serves them.
 *
 * @return void
 */
    public function testPagesNeedThePlatformLogin(): void {
        $tenant = $this->createTenant('sem-acesso');
        foreach (['/plataforma/freguesias', '/plataforma/freguesias/nova', '/plataforma/freguesias/' . $tenant->id, '/plataforma/auditoria'] as $path) {
            $this->get(self::PLATFORM_HOST, $path);
            $this->assertSame(302, $this->statusCode(), $path);
            $this->assertStringEndsWith('/plataforma/entrar', (string)$this->location(), $path);
        }
        $this->get('sem-acesso.localhost', '/plataforma/freguesias');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * Create a freguesia with modules and its first junta admin, see it on the
 * dashboard, the list and its page.
 *
 * @return void
 */
    public function testCreateWithTheFirstAdmin(): void {
        $this->_login();

        $this->get(self::PLATFORM_HOST, '/plataforma/freguesias/nova');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('<nav aria-label="Administração da plataforma"', $this->body());
        $this->assertMatchesRegularExpression('#href="/plataforma/freguesias" class="text-m-semibold" aria-current="page"#', $this->body());
        $this->assertStringContainsString('No máximo 100 caracteres.', $this->body(), 'The automatic descriptions of the core in pt-PT.');

        // The name without the email of the admin is refused, and nothing is created.
        $this->post(self::PLATFORM_HOST, '/plataforma/freguesias/nova', $this->_tenantData(['admin_email' => '']));
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Indique o email do administrador', $this->body());
        $this->assertFalse(TableRegistry::get('Tenancy.Tenants')->exists(['Tenants.slug' => 'nova-exemplo']));

        $this->post(self::PLATFORM_HOST, '/plataforma/freguesias/nova', $this->_tenantData());
        $this->assertSame(303, $this->statusCode());
        $tenant = TableRegistry::get('Tenancy.Tenants')->find()->where(['Tenants.slug' => 'nova-exemplo'])->first();
        $this->assertNotNull($tenant);
        $this->assertStringEndsWith('/plataforma/freguesias/' . $tenant->id, (string)$this->location());
        $this->assertSame('nova.example', $tenant->domain);
        $this->assertSame('0308', $tenant->concelho_code);

        $features = self::_connection()->fetchFirstColumn('SELECT feature FROM tenant_features WHERE tenant_id = ? AND enabled = 1 ORDER BY feature', [$tenant->id]);
        $this->assertSame(['events', 'news'], $features);

        $emails = $this->sentEmails();
        $this->assertSame('presidente@nova.example', end($emails)['to']);
        $this->assertStringContainsString('/definir-palavra-passe/', end($emails)['body']);
        $this->assertSame(1, (int)self::_connection()->fetchOne("SELECT COUNT(*) FROM user_roles WHERE tenant_id = ? AND role = 'junta_admin'", [$tenant->id]));
        $this->assertSame(1, (int)self::_connection()->fetchOne("SELECT COUNT(*) FROM audit_log WHERE action = 'tenancy.tenant_created' AND actor_type = 'platform_admin' AND tenant_id = ?", [$tenant->id]));

        $this->get(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Freguesia criada.', $this->body());
        $this->assertStringContainsString('presidente@nova.example', $this->body());
        $this->assertStringContainsString('Convite por aceitar', $this->body());
        $this->assertStringContainsString('<li>Notícias</li>', $this->body());
        $this->assertStringNotContainsString('ainda não tem administrador da junta', $this->body());

        $this->get(self::PLATFORM_HOST, '/plataforma/freguesias?q=nova');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Freguesia de Nova Exemplo', $this->body());
        $this->assertStringContainsString('2 de 13', $this->body());
        $this->get(self::PLATFORM_HOST, '/plataforma/freguesias?q=inexistente');
        $this->assertStringContainsString('Nenhuma freguesia corresponde aos filtros', $this->body());

        $this->get(self::PLATFORM_HOST, '/plataforma');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Freguesia de Nova Exemplo', $this->body());
        $this->assertStringContainsString('Freguesia criada', $this->body(), 'In the recent activity.');
    }

/**
 * A freguesia without a junta admin is flagged (list filter, page), and the
 * invitation fixes it.
 *
 * @return void
 */
    public function testWithoutAdminAndInvitation(): void {
        $tenant = $this->createTenant('sem-admin');
        $this->_login();

        $this->get(self::PLATFORM_HOST, '/plataforma/freguesias?estado=sem-administrador');
        $this->assertStringContainsString('Freguesia de Sem-admin', $this->body());
        $this->get(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id);
        $this->assertStringContainsString('ainda não tem administrador da junta', $this->body());

        $this->get(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id . '/contas/nova');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringNotContainsString('Permissões', $this->body(), 'Sensitive permissions are given by the junta admin.');
        $this->post(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id . '/contas/nova', ['user__staff' => [
            'name' => 'Ana Exemplo',
            'email' => 'ana@sem-admin.example',
            'role' => 'junta_admin',
        ]]);
        $this->assertSame(303, $this->statusCode());
        $emails = $this->sentEmails();
        $this->assertSame('ana@sem-admin.example', end($emails)['to']);
        $this->assertSame(1, (int)self::_connection()->fetchOne("SELECT COUNT(*) FROM audit_log WHERE action = 'auth.account_created' AND actor_type = 'platform_admin' AND tenant_id = ?", [$tenant->id]));

        $this->get(self::PLATFORM_HOST, '/plataforma/freguesias?estado=sem-administrador');
        $this->assertStringNotContainsString('Freguesia de Sem-admin', $this->body());

        // The same email again is refused.
        $this->post(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id . '/contas/nova', ['user__staff' => [
            'name' => 'Ana Exemplo',
            'email' => 'ana@sem-admin.example',
            'role' => 'staff',
        ]]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Esse email já tem uma conta de gestão.', $this->body());
    }

/**
 * Identification and modules: the slug and the domain stay unique; the changes
 * are audited with what changed.
 *
 * @return void
 */
    public function testEditAndModules(): void {
        $tenant = $this->createTenant('editar');
        $this->createTenant('ocupada');
        $this->_login();

        $this->get(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id . '/editar');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringNotContainsString('Cor principal', $this->body(), 'The colours belong to the junta.');

        $data = ['name' => 'Freguesia de Editar', 'slug' => 'editar', 'domain' => 'ocupada.localhost', 'concelho' => '', 'distrito' => '', 'concelho_code' => ''];
        $this->post(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id . '/editar', ['platform__tenant' => $data]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('já é de outra freguesia', $this->body());

        $data['domain'] = 'jf-editar.example';
        $data['concelho'] = 'Concelho Exemplo';
        $this->post(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id . '/editar', ['platform__tenant' => $data]);
        $this->assertSame(303, $this->statusCode());
        $saved = TableRegistry::get('Tenancy.Tenants')->get($tenant->id);
        $this->assertSame('jf-editar.example', $saved->domain);
        $this->assertSame('Concelho Exemplo', $saved->concelho);
        $this->assertSame('Dados da freguesia alterados: domain, concelho', self::_connection()->fetchOne("SELECT reason FROM audit_log WHERE action = 'tenancy.tenant_updated' AND tenant_id = ?", [$tenant->id]));

        $this->get(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id . '/modulos');
        $this->assertSame(200, $this->statusCode());
        $this->post(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id . '/modulos', ['platform__features' => ['confirm' => '1', 'features' => ['news', 'issues']]]);
        $this->assertSame(303, $this->statusCode());
        $features = self::_connection()->fetchFirstColumn('SELECT feature FROM tenant_features WHERE tenant_id = ? AND enabled = 1 ORDER BY feature', [$tenant->id]);
        $this->assertSame(['issues', 'news'], $features);
        $this->assertSame('Ativados: Notícias, Ocorrências.', self::_connection()->fetchOne("SELECT reason FROM audit_log WHERE action = 'tenancy.features_changed' AND tenant_id = ?", [$tenant->id]));

        // Every box unchecked: every module off.
        $this->post(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id . '/modulos', ['platform__features' => ['confirm' => '1']]);
        $this->assertSame(303, $this->statusCode());
        $this->assertSame(0, (int)self::_connection()->fetchOne('SELECT COUNT(*) FROM tenant_features WHERE tenant_id = ? AND enabled = 1', [$tenant->id]));
    }

/**
 * Deactivating needs the confirmation (POST with the CSRF token); the site stops
 * answering, and answers again when the freguesia is activated.
 *
 * @return void
 */
    public function testDeactivateAndActivate(): void {
        $tenant = $this->createTenant('estado');
        $this->get('estado.localhost', '/');
        $this->assertSame(200, $this->statusCode());
        $this->_login();

        $this->get(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id . '/estado');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Desativar a Freguesia de Estado?', $this->body());
        $this->post(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id . '/estado', [], false);
        $this->assertNotSame(303, $this->statusCode(), 'Without the CSRF token, nothing happens.');
        $this->assertSame(1, (int)TableRegistry::get('Tenancy.Tenants')->get($tenant->id)->active);

        $this->post(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id . '/estado');
        $this->assertSame(303, $this->statusCode());
        $this->assertSame(0, (int)TableRegistry::get('Tenancy.Tenants')->get($tenant->id)->active);
        $this->get('estado.localhost', '/');
        $this->assertSame(404, $this->statusCode());

        $this->get(self::PLATFORM_HOST, '/plataforma/freguesias?estado=desativadas');
        $this->assertStringContainsString('Freguesia de Estado', $this->body());

        $this->get(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id . '/estado');
        $this->post(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id . '/estado');
        $this->assertSame(303, $this->statusCode());
        $this->get('estado.localhost', '/');
        $this->assertSame(200, $this->statusCode());
        $this->assertSame(2, (int)self::_connection()->fetchOne("SELECT COUNT(*) FROM audit_log WHERE action IN ('tenancy.tenant_activated', 'tenancy.tenant_deactivated') AND tenant_id = ?", [$tenant->id]));
    }

/**
 * The audit page lists the entries with the filters by freguesia and by type.
 *
 * @return void
 */
    public function testAuditFilters(): void {
        $tenant = $this->createTenant('auditada');
        $this->_login();
        $this->get(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id . '/estado');
        $this->post(self::PLATFORM_HOST, '/plataforma/freguesias/' . $tenant->id . '/estado');

        // The list records a global access (the counts).
        $this->get(self::PLATFORM_HOST, '/plataforma/freguesias');
        $this->get(self::PLATFORM_HOST, '/plataforma/auditoria');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Freguesia desativada', $this->body());
        $this->assertStringContainsString('Entrada', $this->body());
        $this->assertStringContainsString('Administrador de teste', $this->body());
        $this->assertStringNotContainsString('<td>Acesso global</td>', $this->body(), 'Read accesses only with «Tudo».');
        $this->get(self::PLATFORM_HOST, '/plataforma/auditoria?tipo=tudo');
        $this->assertMatchesRegularExpression('#<td>\s*Acesso global\s*#', $this->body());

        $this->get(self::PLATFORM_HOST, '/plataforma/auditoria?freguesia=' . $tenant->id . '&tipo=freguesias');
        $this->assertStringContainsString('Freguesia desativada', $this->body());
        $this->assertStringNotContainsString('<td>Entrada', $this->body());

        $this->get(self::PLATFORM_HOST, '/plataforma/auditoria?freguesia=plataforma&tipo=entradas');
        $this->assertStringNotContainsString('Freguesia desativada', $this->body());
        $this->assertMatchesRegularExpression('#<td>\s*Entrada\s*#', $this->body());
    }

/**
 * Fields of the creation form.
 *
 * @param array $overrides Fields to change.
 * @return array
 */
    private function _tenantData(array $overrides = []): array {
        return ['platform__tenant' => $overrides + [
            'name' => 'Freguesia de Nova Exemplo',
            'domain' => 'Nova.Example',
            'slug' => 'nova-exemplo',
            'concelho' => 'Concelho Exemplo',
            'distrito' => 'Distrito Exemplo',
            'concelho_code' => '0308',
            'email' => 'geral@nova.example',
            'phone' => '200 000 009',
            'address' => 'Largo da Junta, 1',
            'primary_color' => '#1f5f8b',
            'secondary_color' => '#8b3a1f',
            'features' => ['news', 'events'],
            'admin_name' => 'Presidente Exemplo',
            'admin_email' => 'presidente@nova.example',
        ]];
    }

/**
 * Logs in the test platform administrator (password and TOTP code).
 *
 * @return void
 */
    private function _login(): void {
        TableRegistry::get('Auth.PlatformAdmins')->save([
            'email' => 'admin@exemplo.pt',
            'name' => 'Administrador de teste',
            'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
            'active' => 1,
            'totp_secret' => Secrets::encrypt(self::SECRET),
            'totp_confirmed_at' => '2026-11-01 00:00:00',
            'recovery_codes' => [],
        ]);
        $this->get(self::PLATFORM_HOST, '/plataforma/entrar');
        $this->post(self::PLATFORM_HOST, '/plataforma/entrar', ['platform__login' => ['email' => 'admin@exemplo.pt', 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode());
        $this->post(self::PLATFORM_HOST, '/plataforma/verificar', ['platform__code' => ['code' => (new Totp(new Clock(time())))->currentCode(self::SECRET)]]);
        $this->assertSame(303, $this->statusCode());
    }

}
