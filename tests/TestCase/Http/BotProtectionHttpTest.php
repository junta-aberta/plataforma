<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * The bot trap of the public forms (App::_trapsBot(), NataPHP's form
 * botProtection), through the contact form: a person passes; a bot (no trap
 * fields, the trap filled in, the same form sent twice) gets the page of a
 * real submission, with nothing saved nor sent.
 */
class BotProtectionHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'robos.localhost';

/**
 * Name of the contact form.
 *
 * @var string
 */
    private const FORM = 'contact_request__send';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the contact form and the trap on (no minimum time: the test
 * sends at once).
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('robos', ['email' => 'geral@robos.example']);
        $this->setFeatures($this->_tenant, ['requests' => true]);
        $this->configureServer(['BotProtection.enabled' => true, 'BotProtection.minSeconds' => 0]);
    }

/**
 * A person passes; the bots are answered as if it had worked.
 *
 * @return void
 */
    public function testTrapsBots(): void {
        // No trap fields (a bot that drops the fields it does not know).
        $this->get(self::HOST, '/contacto');
        $this->post(self::HOST, '/contacto', [self::FORM => $this->_message()]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertStringEndsWith('/contacto/enviado', (string)$this->location());
        $this->assertSame(0, $this->_requestCount());
        $this->assertSame([], $this->sentEmails());

        // The trap filled in.
        $trap = $this->_trapFields();
        $this->post(self::HOST, '/contacto', [self::FORM => $this->_message()] + [$trap['name'] => 'https://spam.example'] + $trap['hidden']);
        $this->assertStringEndsWith('/contacto/enviado', (string)$this->location());
        $this->assertSame(0, $this->_requestCount());

        // A person: the form as shown, the trap empty.
        $trap = $this->_trapFields();
        $this->post(self::HOST, '/contacto', [self::FORM => $this->_message()] + [$trap['name'] => ''] + $trap['hidden']);
        $this->assertStringEndsWith('/contacto/enviado', (string)$this->location());
        $this->assertSame(1, $this->_requestCount());
        $this->assertCount(1, $this->sentEmails());

        // The same form shown once, sent again: its id was spent.
        $this->post(self::HOST, '/contacto', [self::FORM => $this->_message()] + [$trap['name'] => ''] + $trap['hidden']);
        $this->assertStringEndsWith('/contacto/enviado', (string)$this->location());
        $this->assertSame(1, $this->_requestCount());
        $this->assertCount(1, $this->sentEmails());
    }

/**
 * A signed-in user gets no trap: the form has no trap fields, and a
 * submission without them is saved.
 *
 * @return void
 */
    public function testSignedInUsersAreNotTrapped(): void {
        $this->withTenant($this->_tenant, fn () => TableRegistry::get('Auth.Users')->save([
            'email' => 'rui@robos.example',
            'name' => 'Rui',
            'password_hash' => password_hash('Palavra-passe-1', PASSWORD_DEFAULT),
            'active' => 1,
        ]));
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'rui@robos.example', 'password' => 'Palavra-passe-1']]);

        $this->get(self::HOST, '/contacto');
        $this->assertStringNotContainsString('name="_hp"', $this->body());
        $this->post(self::HOST, '/contacto', [self::FORM => $this->_message()]);
        $this->assertStringEndsWith('/contacto/enviado', (string)$this->location());
        $this->assertSame(1, $this->_requestCount());
    }

/**
 * The trap's markup is hidden without any stylesheet (the form works without
 * JavaScript) and out of reach of the keyboard and of screen readers.
 *
 * @return void
 */
    public function testTrapIsHidden(): void {
        $this->get(self::HOST, '/contacto');
        $this->assertMatchesRegularExpression('/<div class="nata-hp[^"]*" aria-hidden="true" style="position:absolute;left:-10000px[^"]*">\s*<label for="[^"]+">Página na internet<\/label>\s*<input type="text"[^>]+tabindex="-1" autocomplete="off">/', $this->body());
    }

/**
 * The trap fields of the contact form as shown now: the trap's name (it
 * changes on every form shown) and the signed hidden fields.
 *
 * @return array{name: string, hidden: array<string, string>}
 */
    private function _trapFields(): array {
        $this->get(self::HOST, '/contacto');
        $body = $this->body();
        $this->assertSame(1, preg_match('/<input type="text" id="[^"]+" name="([^"]+)" value="" tabindex="-1"/', $body, $trap), 'The trap field.');
        $hidden = [];
        foreach (['_hp', '_bp'] as $name) {
            $this->assertSame(1, preg_match('/<input type="hidden" name="' . $name . '" value="([^"]+)"/', $body, $match), $name);
            $hidden[$name] = html_entity_decode($match[1], ENT_QUOTES);
        }

        return ['name' => $trap[1], 'hidden' => $hidden];
    }

/**
 * Contact requests saved in the test tenant.
 *
 * @return int
 */
    private function _requestCount(): int {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('Requests.ContactRequests')->find()->count());
    }

/**
 * A valid contact message.
 *
 * @return array<string, string>
 */
    private function _message(): array {
        return [
            'type' => 'question',
            'subject' => 'Horário do cemitério',
            'message' => 'A que horas abre o cemitério ao domingo?',
            'name' => 'Ana',
            'email' => 'ana@exemplo.test',
            'phone' => '',
        ];
    }

}
