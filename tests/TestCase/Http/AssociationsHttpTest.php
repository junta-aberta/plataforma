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
 * Associations and institutions through real requests: one with a logo, the
 * seat's coordinates pasted as the maps copy them and a longer text (its own
 * page); one with only the card; the errors of the coordinates, the email and
 * the site; the public list (the cards, the contacts, «Direções» only with a
 * point, the filter by kind), the page, the search, a hidden one (404), a
 * fregues refused in the management and 404 without the feature.
 */
class AssociationsHttpTest extends HttpTestCase {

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
    private const HOST = 'associacoes.localhost';

/**
 * Name of the form.
 *
 * @var string
 */
    private const FORM = 'association__main';

/**
 * The logo field sent without JavaScript (the plain file input).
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
        $this->_tenant = $this->createTenant('associacoes', ['domain' => self::HOST]);
        $this->setFeatures($this->_tenant, ['associations' => true]);
        $this->_account('balcao@associacoes.example', Roles::STAFF);
        $this->_account('fregues@associacoes.example', Roles::FREGUES);
    }

/**
 * Associations from the management to the site.
 *
 * @return void
 */
    public function testAssociationsOnTheSite(): void {
        $this->get(self::HOST, '/associacoes');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Ainda não há associações nem instituições.', $this->body());

        $this->_login('balcao@associacoes.example');
        $this->get(self::HOST, '/gestao/associacoes/nova');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Logótipo', $this->body());
        $this->assertStringContainsString('Sede', $this->body());

        $this->postMultipart(self::HOST, '/gestao/associacoes/nova', [self::FORM => $this->_fields('Associação Desportiva do Vale', ['latitude' => '41.44', 'longitude' => '', 'website' => 'adv.example'])]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Escreva as duas coordenadas, ou nenhuma.', $this->body());
        $this->assertStringContainsString('começado por https://', $this->body());
        $this->postMultipart(self::HOST, '/gestao/associacoes/nova', [self::FORM => $this->_fields('Associação Desportiva do Vale', ['latitude' => '95', 'longitude' => '-8,3'])]);
        $this->assertStringContainsString('Escreva a latitude em graus', $this->body());

        // The coordinates pasted from a map, in one field; the logo without JavaScript.
        $this->postMultipart(self::HOST, '/gestao/associacoes/nova', self::WITHOUT_JS + [self::FORM => $this->_fields('Associação Desportiva do Vale', ['latitude' => '41.442103, -8.296114', 'longitude' => ''])], $this->_image());
        $this->assertSame(303, $this->statusCode(), $this->body());
        $club = $this->_association('Associação Desportiva do Vale');
        $this->assertSame('associacao-desportiva-do-vale', (string)$club->slug);
        $this->assertEqualsWithDelta(41.442103, (float)$club->latitude, 0.0000001);
        $this->assertEqualsWithDelta(-8.296114, (float)$club->longitude, 0.0000001);
        $this->assertNotNull($this->withTenant($this->_tenant, fn () => Photos::cover($club)));

        // Only the card: no text, no point.
        $this->postMultipart(self::HOST, '/gestao/associacoes/nova', [self::FORM => $this->_fields('Associação de Pais', ['kind' => 'parents', 'description' => '', 'phone' => '', 'website' => ''])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->postMultipart(self::HOST, '/gestao/associacoes/nova', [self::FORM => $this->_fields('Clube escondido', ['published' => []])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/gestao/associacoes');
        $this->assertStringContainsString('Clube escondido', $this->body());
        $this->assertStringContainsString('Escondida', $this->body());

        // The site.
        $this->_cookies = [];
        $this->get(self::HOST, '/associacoes');
        $this->assertSame(200, $this->statusCode());
        $body = $this->body();
        $this->assertStringContainsString('href="/associacoes/associacao-desportiva-do-vale"', $body);
        $this->assertStringContainsString('id="associacao-associacao-de-pais"', $body);
        $this->assertStringNotContainsString('href="/associacoes/associacao-de-pais"', $body, 'Without a longer text, no page of its own.');
        $this->assertStringNotContainsString('Clube escondido', $body);
        $this->assertStringContainsString('Futebol de formação para crianças.', $body);
        $this->assertStringContainsString('tel:200000031', $body);
        $this->assertStringContainsString('mailto:geral@associacoes.example', $body);
        $this->assertSame(1, substr_count($body, '>Direções<'), 'Only the one with a point has «Direções».');
        $this->assertStringContainsString('destination=41.442103,-8.296114', $body);
        $this->assertStringContainsString('?tipo=associacoes-de-pais', $body);
        $this->assertStringNotContainsString('?tipo=escuteiros', $body, 'Only the kinds with associations are offered.');
        $this->get(self::HOST, '/associacoes?tipo=associacoes-de-pais');
        $this->assertStringContainsString('Associação de Pais', $this->body());
        $this->assertStringNotContainsString('Associação Desportiva do Vale', $this->body());

        $this->get(self::HOST, '/associacoes/associacao-desportiva-do-vale');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Fundada em 1978.', $this->body());
        $this->assertStringContainsString('>Direções<', $this->body());
        $this->assertStringContainsString('og:title', $this->body());
        $this->get(self::HOST, '/associacoes/associacao-de-pais');
        $this->assertSame(404, $this->statusCode());
        $this->get(self::HOST, '/associacoes/clube-escondido');
        $this->assertSame(404, $this->statusCode());

        $this->get(self::HOST, '/pesquisa?q=' . rawurlencode('desportiva'));
        $this->assertStringContainsString('/associacoes/associacao-desportiva-do-vale', $this->body());
        $this->get(self::HOST, '/pesquisa?q=' . rawurlencode('associação de pais'));
        $this->assertStringContainsString('/associacoes#associacao-associacao-de-pais', $this->body());

        // Deleted, with its logo.
        $this->_login('balcao@associacoes.example');
        $this->post(self::HOST, '/gestao/associacoes/' . $club->id . '/apagar', []);
        $this->assertSame(303, $this->statusCode());
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Associations.Associations')->find()->where(['Associations.id' => (int)$club->id])->count()));
        $this->assertNull($this->withTenant($this->_tenant, fn () => Photos::cover($club)));
    }

/**
 * A fregues is refused in the management; without the feature, 404.
 *
 * @return void
 */
    public function testAccess(): void {
        $this->_login('fregues@associacoes.example');
        $this->get(self::HOST, '/gestao/associacoes');
        $this->assertSame(403, $this->statusCode());

        $this->setFeatures($this->_tenant, ['associations' => false]);
        $this->get(self::HOST, '/associacoes');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * The fields of an association.
 *
 * @param string $name Name.
 * @param array $changes Fields to change.
 * @return array
 */
    private function _fields(string $name, array $changes = []): array {
        return $changes + [
            'name' => $name,
            'kind' => 'sport',
            'summary' => 'Futebol de formação para crianças.',
            'phone' => '200 000 031',
            'email' => 'geral@associacoes.example',
            'website' => 'https://associacoes.example/adv',
            'address' => 'Campo da Lameira',
            'latitude' => '',
            'longitude' => '',
            'location_accuracy' => '',
            'description' => "Fundada em 1978.\n\nTreinos às terças e quintas.",
            'position' => '1',
            'published' => ['1'],
        ];
    }

/**
 * A logo to send.
 *
 * @return array
 */
    private function _image(): array {
        return ['photos' => [['name' => 'logotipo.png', 'type' => 'image/png', 'content' => base64_decode(self::PNG)]]];
    }

/**
 * An association by its name.
 *
 * @param string $name Name.
 * @return \Nata\ORM\Entity
 */
    private function _association(string $name): Entity {
        $association = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Associations.Associations')->find()->where(['Associations.name' => $name])->first());
        $this->assertNotNull($association);

        return $association;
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
