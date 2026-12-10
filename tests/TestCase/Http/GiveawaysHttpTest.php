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
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * "Dar e receber" through real requests: a resident offers an object with a
 * photo, a neighbour writes to them (the email goes to the giver with a
 * reply-to), the giver marks it given and it leaves the site; the junta hides
 * an offer and the giver is told why.
 */
class GiveawaysHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'dar.localhost';

/**
 * Password of every account.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * A 1×1 PNG.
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
 * Tenant with the giveaways feature, two residents and a staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('dar');
        $this->setFeatures($this->_tenant, ['giveaways' => true]);
        $this->withTenant($this->_tenant, function () {
            foreach (['ana@exemplo.test' => [Roles::FREGUES, 'Ana'], 'bruno@exemplo.test' => [Roles::FREGUES, 'Bruno'], 'staff@dar.example' => [Roles::STAFF, 'Funcionária']] as $email => [$role, $name]) {
                $account = TableRegistry::get('Auth.Users')->save([
                    'email' => $email,
                    'name' => $name,
                    'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                    'active' => 1,
                ]);
                Roles::assign((int)$account->id, $role, Actor::console(new ConsoleCommand()));
            }
        });
    }

/**
 * Offer, contact, given; moderation.
 *
 * @return void
 */
    public function testOfferContactAndModeration(): void {
        // Offering needs an account.
        $this->get(self::HOST, '/dar-e-receber/oferecer');
        $this->assertSame(302, $this->statusCode());

        $this->_login('ana@exemplo.test');
        $this->get(self::HOST, '/dar-e-receber/oferecer');
        $this->assertSame(200, $this->statusCode());
        $this->postMultipart(self::HOST, '/dar-e-receber/oferecer', ['giveaway_item__main' => [
            'title' => 'Cómoda de madeira',
            'category' => 'furniture',
            'description' => 'Três gavetas, em bom estado.',
            'place' => 'Rua do Rio',
        ]], [
            'photo' => [['name' => 'comoda.png', 'type' => 'image/png', 'content' => base64_decode(self::PNG)]],
        ]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $item = $this->_item();
        $this->assertNotNull($this->withTenant($this->_tenant, fn () => $item->cover()), 'The photo of the offer.');
        $this->get(self::HOST, '/dar-e-receber/os-meus');
        $this->assertStringContainsString('Cómoda de madeira', $this->body());
        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);

        // Anyone sees it; writing needs an account.
        $this->get(self::HOST, '/dar-e-receber?categoria=furniture');
        $this->assertStringContainsString('Cómoda de madeira', $this->body());
        $this->get(self::HOST, '/dar-e-receber?categoria=books');
        $this->assertStringNotContainsString('Cómoda de madeira', $this->body());
        $this->get(self::HOST, '/dar-e-receber/' . $item->id);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('entre com a sua conta', $this->body());

        $this->_login('bruno@exemplo.test');
        $this->get(self::HOST, '/dar-e-receber/' . $item->id);
        $this->post(self::HOST, '/dar-e-receber/' . $item->id, ['giveaway_contact__main' => ['message' => 'Posso ir buscar no sábado?']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $emails = $this->sentEmails();
        $this->assertSame('ana@exemplo.test', end($emails)['to']);
        $this->assertStringContainsString('Posso ir buscar no sábado?', end($emails)['body']);
        $this->assertStringContainsString('bruno@exemplo.test', end($emails)['body']);

        // Bruno cannot change Ana's offer.
        $this->post(self::HOST, '/dar-e-receber/' . $item->id . '/estado', ['status' => 'given']);
        $this->assertSame(404, $this->statusCode());
        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);

        $this->_login('ana@exemplo.test');
        $this->post(self::HOST, '/dar-e-receber/' . $item->id . '/estado', ['status' => 'given']);
        $this->assertSame(303, $this->statusCode());
        $this->assertSame('given', $this->_item()->status);
        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->get(self::HOST, '/dar-e-receber');
        $this->assertStringNotContainsString('Cómoda de madeira', $this->body());
        $this->get(self::HOST, '/dar-e-receber/' . $item->id);
        $this->assertSame(404, $this->statusCode());

        // Ana renews it and the junta hides it, with the reason.
        $this->_login('ana@exemplo.test');
        $this->post(self::HOST, '/dar-e-receber/' . $item->id . '/estado', ['status' => 'renew']);
        $this->assertSame('available', $this->_item()->status);
        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->_login('staff@dar.example');
        $this->get(self::HOST, '/gestao/dar-e-receber');
        $this->assertStringContainsString('Cómoda de madeira', $this->body());
        $this->post(self::HOST, '/gestao/dar-e-receber/' . $item->id . '/moderar', ['reason' => 'Anúncio repetido.']);
        $this->assertSame(303, $this->statusCode());
        $this->assertNotNull($this->_item()->hidden_at);
        $emails = $this->sentEmails();
        $this->assertSame('ana@exemplo.test', end($emails)['to']);
        $this->assertStringContainsString('Anúncio repetido.', end($emails)['body']);
        $this->get(self::HOST, '/dar-e-receber');
        $this->assertStringNotContainsString('Cómoda de madeira', $this->body());

        // The giver deletes it, with the photo.
        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->_login('ana@exemplo.test');
        $this->post(self::HOST, '/dar-e-receber/' . $item->id . '/apagar', []);
        $this->assertSame(303, $this->statusCode());
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Giveaways.GiveawayItems')->find()->count()));
    }

/**
 * Login of an account.
 *
 * @param string $email Email.
 * @return void
 */
    private function _login(string $email): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => $email, 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode());
    }

/**
 * The last offer of the tenant.
 *
 * @return \Nata\ORM\Entity
 */
    private function _item(): Entity {
        $item = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Giveaways.GiveawayItems')->find()->order(['GiveawayItems.id' => 'DESC'])->first());
        $this->assertNotNull($item);

        return $item;
    }

}
