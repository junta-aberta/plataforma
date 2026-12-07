<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Command\App as ConsoleCommand;
use App\Core\Auth\Actor;
use App\Core\Auth\Permissions;
use App\Core\Auth\Roles;
use App\Core\Files\FileStorage;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Theme\SiteThemes;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * What only the junta admin does in /gestao: the management accounts (role,
 * module permissions, state) and the tenant's data (contacts, hours, colours,
 * coat of arms).
 */
class JuntaAdminHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'admin-junta.localhost';

/**
 * Password of the test accounts.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * A valid 1x1 PNG.
 *
 * @var string
 */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with a junta admin, a staff member and a fregues.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('admin-junta');
        $this->setFeatures($this->_tenant, ['services' => true]);
        $this->withTenant($this->_tenant, function () {
            $actor = Actor::console(new ConsoleCommand());
            foreach (['admin@junta.example' => Roles::JUNTA_ADMIN, 'staff@junta.example' => Roles::STAFF, 'ana@exemplo.test' => Roles::FREGUES] as $email => $role) {
                $account = TableRegistry::get('Auth.Users')->save([
                    'email' => $email,
                    'name' => ucfirst(strtok($email, '@')),
                    'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                    'active' => 1,
                ]);
                Roles::assign((int)$account->id, $role, $actor);
            }
        });
    }

/**
 * Only the junta admin sees and uses the accounts and the tenant's data.
 *
 * @return void
 */
    public function testOnlyTheJuntaAdmin(): void {
        $this->_login('staff@junta.example');
        $this->get(self::HOST, '/gestao');
        $this->assertStringNotContainsString('href="/gestao/utilizadores"', $this->body());
        $this->get(self::HOST, '/gestao/utilizadores');
        $this->assertSame(403, $this->statusCode());
        $this->get(self::HOST, '/gestao/freguesia');
        $this->assertSame(403, $this->statusCode());

        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->_login('admin@junta.example');
        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('href="/gestao/utilizadores"', $this->body());
        $this->assertStringContainsString('href="/gestao/freguesia"', $this->body());
    }

