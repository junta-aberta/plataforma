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
use App\Core\Files\Photos;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Personalities through real requests: one with a photo and a biography (its
 * own page), one with only the card; the errors of the years; a living person
 * only with the consent; the public list (the years, the filter by area), the
 * page (schema.org Person, the photo's origin), the search, a hidden one
 * (404), the privacy notice, a fregues refused in the management and 404
 * without the feature.
 */
class PersonalitiesHttpTest extends HttpTestCase {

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
    private const HOST = 'personalidades.localhost';

/**
 * Name of the form.
 *
 * @var string
 */
    private const FORM = 'personality__main';

/**
 * The photo field sent without JavaScript (the plain file input).
 *
 * @var array
 */
    private const WITHOUT_JS = [Photos::WITHOUT_JS_INPUT => ['photos' => '1']];

/**
 * A 1x1 PNG.
 *
 * @var string
 */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

/**
 * The freguesia.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * A freguesia with the feature, a staff account and a fregues.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('personalidades', ['domain' => self::HOST]);
        $this->setFeatures($this->_tenant, ['personalities' => true]);
        $this->_account('balcao@personalidades.example', Roles::STAFF);
        $this->_account('fregues@personalidades.example', Roles::FREGUES);
    }

/**
 * Personalities from the management to the site.
 *
 * @return void
 */
    public function testPersonalitiesOnTheSite(): void {
        $this->get(self::HOST, '/personalidades');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Ainda não há personalidades.', $this->body());

        $this->_login('balcao@personalidades.example');
        $this->postMultipart(self::HOST, '/gestao/personalidades/nova', [self::FORM => $this->_fields('Joaquim da Ribeira', ['born_year' => '871', 'died_year' => '1934'])]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Escreva o ano de nascimento com quatro algarismos', $this->body());
        $this->postMultipart(self::HOST, '/gestao/personalidades/nova', [self::FORM => $this->_fields('Joaquim da Ribeira', ['born_year' => '1934', 'died_year' => '1871'])]);
        $this->assertStringContainsString('O ano da morte tem de ser depois do de nascimento.', $this->body());

        $this->postMultipart(self::HOST, '/gestao/personalidades/nova', self::WITHOUT_JS + [self::FORM => $this->_fields('Joaquim da Ribeira')], $this->_image());
        $this->assertSame(303, $this->statusCode(), $this->body());
        $poet = $this->_person('Joaquim da Ribeira');
        $this->assertSame('joaquim-da-ribeira', (string)$poet->slug);
        $this->assertSame(1871, (int)$poet->born_year);
        $this->assertNotNull($this->withTenant($this->_tenant, fn () => Photos::cover($poet)));

        $this->postMultipart(self::HOST, '/gestao/personalidades/nova', [self::FORM => $this->_fields('Rui Pedrosa', ['kind' => 'sport', 'born_year' => '1948', 'died_year' => '2015', 'biography' => ''])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        // A living person: not shown without the consent.
        $this->postMultipart(self::HOST, '/gestao/personalidades/nova', [self::FORM => $this->_fields('Ana Viva', ['kind' => 'arts', 'born_year' => '1960', 'died_year' => '', 'biography' => ''])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/gestao/personalidades');
        $this->assertStringContainsString('Pessoa viva sem consentimento: não aparece', $this->body());
        $this->postMultipart(self::HOST, '/gestao/personalidades/nova', [self::FORM => $this->_fields('Escondida', ['published' => []])]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        $this->_cookies = [];
        $this->get(self::HOST, '/personalidades');
        $body = $this->body();
        $this->assertStringContainsString('href="/personalidades/joaquim-da-ribeira"', $body);
        $this->assertStringContainsString('1871–1934', $body);
        $this->assertStringContainsString('1871 a 1934', $body);
        $this->assertStringContainsString('id="personalidade-rui-pedrosa"', $body);
        $this->assertStringNotContainsString('href="/personalidades/rui-pedrosa"', $body, 'Without a biography, no page of its own.');
        $this->assertStringNotContainsString('Ana Viva', $body);
        $this->assertStringNotContainsString('Escondida', $body);
        $this->assertStringContainsString('?tipo=desporto', $body);
        $this->get(self::HOST, '/personalidades?tipo=desporto');
        $this->assertStringContainsString('Rui Pedrosa', $this->body());
        $this->assertStringNotContainsString('Joaquim da Ribeira', $this->body());

        $this->get(self::HOST, '/personalidades/joaquim-da-ribeira');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Ensinou na escola do Largo.', $this->body());
        $this->assertStringContainsString('Arquivo da família.', $this->body());
        $this->assertStringContainsString('"@type":"Person"', $this->body());
        $this->assertStringContainsString('"birthDate":"1871"', $this->body());
        $this->get(self::HOST, '/personalidades/rui-pedrosa');
        $this->assertSame(404, $this->statusCode());

        // With the consent, the living person appears.
        $this->_login('balcao@personalidades.example');
        $living = $this->_person('Ana Viva');
        $this->postMultipart(self::HOST, '/gestao/personalidades/' . $living->id . '/editar', [self::FORM => $this->_fields('Ana Viva', ['kind' => 'arts', 'born_year' => '1960', 'died_year' => '', 'biography' => '', 'living_consent' => ['1']])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->_cookies = [];
        $this->get(self::HOST, '/personalidades');
        $this->assertStringContainsString('Ana Viva', $this->body());
        $this->assertStringContainsString('n. 1960', $this->body());

        $this->get(self::HOST, '/pesquisa?q=' . rawurlencode('ribeira'));
        $this->assertStringContainsString('/personalidades/joaquim-da-ribeira', $this->body());
        $this->get(self::HOST, '/privacidade');
        $this->assertStringContainsString('Personalidades', $this->body());

        $this->_login('balcao@personalidades.example');
        $this->post(self::HOST, '/gestao/personalidades/' . $poet->id . '/apagar', []);
        $this->assertSame(303, $this->statusCode());
        $this->assertNull($this->withTenant($this->_tenant, fn () => Photos::cover($poet)));
    }

/**
 * A fregues is refused in the management; without the feature, 404.
 *
 * @return void
 */
    public function testAccess(): void {
        $this->_login('fregues@personalidades.example');
        $this->get(self::HOST, '/gestao/personalidades');
        $this->assertSame(403, $this->statusCode());

        $this->setFeatures($this->_tenant, ['personalities' => false]);
        $this->get(self::HOST, '/personalidades');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * The fields of a personality.
 *
 * @param string $name Name.
 * @param array $changes Fields to change.
 * @return array
 */
    private function _fields(string $name, array $changes = []): array {
        return $changes + [
            'name' => $name,
            'kind' => 'letters',
            'born_year' => '1871',
            'died_year' => '1934',
            'living_consent' => [],
            'summary' => 'Poeta e professor primário.',
            'photo_credit' => 'Arquivo da família.',
            'biography' => "Nasceu no Outeiro.\n\nEnsinou na escola do Largo.",
            'position' => '1',
            'published' => ['1'],
        ];
    }

/**
 * A photo to send.
 *
 * @return array
 */
    private function _image(): array {
        return ['photos' => [['name' => 'retrato.png', 'type' => 'image/png', 'content' => base64_decode(self::PNG)]]];
    }

/**
 * A personality by name.
 *
 * @param string $name Name.
 * @return \Nata\ORM\Entity
 */
    private function _person(string $name): Entity {
        $person = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Personalities.Personalities')->find()->where(['Personalities.name' => $name])->first());
        $this->assertNotNull($person);

        return $person;
    }

/**
 * Logs in an account of the freguesia.
 *
 * @param string $email Email.
 * @return void
 */
    private function _login(string $email): void {
        $this->_cookies = [];
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => $email, 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode(), 'Login');
    }

/**
 * An active account of the freguesia with a role.
 *
 * @param string $email Email.
 * @param string $role Role.
 * @return void
 */
    private function _account(string $email, string $role): void {
        $this->withTenant($this->_tenant, function () use ($email, $role): void {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => $email,
                'name' => 'Conta de teste',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, $role, Actor::console(new ConsoleCommand()));
        });
    }

}
