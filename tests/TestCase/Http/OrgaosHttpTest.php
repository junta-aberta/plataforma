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
use App\Core\Files\FileStorage;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Orgaos through real requests: a term with its members (with a photo), a new
 * term that starts from a copy, and the old term unchanged and public.
 */
class OrgaosHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'orgaos.localhost';

/**
 * Password of the staff account.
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
 * Tenant with the orgaos feature and a logged-in staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('orgaos');
        $this->setFeatures($this->_tenant, ['orgaos' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@orgaos.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@orgaos.example', 'password' => self::PASSWORD]]);
    }

/**
 * Two terms; changes in the new one leave the old one as it was.
 *
 * @return void
 */
    public function testTermsKeepTheirHistory(): void {
        $this->get(self::HOST, '/orgaos');
        $this->assertStringContainsString('ainda não foi publicada', $this->body());

        $this->get(self::HOST, '/gestao/orgaos/mandatos/novo');
        $this->assertStringNotContainsString('Começar com uma cópia', $this->body());
        $this->post(self::HOST, '/gestao/orgaos/mandatos/novo', ['office_term__main' => ['name' => '2021–2025', 'starts_on' => '2021-10-01', 'ends_on' => '2021-01-01']]);
        $this->assertStringContainsString('O fim tem de ser depois do início.', $this->body());
        $this->post(self::HOST, '/gestao/orgaos/mandatos/novo', ['office_term__main' => ['name' => '2021–2025', 'starts_on' => '2021-10-01', 'ends_on' => '']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $old = $this->_term('2021–2025');

        $this->get(self::HOST, '/gestao/orgaos/mandatos/' . $old->id . '/membros/novo?orgao=executivo');
        $this->postMultipart(self::HOST, '/gestao/orgaos/mandatos/' . $old->id . '/membros/novo', ['orgao_member__main' => [
            'orgao' => 'executivo', 'name' => 'Ana Presidente', 'role' => 'Presidente', 'party' => 'Lista A', 'responsibilities' => '', 'position' => '1',
        ]], ['photo' => [['name' => 'ana.png', 'type' => 'image/png', 'content' => base64_decode(self::PNG)]]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->postMultipart(self::HOST, '/gestao/orgaos/mandatos/' . $old->id . '/membros/novo', ['orgao_member__main' => [
            'orgao' => 'assembleia', 'name' => 'Bruno Mesa', 'role' => 'Presidente da Mesa', 'party' => '', 'responsibilities' => '', 'position' => '1',
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $photoPath = (string)$this->_member($old, 'Ana Presidente')->photo_path;
        $this->assertStringEndsWith('.png', $photoPath);

        // The new term starts with a copy; the president changes only there.
        $this->get(self::HOST, '/gestao/orgaos/mandatos/novo');
        $this->assertStringContainsString('Começar com uma cópia', $this->body());
        $this->post(self::HOST, '/gestao/orgaos/mandatos/novo', ['office_term__main' => ['name' => '2025–2029', 'starts_on' => '2025-10-15', 'ends_on' => '', 'copy_members' => ['1']]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $new = $this->_term('2025–2029');
        $copy = $this->_member($new, 'Ana Presidente');
        $this->assertSame($photoPath, (string)$copy->photo_path);
        $this->post(self::HOST, '/gestao/orgaos/membros/' . $copy->id . '/apagar');
        $this->assertSame(303, $this->statusCode());
        $this->assertFileExists(FileStorage::publicDir() . $photoPath, 'The old term still uses the photo.');
        $this->postMultipart(self::HOST, '/gestao/orgaos/mandatos/' . $new->id . '/membros/novo', ['orgao_member__main' => [
            'orgao' => 'executivo', 'name' => 'Carla Nova', 'role' => 'Presidente', 'party' => 'Lista B', 'responsibilities' => 'Finanças, urbanismo', 'position' => '1',
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        $this->get(self::HOST, '/orgaos');
        $this->assertStringContainsString('Carla Nova', $this->body());
        $this->assertStringContainsString('Pelouros: Finanças, urbanismo', $this->body());
        $this->assertStringContainsString('Bruno Mesa', $this->body());
        $this->assertStringNotContainsString('Ana Presidente', $this->body());
        $this->get(self::HOST, '/orgaos?mandato=' . $old->id);
        $this->assertStringContainsString('Ana Presidente', $this->body());
        $this->assertStringContainsString('src="/' . $photoPath . '"', $this->body());
        $this->assertStringNotContainsString('Carla Nova', $this->body());
        $this->assertStringContainsString('(anterior)', $this->body());
    }

/**
 * The president's message: in full on /orgaos, signed by the president, and
 * its first paragraph on the home page only when chosen.
 *
 * @return void
 */
    public function testPresidentMessage(): void {
        $this->post(self::HOST, '/gestao/orgaos/mandatos/novo', ['office_term__main' => ['name' => '2025–2029', 'starts_on' => '2025-10-15', 'ends_on' => '']]);
        $term = $this->_term('2025–2029');
        $this->post(self::HOST, '/gestao/orgaos/mandatos/' . $term->id . '/membros/novo', ['orgao_member__main' => [
            'orgao' => 'executivo', 'name' => 'Carla Nova', 'role' => 'Presidente', 'party' => '', 'responsibilities' => '', 'position' => '1',
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        $this->get(self::HOST, '/gestao/orgaos/mandatos/' . $term->id);
        $this->assertStringContainsString('Escrever a mensagem', $this->body());
        $this->get(self::HOST, '/gestao/orgaos/mandatos/' . $term->id . '/mensagem');
        $this->assertStringContainsString('Assinada por Carla Nova', $this->body());
        $this->post(self::HOST, '/gestao/orgaos/mandatos/' . $term->id . '/mensagem', ['office_term__message' => [
            'president_message' => "Primeiro parágrafo da mensagem.\n\nSegundo parágrafo <b>sem HTML</b>.",
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        $this->get(self::HOST, '/orgaos');
        $this->assertStringContainsString('id="mensagem"', $this->body());
        $this->assertStringContainsString('<p>Segundo parágrafo &lt;b&gt;sem HTML&lt;/b&gt;.</p>', $this->body());
        $this->assertStringContainsString('<strong>Carla Nova</strong><br>Presidente da Junta de', $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('home-president-message', $this->body());

        $this->post(self::HOST, '/gestao/orgaos/mandatos/' . $term->id . '/mensagem', ['office_term__message' => [
            'president_message' => "Primeiro parágrafo da mensagem.\n\nSegundo parágrafo.",
            'president_message_on_home' => '1',
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('id="home-president-message"', $this->body());
        $this->assertStringContainsString('Primeiro parágrafo da mensagem.', $this->body());
        $this->assertStringNotContainsString('Segundo parágrafo.', $this->body());
        $this->assertStringContainsString('href="/orgaos#mensagem"', $this->body());

        // An empty message never stays on the home page.
        $this->post(self::HOST, '/gestao/orgaos/mandatos/' . $term->id . '/mensagem', ['office_term__message' => [
            'president_message' => '',
            'president_message_on_home' => '1',
        ]]);
        $this->assertSame(0, (int)$this->_term('2025–2029')->president_message_on_home);
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('home-president-message', $this->body());
    }

/**
 * A term of the test tenant by name.
 *
 * @param string $name Name.
 * @return \Nata\ORM\Entity
 */
    private function _term(string $name): Entity {
        $term = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Orgaos.OfficeTerms')->find()->where(['OfficeTerms.name' => $name])->first());
        $this->assertNotNull($term, $name);

        return $term;
    }

/**
 * A member of a term by name.
 *
 * @param \Nata\ORM\Entity $term Term.
 * @param string $name Name.
 * @return \Nata\ORM\Entity
 */
    private function _member(Entity $term, string $name): Entity {
        $member = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Orgaos.OrgaoMembers')->find()->where(['OrgaoMembers.office_term_id' => (int)$term->id, 'OrgaoMembers.name' => $name])->first());
        $this->assertNotNull($member, $name);

        return $member;
    }

}