/**
 * Create, change and deactivate accounts; an existing fregues gets the role;
 * the admin cannot lock themselves out.
 *
 * @return void
 */
    public function testManagementAccounts(): void {
        $this->_login('admin@junta.example');
        $this->get(self::HOST, '/gestao/utilizadores/nova');
        $this->assertStringContainsString('Tratar pedidos com dados sensíveis', $this->body());
        $this->post(self::HOST, '/gestao/utilizadores/nova', ['user__staff' => [
            'name' => 'Rui Balcão',
            'email' => 'rui@junta.example',
            'role' => Roles::STAFF,
            'permissions' => ['services/restricted'],
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $rui = $this->_user('rui@junta.example');
        $this->assertNull($rui->password_hash);
        $this->_inTenant(function () use ($rui) {
            $this->assertSame([Roles::STAFF], Roles::forUser((int)$rui->id));
            $this->assertTrue(Permissions::has((int)$rui->id, 'services', 'restricted'));
        });
        $this->assertSame('rui@junta.example', $this->sentEmails()[0]['to']);
        $this->linkInLastEmail('/definir-palavra-passe/');

        // The same email again is refused; a fregues gets the role and keeps theirs.
        $this->post(self::HOST, '/gestao/utilizadores/nova', ['user__staff' => ['name' => 'Rui', 'email' => 'rui@junta.example', 'role' => Roles::STAFF]]);
        $this->assertStringContainsString('Esse email já tem uma conta de gestão.', $this->body());
        $this->post(self::HOST, '/gestao/utilizadores/nova', ['user__staff' => ['name' => 'Ana', 'email' => 'ana@exemplo.test', 'role' => Roles::EXECUTIVO]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $ana = $this->_user('ana@exemplo.test');
        $this->_inTenant(fn () => $this->assertEqualsCanonicalizing([Roles::FREGUES, Roles::EXECUTIVO], Roles::forUser((int)$ana->id)));
        $emails = $this->sentEmails();
        $this->assertStringContainsString('/entrar', end($emails)['body']);

        $this->get(self::HOST, '/gestao/utilizadores');
        $this->assertStringContainsString('Rui Balcão', $this->body());
        $this->assertStringNotContainsString('admin-junta.localhost/gestao/utilizadores/' . $ana->id, $this->body());

        // Rui becomes executivo, loses the permission and is deactivated.
        $this->post(self::HOST, '/gestao/utilizadores/' . $rui->id . '/editar', ['user__staff' => ['role' => Roles::EXECUTIVO]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->_inTenant(function () use ($rui) {
            $this->assertSame([Roles::EXECUTIVO], Roles::forUser((int)$rui->id));
            $this->assertFalse(Permissions::has((int)$rui->id, 'services', 'restricted'));
        });
        $this->assertSame(0, (int)$this->_user('rui@junta.example')->active);

        // The admin cannot demote nor deactivate themselves.
        $admin = $this->_user('admin@junta.example');
        $this->post(self::HOST, '/gestao/utilizadores/' . $admin->id . '/editar', ['user__staff' => ['role' => Roles::STAFF, 'active' => ['1']]]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Não pode tirar a si próprio', $this->body());
        $this->_inTenant(fn () => $this->assertSame([Roles::JUNTA_ADMIN], Roles::forUser((int)$admin->id)));
    }

/**
 * The tenant's data: contacts, hours, colours and a PNG coat of arms; an SVG
 * is refused.
 *
 * @return void
 */
    public function testTenantSettings(): void {
        $this->_login('admin@junta.example');
        $this->get(self::HOST, '/gestao/freguesia');
        $this->assertSame(200, $this->statusCode());
        $fields = [
            'name' => 'Freguesia de Teste Nova',
            'email' => 'geral@junta.example',
            'phone' => '200 000 001',
            'address' => 'Largo da Junta, 2',
            'opening_hours' => "Segunda a sexta: 9h00–12h30 e 14h00–17h30\nSábado: 9h00–12h00",
            'primary_color' => '#1d5c4a',
            'secondary_color' => '#b4632a',
        ];

        $this->postMultipart(self::HOST, '/gestao/freguesia', ['tenant__settings' => $fields], [
            'coat_of_arms' => [['name' => 'brasao.svg', 'type' => 'image/svg+xml', 'content' => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>']],
        ]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Só são aceites ficheiros PNG, JPG ou WebP.', $this->body());

        $this->postMultipart(self::HOST, '/gestao/freguesia', ['tenant__settings' => $fields], [
            'coat_of_arms' => [['name' => 'brasao.svg', 'type' => 'image/png', 'content' => base64_decode(self::PNG)]],
        ]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $tenant = TableRegistry::get('Tenancy.Tenants')->find()->where(['Tenants.id' => (int)$this->_tenant->id])->first();
        $this->assertSame('Freguesia de Teste Nova', $tenant->name);
        $this->assertSame('#1d5c4a', $tenant->primary_color);
        $this->assertSame([
            ['days' => 'Segunda a sexta', 'hours' => '9h00–12h30 e 14h00–17h30'],
            ['days' => 'Sábado', 'hours' => '9h00–12h00'],
        ], $tenant->openingHoursLines());
        $this->assertStringEndsWith('.png', (string)$tenant->coat_of_arms_path);
        $this->assertSame('admin-junta.localhost', $tenant->domain);

        $this->get(self::HOST, '/');
        $this->assertStringContainsString('Freguesia de Teste Nova', $this->body());
        // Each interval of the hours on one line (never broken in the middle).
        $this->assertStringContainsString('<span class="whitespace-nowrap">9h00–12h30</span> e <span class="whitespace-nowrap">14h00–17h30</span>', $this->body());
    }

/**
 * The style of the site and the cover photo: chosen in /gestao/freguesia (a
 * cover without a description is refused), shown on the home page, previewed
 * only by the junta admin (?estilo=), and the cover removed with its file.
 *
 * @return void
 */
    public function testSiteStyleAndCover(): void {
        $fields = [
            'name' => 'Freguesia de Teste',
            'primary_color' => '#1d5c4a',
            'secondary_color' => '#b4632a',
            'site_theme' => 'photo',
        ];
        $cover = ['image' => [['name' => 'capa.jpg', 'type' => 'image/jpeg', 'content' => self::_jpeg(1400, 788)]]];

        $this->_login('admin@junta.example');
        $this->get(self::HOST, '/gestao/freguesia');
        foreach (array_keys(SiteThemes::THEMES) as $key) {
            $this->assertStringContainsString('id="site-theme-' . $key . '" name="site_theme" value="' . $key . '"', $this->body());
            $this->assertStringContainsString('href="/?estilo=' . $key . '"', $this->body());
        }
        $this->assertStringContainsString('<legend class="text-l-bold">Fotografia de capa</legend>', $this->body());

        $this->postMultipart(self::HOST, '/gestao/freguesia', ['tenant__settings' => $fields], $cover);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Descreva a imagem ou marque-a como decorativa.', $this->body());
        $this->assertSame('classic', $this->_tenantRow()->site_theme);

        $this->postMultipart(self::HOST, '/gestao/freguesia', ['tenant__settings' => ['site_theme' => 'xpto'] + $fields + ['image_alt' => 'O largo da igreja']], $cover);
        $this->assertSame(200, $this->statusCode());
        $this->assertSame('classic', $this->_tenantRow()->site_theme);

        $this->postMultipart(self::HOST, '/gestao/freguesia', ['tenant__settings' => $fields + ['image_alt' => 'O largo da igreja', 'image_focus' => '50-100']], $cover);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $tenant = $this->_tenantRow();
        $this->assertSame('photo', $tenant->site_theme);
        $this->assertSame('O largo da igreja', $tenant->cover_alt);
        $this->assertSame(1400, (int)$tenant->cover_width);
        $this->assertSame(100, (int)$tenant->cover_focus_y);
        $coverFile = FileStorage::publicDir() . str_replace('/', DS, (string)$tenant->cover_path);
        $this->assertFileExists($coverFile);

        $this->get(self::HOST, '/');
        $this->assertStringContainsString('class="site site-theme-photo ', $this->body());
        $this->assertStringContainsString('<div class="home-hero">', $this->body());
        $this->assertStringContainsString('alt="O largo da igreja" class="home-hero-image" style="object-position: 50% 100%"', $this->body());
        $this->assertStringNotContainsString('theme-preview-banner', $this->body());

        // The junta admin previews another style; nobody else can.
        $this->get(self::HOST, '/?estilo=sober');
        $this->assertStringContainsString('class="site site-theme-sober ', $this->body());
        $this->assertStringContainsString('Pré-visualização do estilo «Sóbrio».', $this->body());
        $this->assertStringNotContainsString('home-hero', $this->body());
        $this->get(self::HOST, '/?estilo=xpto');
        $this->assertStringContainsString('class="site site-theme-photo ', $this->body());

        $this->_cookies = [];
        $this->_login('staff@junta.example');
        $this->get(self::HOST, '/?estilo=sober');
        $this->assertStringContainsString('class="site site-theme-photo ', $this->body());
        $this->assertStringNotContainsString('theme-preview-banner', $this->body());

        // Removing the cover: the photo style stays, on the primary colour.
        $this->_cookies = [];
        $this->_login('admin@junta.example');
        $this->postMultipart(self::HOST, '/gestao/freguesia', ['tenant__settings' => $fields + ['remove_image' => 1]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $tenant = $this->_tenantRow();
        $this->assertNull($tenant->cover_path);
        $this->assertNull($tenant->cover_alt);
        $this->assertFileDoesNotExist($coverFile);
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('<div class="home-hero has-no-cover">', $this->body());
    }

/**
 * The row of the test tenant, read again.
 *
 * @return \App\Core\Tenancy\Model\Entity\Tenant
 */
    private function _tenantRow(): Tenant {
        return TableRegistry::get('Tenancy.Tenants')->find()->where(['Tenants.id' => (int)$this->_tenant->id])->first();
    }

/**
 * A JPEG of the given size.
 *
 * @param int $width Width.
 * @param int $height Height.
 * @return string
 */
    private static function _jpeg(int $width, int $height): string {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int)imagecolorallocate($image, 90, 140, 70));
        ob_start();
        imagejpeg($image, null, 80);

        return (string)ob_get_clean();
    }

/**
 * Logs in.
 *
 * @param string $email Account.
 * @return void
 */
    private function _login(string $email): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => $email, 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode());
    }

/**
 * Account of the test tenant.
 *
 * @param string $email Email.
 * @return \Nata\ORM\Entity
 */
    private function _user(string $email): Entity {
        $user = $this->_inTenant(fn () => TableRegistry::get('Auth.Users')->find()->where(['Users.email' => $email])->first());
        $this->assertNotNull($user);

        return $user;
    }

/**
 * Runs code in the test tenant.
 *
 * @param callable $callback Code.
 * @return mixed
 */
    private function _inTenant(callable $callback): mixed {
        return $this->withTenant($this->_tenant, $callback);
    }

}
