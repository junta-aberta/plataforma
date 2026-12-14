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
use DateTimeImmutable;
use DateTimeZone;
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
            'primary_color' => '#1d5c4a',
            'secondary_color' => '#b4632a',
        ];

        $this->postMultipart(self::HOST, '/gestao/freguesia', ['tenant__settings' => $fields], [
            'coat_of_arms' => [['name' => 'brasao.svg', 'type' => 'image/svg+xml', 'content' => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>']],
        ]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Só são aceites ficheiros JPG, PNG ou WebP.', $this->body());

        $this->postMultipart(self::HOST, '/gestao/freguesia', ['tenant__settings' => $fields], [
            'coat_of_arms' => [['name' => 'brasao.svg', 'type' => 'image/png', 'content' => base64_decode(self::PNG)]],
        ]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $tenant = TableRegistry::get('Tenancy.Tenants')->find()->where(['Tenants.id' => (int)$this->_tenant->id])->first();
        $this->assertSame('Freguesia de Teste Nova', $tenant->name);
        $this->assertSame('#1d5c4a', $tenant->primary_color);
        $this->assertStringEndsWith('.png', (string)$tenant->coat_of_arms_path);
        $this->assertSame('admin-junta.localhost', $tenant->domain);

        $this->get(self::HOST, '/');
        $this->assertStringContainsString('Freguesia de Teste Nova', $this->body());
    }

/**
 * The pages on social networks: an address of another site is refused; the
 * saved ones are shown in the footer (logo and name) and as sameAs in the
 * JSON-LD; emptied, they disappear.
 *
 * @return void
 */
    public function testSocialLinks(): void {
        $this->_login('admin@junta.example');
        $this->get(self::HOST, '/gestao/freguesia');
        $this->assertStringContainsString('name="tenant__settings[social_facebook]"', $this->body());
        $fields = [
            'name' => 'Freguesia de Teste',
            'primary_color' => '#1d5c4a',
            'secondary_color' => '#b4632a',
        ];

        $this->postMultipart(self::HOST, '/gestao/freguesia', ['tenant__settings' => $fields + ['social_facebook' => 'https://facebook.example/freguesia']]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Escreva o endereço da página da freguesia no Facebook, começado por https://.', $this->body());

        $this->postMultipart(self::HOST, '/gestao/freguesia', ['tenant__settings' => $fields + [
            'social_facebook' => 'facebook.com/freguesia-de-teste-junta-aberta',
            'social_youtube' => ' https://www.youtube.com/@freguesia-de-teste-junta-aberta ',
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $tenant = TableRegistry::get('Tenancy.Tenants')->find()->where(['Tenants.id' => (int)$this->_tenant->id])->first();
        $this->assertSame(['facebook' => 'https://facebook.com/freguesia-de-teste-junta-aberta', 'youtube' => 'https://www.youtube.com/@freguesia-de-teste-junta-aberta'], array_column($tenant->socialLinks(), 'url', 'network'));

        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->get(self::HOST, '/');
        $body = $this->body();
        $this->assertStringContainsString('<h2 id="footer-social" class="site-footer-subtitle">Siga-nos</h2>', $body);
        $this->assertStringContainsString('<a href="https://facebook.com/freguesia-de-teste-junta-aberta" class="social-link" rel="me noopener">', $body);
        $this->assertStringContainsString('<span>YouTube</span><span class="sr-only"> (página da freguesia)</span>', $body);
        $this->assertStringContainsString('"sameAs":["https://facebook.com/freguesia-de-teste-junta-aberta","https://www.youtube.com/@freguesia-de-teste-junta-aberta"]', $body);

        $this->_login('admin@junta.example');
        $this->get(self::HOST, '/gestao/freguesia');
        $this->assertStringContainsString('value="https://www.youtube.com/@freguesia-de-teste-junta-aberta"', $this->body());
        $this->postMultipart(self::HOST, '/gestao/freguesia', ['tenant__settings' => $fields + ['social_facebook' => '', 'social_youtube' => '']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('Siga-nos', $this->body());
    }

/**
 * Opening hours (/gestao/horario): only the junta admin; the week is checked
 * (a period needs both times, closes after it opens, the two do not overlap)
 * and shown in the footer, consecutive equal days together; a special day
 * replaces the week (closed or other hours) and is deleted.
 *
 * @return void
 */
    public function testOpeningHours(): void {
        $this->_login('staff@junta.example');
        $this->get(self::HOST, '/gestao/horario');
        $this->assertSame(403, $this->statusCode());
        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);

        $this->_login('admin@junta.example');
        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('href="/gestao/horario"', $this->body(), 'In the menu «Configuração».');
        $this->get(self::HOST, '/gestao/horario');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('name="hours[1][0][opens]"', $this->body());

        $week = [];
        foreach ([1, 2, 3, 4, 5] as $weekday) {
            $week[$weekday] = [['opens' => '09:00', 'closes' => '12:30'], ['opens' => '14:00', 'closes' => '17:30']];
        }
        $refused = $week;
        $refused[2][1] = ['opens' => '14:00', 'closes' => ''];
        $refused[3][0] = ['opens' => '12:00', 'closes' => '09:00'];
        $refused[4][1] = ['opens' => '12:00', 'closes' => '17:30'];
        $this->post(self::HOST, '/gestao/horario', ['hours' => $refused, 'note' => '']);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Escreva a hora a que abre e a hora a que fecha.', $this->body());
        $this->assertStringContainsString('A hora de fecho tem de ser depois da hora de abertura.', $this->body());
        $this->assertStringContainsString('Os dois períodos não se podem sobrepor.', $this->body());
        $this->assertStringContainsString('value="12:00"', $this->body(), 'What was typed is shown again.');

        $week[6] = [['opens' => '09:00', 'closes' => '12:00'], ['opens' => '00:00', 'closes' => '00:00']];
        $this->post(self::HOST, '/gestao/horario', ['hours' => $week, 'note' => 'Em agosto, só de manhã.']);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $tenant = TableRegistry::get('Tenancy.Tenants')->find()->where(['Tenants.id' => (int)$this->_tenant->id])->first();
        $hours = $tenant->openingHours();
        $this->assertSame([['09:00', '12:30'], ['14:00', '17:30']], $hours->week()[1]);
        $this->assertSame([['09:00', '12:00']], $hours->week()[6], '00:00 to 00:00 is no period.');
        $this->assertSame([], $hours->week()[7]);
        $this->assertSame('Em agosto, só de manhã.', $hours->note());

        $this->get(self::HOST, '/');
        $body = $this->body();
        $this->assertStringContainsString('<dt>Segunda a sexta', $body);
        // Each period on one line (never broken in the middle).
        $this->assertStringContainsString('<span class="whitespace-nowrap">9h00–12h30</span> e <span class="whitespace-nowrap">14h00–17h30</span>', $body);
        $this->assertStringContainsString('<dt>Sábado', $body);
        $this->assertStringContainsString('<dt>Domingo', $body);
        $this->assertStringContainsString('Em agosto, só de manhã.', $body);
        // The footer in the words of the bar «agora» (the same OpeningHours::now()).
        $this->assertMatchesRegularExpression('#<span class="opening-status-headline">Junta (aberta|fechada|encerrada hoje)</span>( <span class="opening-status-detail"><span class="opening-status-separator">· </span>(fecha|abre|reabre) [^<]+</span>)?#u', $body);
        // Open or closed in the bar «agora», linked to the hours in the footer.
        $this->assertMatchesRegularExpression('#<a class="now-bar-link" href="\#horario">\s*<span class="now-bar-dot is-(open|closed|closed_today)" aria-hidden="true"></span>\s*<span class="now-bar-wide"><span class="now-bar-text">Junta <strong>(aberta|fechada|encerrada hoje)</strong></span>#u', $body);
        $this->assertStringNotContainsString('header-hours', $body);
        $this->assertStringContainsString('<section id="horario"', $body);
        // The same hours as structured data, for search engines.
        $this->assertMatchesRegularExpression('#<script type="application/ld\+json">(.+?)</script>#', $body);
        preg_match('#<script type="application/ld\+json">(.+?)</script>#', $body, $match);
        $jsonLd = json_decode($match[1], true);
        $this->assertSame('GovernmentOffice', $jsonLd['@type']);
        $this->assertSame((string)$this->_tenant->name, $jsonLd['name']);
        $this->assertSame(['opens' => '09:00', 'closes' => '12:00'], array_intersect_key($jsonLd['openingHoursSpecification'][2], ['opens' => 1, 'closes' => 1]));
        $this->assertSame(['https://schema.org/Saturday'], $jsonLd['openingHoursSpecification'][2]['dayOfWeek']);

        // A special day tomorrow: refused without a name, then closed; shown in the footer.
        $tomorrow = (new DateTimeImmutable('tomorrow', new DateTimeZone('Europe/Lisbon')))->format('Y-m-d');
        $this->post(self::HOST, '/gestao/horario/dias-especiais', ['date' => $tomorrow, 'label' => '', 'closed' => '1']);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Escreva o motivo', $this->body());
        $this->post(self::HOST, '/gestao/horario/dias-especiais', ['date' => $tomorrow, 'label' => 'Formação do pessoal', 'closed' => '1']);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('<span class="opening-exception-reason">Formação do pessoal</span> (encerrado)', $this->body());
        // The same terms in the management.
        $this->get(self::HOST, '/gestao/horario');
        $this->assertStringContainsString('Alterações de horário', $this->body());
        $this->assertStringContainsString('<span class="status-badge">Encerrado</span>', $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('{"@type":"OpeningHoursSpecification","validFrom":"' . $tomorrow . '","validThrough":"' . $tomorrow . '","opens":"00:00","closes":"00:00"}', $this->body());

        // The same date again: other hours, the same row.
        $this->post(self::HOST, '/gestao/horario/dias-especiais', ['date' => $tomorrow, 'label' => 'Formação do pessoal', 'opens_0' => '14:00', 'closes_0' => '16:00']);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $days = $this->_inTenant(fn () => TableRegistry::get('Hours.SpecialDays')->find()->toArray());
        $this->assertCount(1, $days);
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('<span class="opening-exception-reason">Formação do pessoal</span> (<span class="whitespace-nowrap">14h00–16h00</span>)', $this->body());

        $this->get(self::HOST, '/gestao/horario');
        $this->post(self::HOST, '/gestao/horario/dias-especiais/' . $days[0]->id . '/apagar');
        $this->assertSame(303, $this->statusCode());
        $this->assertSame(0, $this->_inTenant(fn () => TableRegistry::get('Hours.SpecialDays')->find()->count()));
    }


/**
 * The style of the site and the cover photo: chosen in /gestao/freguesia (a
 * cover without a description is refused), the photo at the top of the home
 * page in every style (its description only as the alternative text, the
 * caption only when written), the style previewed only by the junta admin
 * (?estilo=), and the cover removed with its file and caption.
 *
 * @return void
 */
    public function testSiteStyleAndCover(): void {
        $fields = [
            'name' => 'Freguesia de Teste',
            'primary_color' => '#1d5c4a',
            'secondary_color' => '#b4632a',
            'site_theme' => 'dark',
        ];
        $cover = ['image' => [['name' => 'capa.jpg', 'type' => 'image/jpeg', 'content' => self::_jpeg(1400, 788)]]];

        $this->_login('admin@junta.example');
        $this->get(self::HOST, '/gestao/freguesia');
        foreach (array_keys(SiteThemes::THEMES) as $key) {
            $this->assertStringContainsString('id="site-theme-' . $key . '" name="tenant__settings[site_theme]" value="' . $key . '"', $this->body());
            $this->assertStringContainsString('href="/?estilo=' . $key . '"', $this->body());
        }
        $this->assertStringContainsString('<legend class="text-l-bold">Fotografia de capa</legend>', $this->body());

        $this->postMultipart(self::HOST, '/gestao/freguesia', ['tenant__settings' => $fields], $cover);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Descreva a imagem ou marque-a como decorativa.', $this->body());
        $this->assertSame('light', $this->_tenantRow()->site_theme);

        $this->postMultipart(self::HOST, '/gestao/freguesia', ['tenant__settings' => ['site_theme' => 'xpto'] + $fields + ['image_alt' => 'O largo da igreja']], $cover);
        $this->assertSame(200, $this->statusCode());
        $this->assertSame('light', $this->_tenantRow()->site_theme);

        $this->postMultipart(self::HOST, '/gestao/freguesia', ['tenant__settings' => $fields + ['image_alt' => 'O largo da igreja', 'image_focus' => '50-100']], $cover);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $tenant = $this->_tenantRow();
        $this->assertSame('dark', $tenant->site_theme);
        $this->assertNull($tenant->cover_caption);
        $this->assertSame('O largo da igreja', $tenant->cover_alt);
        $this->assertSame(1400, (int)$tenant->cover_width);
        $this->assertSame(100, (int)$tenant->cover_focus_y);
        $coverFile = FileStorage::publicDir() . str_replace('/', DS, (string)$tenant->cover_path);
        $this->assertFileExists($coverFile);

        $this->get(self::HOST, '/');
        $this->assertStringContainsString('class="site site-theme-dark ', $this->body());
        $this->assertStringContainsString('alt="O largo da igreja" class="home-hero-image" style="object-position: 50% 100%"', $this->body());
        $this->assertStringNotContainsString('home-hero-caption', $this->body(), 'The description is not a caption.');
        // The blurred sides on wide screens: the same photo, decorative, with the same srcset and sizes (one download).
        $this->assertMatchesRegularExpression('#<div class="home-hero-fill" aria-hidden="true"><img [^>]*alt="" class="home-hero-fill-image"#', $this->body());
        preg_match_all('#<img src="[^"]+" srcset="([^"]+)" sizes="([^"]+)"[^>]*class="home-hero-(?:fill-)?image"#', $this->body(), $images);
        $this->assertCount(2, $images[1]);
        $this->assertSame($images[1][0], $images[1][1]);
        $this->assertSame('(min-width: 1280px) 1216px, 100vw', $images[2][0]);
        $this->assertSame($images[2][0], $images[2][1]);
        $this->assertMatchesRegularExpression('#<div class="home-hero-frame" style="--photo-width: \d+px">#', $this->body(), 'Never wider than the photo.');
        $this->assertStringNotContainsString('theme-preview-banner', $this->body());

        // The caption, written by the junta, over the photo.
        $this->postMultipart(self::HOST, '/gestao/freguesia', ['tenant__settings' => $fields + ['image_alt' => 'O largo da igreja', 'image_focus' => '50-100', 'cover_caption' => 'Largo da Igreja']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('<p class="home-hero-caption">Largo da Igreja</p>', $this->body());

        // The junta admin previews another style; nobody else can.
        $this->get(self::HOST, '/?estilo=light');
        $this->assertStringContainsString('class="site site-theme-light ', $this->body());
        $this->assertStringContainsString('Pré-visualização do estilo «Claro».', $this->body());
        $this->assertStringContainsString('class="home-hero-image"', $this->body(), 'The same top in every style.');
        $this->get(self::HOST, '/?estilo=xpto');
        $this->assertStringContainsString('class="site site-theme-dark ', $this->body());

        $this->_cookies = [];
        $this->_login('staff@junta.example');
        $this->get(self::HOST, '/?estilo=light');
        $this->assertStringContainsString('class="site site-theme-dark ', $this->body());
        $this->assertStringNotContainsString('theme-preview-banner', $this->body());

        // Removing the cover: the illustration, and the caption goes too.
        $this->_cookies = [];
        $this->_login('admin@junta.example');
        $this->postMultipart(self::HOST, '/gestao/freguesia', ['tenant__settings' => $fields + ['remove_image' => 1]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $tenant = $this->_tenantRow();
        $this->assertNull($tenant->cover_path);
        $this->assertNull($tenant->cover_alt);
        $this->assertNull($tenant->cover_caption);
        $this->assertFileDoesNotExist($coverFile);
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('class="home-hero-illustration"', $this->body());
        $this->assertStringNotContainsString('home-hero-caption', $this->body());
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
