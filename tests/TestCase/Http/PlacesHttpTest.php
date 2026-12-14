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
 * Places of interest through real requests: a place with a photo, the
 * coordinates pasted as the maps copy them, what there is on the spot and the
 * contacts; the errors of the coordinates, the email and the site; the public
 * list with the filter by category, the page of the place (the directions, the
 * facilities, the schema.org data, the other places), the search, a hidden
 * place (404), a fregues refused in the management and 404 without the feature.
 */
class PlacesHttpTest extends HttpTestCase {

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
    private const HOST = 'locais.localhost';

/**
 * Name of the form.
 *
 * @var string
 */
    private const FORM = 'place__main';

/**
 * The photos field sent without JavaScript (the plain file input).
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
        $this->_tenant = $this->createTenant('locais', ['domain' => self::HOST]);
        $this->setFeatures($this->_tenant, ['places' => true]);
        $this->_account('balcao@locais.example', Roles::STAFF);
        $this->_account('fregues@locais.example', Roles::FREGUES);
    }

/**
 * A place from the management to the site.
 *
 * @return void
 */
    public function testPlaceOnTheSite(): void {
        $this->get(self::HOST, '/locais');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Ainda não há locais de interesse.', $this->body());

        $this->_login('balcao@locais.example');
        $this->get(self::HOST, '/gestao/locais/novo');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Onde fica', $this->body());

        $this->postMultipart(self::HOST, '/gestao/locais/novo', [self::FORM => $this->_fields('Capela de Santa Luzia', ['email' => 'capela@'])]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Escreva o email completo, como nome@exemplo.pt.', $this->body());
        $this->postMultipart(self::HOST, '/gestao/locais/novo', [self::FORM => $this->_fields('Capela de Santa Luzia', [
            'latitude' => '41.44',
            'longitude' => '',
            'website' => 'capela.example',
        ])]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Escreva as duas coordenadas, ou nenhuma.', $this->body());
        $this->assertStringContainsString('começado por https://', $this->body());

        $this->postMultipart(self::HOST, '/gestao/locais/novo', [self::FORM => $this->_fields('Capela de Santa Luzia', ['latitude' => '95', 'longitude' => '-8,3'])]);
        $this->assertStringContainsString('Escreva a latitude em graus', $this->body());

        // The coordinates pasted from a map, in one field; a photo without JavaScript.
        $this->postMultipart(self::HOST, '/gestao/locais/novo', self::WITHOUT_JS + [self::FORM => $this->_fields('Capela de Santa Luzia', ['latitude' => '41.442103, -8.296114', 'longitude' => ''])], $this->_image());
        $this->assertSame(303, $this->statusCode(), $this->body());
        $chapel = $this->_place('Capela de Santa Luzia');
        $this->assertSame('capela-de-santa-luzia', (string)$chapel->slug);
        $this->assertEqualsWithDelta(41.442103, (float)$chapel->latitude, 0.0000001);
        $this->assertEqualsWithDelta(-8.296114, (float)$chapel->longitude, 0.0000001);
        $this->assertSame(['parking', 'picnic'], array_values((array)(is_string($chapel->facilities) ? json_decode($chapel->facilities, true) : $chapel->facilities)));
        $this->assertNotNull($this->withTenant($this->_tenant, fn () => Photos::cover($chapel)));

        $this->postMultipart(self::HOST, '/gestao/locais/novo', [self::FORM => $this->_fields('Parque do Largo', ['category' => 'leisure', 'latitude' => '41,45', 'longitude' => '-8,29', 'facilities' => ['playground']])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $park = $this->_place('Parque do Largo');
        $this->assertEqualsWithDelta(41.45, (float)$park->latitude, 0.0000001);
        $this->postMultipart(self::HOST, '/gestao/locais/novo', [self::FORM => $this->_fields('Capela escondida', ['published' => []])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/gestao/locais');
        $this->assertStringContainsString('Capela escondida', $this->body());
        $this->assertStringContainsString('Escondido', $this->body());

        // The site.
        $this->_cookies = [];
        $this->get(self::HOST, '/locais');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('/locais/capela-de-santa-luzia', $this->body());
        $this->assertStringContainsString('/locais/parque-do-largo', $this->body());
        $this->assertStringNotContainsString('Capela escondida', $this->body());
        $this->assertStringContainsString('?categoria=igrejas-e-capelas', $this->body());
        $this->assertStringNotContainsString('?categoria=natureza', $this->body(), 'Only the categories with places are offered.');
        $this->get(self::HOST, '/locais?categoria=lazer');
        $this->assertStringContainsString('Parque do Largo', $this->body());
        $this->assertStringNotContainsString('/locais/capela-de-santa-luzia', $this->body());

        $this->get(self::HOST, '/locais/capela-de-santa-luzia');
        $this->assertSame(200, $this->statusCode());
        $body = $this->body();
        $this->assertStringContainsString('Capela de Santa Luzia', $body);
        $this->assertStringContainsString('Uma capela no alto, com vista para o vale.', $body);
        $this->assertStringContainsString('destination=41.442103,-8.296114', $body);
        $this->assertStringContainsString('Mesas para merendas', $body);
        $this->assertStringContainsString('Aberta ao domingo de manhã.', $body);
        $this->assertStringContainsString('tel:200000000', $body);
        $this->assertStringContainsString('"@type":"TouristAttraction"', $body);
        $this->assertStringContainsString('"latitude":41.442103', $body);
        $this->assertStringContainsString('og:title', $body);
        $this->get(self::HOST, '/locais/capela-escondida');
        $this->assertSame(404, $this->statusCode());

        $this->get(self::HOST, '/pesquisa?q=' . rawurlencode('santa luzia'));
        $this->assertStringContainsString('/locais/capela-de-santa-luzia', $this->body());

        // Deleted, with its photo.
        $this->_login('balcao@locais.example');
        $this->post(self::HOST, '/gestao/locais/' . $chapel->id . '/apagar', []);
        $this->assertSame(303, $this->statusCode());
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Places.Places')->find()->where(['Places.id' => (int)$chapel->id])->count()));
        $this->assertNull($this->withTenant($this->_tenant, fn () => Photos::cover($chapel)));
    }

/**
 * A fregues is refused in the management; without the feature, 404.
 *
 * @return void
 */
    public function testAccess(): void {
        $this->_login('fregues@locais.example');
        $this->get(self::HOST, '/gestao/locais');
        $this->assertSame(403, $this->statusCode());

        $this->setFeatures($this->_tenant, ['places' => false]);
        $this->get(self::HOST, '/locais');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * The fields of a place.
 *
 * @param string $name Name.
 * @param array $changes Fields to change.
 * @return array
 */
    private function _fields(string $name, array $changes = []): array {
        return $changes + [
            'name' => $name,
            'category' => 'religious',
            'summary' => 'Uma capela no alto, com vista para o vale.',
            'description' => "Construída em 1742.\n\nRestaurada em 2019.",
            'address' => 'Rua do Outeiro',
            'latitude' => '',
            'longitude' => '',
            'location_accuracy' => '',
            'visiting' => 'Aberta ao domingo de manhã.',
            'accessibility' => 'Dois degraus à entrada.',
            'facilities' => ['parking', 'picnic'],
            'phone' => '200 000 000',
            'email' => 'geral@locais.example',
            'website' => 'https://locais.example/capela',
            'position' => '1',
            'published' => ['1'],
            'image_focus' => '50-50',
        ];
    }

/**
 * A photo to send.
 *
 * @return array
 */
    private function _image(): array {
        return ['photos' => [['name' => 'capela.png', 'type' => 'image/png', 'content' => base64_decode(self::PNG)]]];
    }

/**
 * A place by its name.
 *
 * @param string $name Name.
 * @return \Nata\ORM\Entity
 */
    private function _place(string $name): Entity {
        $place = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Places.Places')->find()->where(['Places.name' => $name])->first());
        $this->assertNotNull($place);

        return $place;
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
