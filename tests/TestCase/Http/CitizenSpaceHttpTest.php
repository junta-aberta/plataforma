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
use App\Core\Installation\InstallationFiles;
use App\Core\Tenancy\Model\Entity\Tenant;
use CitizenSpace\Model\Table\CitizenSpaces;
use CitizenSpace\Service\Catalogue;
use InvalidArgumentException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * The Espaço Cidadão through real requests: 404 before it exists; the form
 * (a group of services per entity of the catalogue, the counters), the logo
 * of the installation (none until it is set, then on the page),
 * the page with the services chosen and not the others, the search on the
 * page and in the site's search, the hours of the junta or its own, «Encontre
 * também», a hidden one (404), a fregues refused in the management and 404
 * without the feature.
 */
class CitizenSpaceHttpTest extends HttpTestCase {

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
    private const HOST = 'cidadao.localhost';

/**
 * Name of the form.
 *
 * @var string
 */
    private const FORM = 'citizen_space__main';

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
        $this->_tenant = $this->createTenant('cidadao', ['domain' => self::HOST]);
        $this->setFeatures($this->_tenant, ['citizen_space' => true]);
        TableRegistry::get('Tenancy.Tenants')->updateAll(['opening_hours' => json_encode(['1' => [['09:00', '17:00']], '2' => [['09:00', '17:00']]])], ['id' => (int)$this->_tenant->id]);
        $this->_account('balcao@cidadao.example', Roles::STAFF);
        $this->_account('fregues@cidadao.example', Roles::FREGUES);
    }

/**
 * The catalogue has entities, services with an official page and counters.
 *
 * @return void
 */
    public function testCatalogue(): void {
        $this->assertNotEmpty(Catalogue::entities());
        $this->assertNotEmpty(Catalogue::counters());
        $this->assertNotSame('', Catalogue::source()['url']);
        $keys = [];
        foreach (Catalogue::entities() as $entityKey => $entity) {
            $this->assertMatchesRegularExpression('/^[a-z_]+$/', $entityKey);
            $this->assertNotEmpty($entity['services'], $entityKey);
            foreach ($entity['services'] as $key => $service) {
                $this->assertMatchesRegularExpression('/^[a-z0-9_]+$/', $key);
                $this->assertArrayNotHasKey($key, $keys, 'Every key once: ' . $key);
                $keys[$key] = true;
                $this->assertNotSame('', trim($service['name']), $key);
                $this->assertMatchesRegularExpression('#^https://#', $service['url'], $key);
            }
        }
    }

/**
 * From the management to the site.
 *
 * @return void
 */
    public function testEspacoCidadaoOnTheSite(): void {
        $this->get(self::HOST, '/espaco-cidadao');
        $this->assertSame(404, $this->statusCode(), 'Nothing before the junta saves it.');

        [$entityKey, $chosen, $other] = $this->_firstServices();
        $this->_login('balcao@cidadao.example');
        $this->get(self::HOST, '/gestao/espaco-cidadao');
        $this->assertSame(200, $this->statusCode());
        $body = $this->body();
        $this->assertStringNotContainsString('name="photos', $body, 'The logo is of the installation, not of the junta.');
        foreach (Catalogue::entities() as $entity) {
            $this->assertStringContainsString(htmlspecialchars($entity['label']), $body);
        }

        $this->post(self::HOST, '/gestao/espaco-cidadao', [self::FORM => $this->_fields($entityKey, [$chosen['key']], ['email' => 'nao-e-email'])]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Escreva o email completo', $this->body());

        $this->post(self::HOST, '/gestao/espaco-cidadao', [self::FORM => $this->_fields($entityKey, [$chosen['key']])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $space = $this->_space();
        $this->assertSame([$chosen['key']], $space->serviceKeys());
        $this->assertSame(['sns24'], $space->counterKeys());

        // Saving again changes the same one.
        $this->post(self::HOST, '/gestao/espaco-cidadao', [self::FORM => $this->_fields($entityKey, [$chosen['key']], ['place' => 'Na sede da junta, rés do chão'])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame(1, $this->withTenant($this->_tenant, fn () => TableRegistry::get('CitizenSpace.CitizenSpaces')->find()->count()));

        // In the form, each entity is a section of the accordion with how many of its services are checked.
        $this->get(self::HOST, '/gestao/espaco-cidadao');
        $this->assertStringContainsString('data-accordion-group', $this->body());
        $this->assertStringContainsString('<span data-accordion-checked>1</span> de ' . count(Catalogue::entities()[$entityKey]['services']) . ' marcados', $this->body());

        // The site.
        $this->_cookies = [];
        $this->get(self::HOST, '/espaco-cidadao');
        $this->assertSame(200, $this->statusCode());
        $body = $this->body();
        $this->assertStringContainsString('Na sede da junta, rés do chão', $body);
        $this->assertStringContainsString(htmlspecialchars($chosen['name']), $body);
        $this->assertStringContainsString('id="servico-' . $chosen['key'] . '"', $body);
        $this->assertStringContainsString(htmlspecialchars($chosen['url']), $body);
        $this->assertStringNotContainsString('id="servico-' . $other['key'] . '"', $body, 'Only the services it offers.');
        $this->assertStringContainsString('Levantar a pensão de uma tia', $body, 'The other services.');
        $this->assertStringContainsString(htmlspecialchars(Catalogue::counters()['sns24']['label']), $body);
        $this->assertStringContainsString('É o horário da junta.', $body);
        $this->assertStringContainsString('Traga o Cartão de Cidadão.', $body);
        $this->assertStringNotContainsString('class="citizen-space-logo"', $body, 'No logo until the installation sets one.');

        $logo = $this->_logoFile();
        InstallationFiles::set(CitizenSpaces::LOGO_KEY, $logo);
        $this->get(self::HOST, '/espaco-cidadao');
        $this->assertStringContainsString('class="citizen-space-logo"', $this->body());
        $this->assertStringContainsString('src="' . InstallationFiles::url(CitizenSpaces::LOGO_KEY) . '"', $this->body());

        $this->get(self::HOST, '/espaco-cidadao?q=' . rawurlencode('zzz nada'));
        $this->assertStringContainsString('Nenhum serviço com «zzz nada»', $this->body());
        $this->assertStringNotContainsString('id="servico-' . $chosen['key'] . '"', $this->body());

        $this->get(self::HOST, '/pesquisa?q=' . rawurlencode($this->_searchWord($chosen['name'])));
        $this->assertStringContainsString('/espaco-cidadao#servico-' . $chosen['key'], $this->body());
        $this->get(self::HOST, '/pesquisa?q=' . rawurlencode('pensão de uma tia'));
        $this->assertStringContainsString('/espaco-cidadao#outros-servicos', $this->body());

        $this->get(self::HOST, '/');
        $this->assertStringContainsString('href="/espaco-cidadao"', $this->body());

        // Its own hours.
        $this->withTenant($this->_tenant, fn () => TableRegistry::get('CitizenSpace.CitizenSpaces')->updateAll(['opening_hours' => json_encode(['1' => [['09:00', '12:30']]])], ['id' => (int)$space->id]));
        $this->get(self::HOST, '/espaco-cidadao');
        $this->assertStringNotContainsString('É o horário da junta.', $this->body());
        $this->assertStringContainsString('12h30', $this->body());

        // Hidden.
        $this->_login('balcao@cidadao.example');
        $this->post(self::HOST, '/gestao/espaco-cidadao', [self::FORM => $this->_fields($entityKey, [$chosen['key']], ['published' => []])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->_cookies = [];
        $this->get(self::HOST, '/espaco-cidadao');
        $this->assertSame(404, $this->statusCode());
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('href="/espaco-cidadao"', $this->body());
    }

/**
 * The logo of the installation: never an SVG; a new one replaces the old
 * one (a new name, the old bytes deleted); removed, the page goes without it.
 *
 * @return void
 */
    public function testInstallationLogo(): void {
        $this->assertTrue(InstallationFiles::isRegistered(CitizenSpaces::LOGO_KEY));
        try {
            InstallationFiles::set(CitizenSpaces::LOGO_KEY, $this->_logoFile('<svg xmlns="http://www.w3.org/2000/svg"></svg>', 'logotipo.svg'));
            $this->fail('An SVG is refused.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('nunca SVG', $exception->getMessage());
        }
        $this->assertNull(InstallationFiles::url(CitizenSpaces::LOGO_KEY));

        $first = InstallationFiles::set(CitizenSpaces::LOGO_KEY, $this->_logoFile());
        $this->assertStringStartsWith(InstallationFiles::FOLDER . '/', (string)$first->path);
        $this->assertSame([1, 1], [(int)$first->width, (int)$first->height]);
        $this->assertTrue(FileStorage::exists((string)$first->path, FileStorage::PUBLIC));

        $image = imagecreatetruecolor(4, 2);
        ob_start();
        imagepng($image);
        $second = InstallationFiles::set(CitizenSpaces::LOGO_KEY, $this->_logoFile((string)ob_get_clean(), 'outro.png'));
        $this->assertNotSame((string)$first->path, (string)$second->path);
        $this->assertFalse(FileStorage::exists((string)$first->path, FileStorage::PUBLIC), 'The old one is deleted.');
        $this->assertSame(1, TableRegistry::get('Installation.InstallationFiles')->find()->count());

        $this->assertTrue(InstallationFiles::remove(CitizenSpaces::LOGO_KEY));
        $this->assertFalse(FileStorage::exists((string)$second->path, FileStorage::PUBLIC));
        $this->assertNull(InstallationFiles::url(CitizenSpaces::LOGO_KEY));
        $this->assertFalse(InstallationFiles::remove(CitizenSpaces::LOGO_KEY));
    }

/**
 * A fregues is refused in the management; without the feature, 404.
 *
 * @return void
 */
    public function testAccess(): void {
        $this->_login('fregues@cidadao.example');
        $this->get(self::HOST, '/gestao/espaco-cidadao');
        $this->assertSame(403, $this->statusCode());

        $this->setFeatures($this->_tenant, ['citizen_space' => false]);
        $this->get(self::HOST, '/espaco-cidadao');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * The first entity of the catalogue with two services: its key, the first
 * service and the second (each with its key).
 *
 * @return array{0: string, 1: array, 2: array}
 */
    private function _firstServices(): array {
        foreach (Catalogue::entities() as $entityKey => $entity) {
            if (count($entity['services']) >= 2) {
                $services = [];
                foreach (array_slice($entity['services'], 0, 2, true) as $key => $service) {
                    $services[] = $service + ['key' => $key];
                }

                return [$entityKey, $services[0], $services[1]];
            }
        }
        $this->fail('The catalogue needs an entity with two services.');
    }

/**
 * The longest word of a name (to search for it).
 *
 * @param string $name Name.
 * @return string
 */
    private function _searchWord(string $name): string {
        $words = preg_split('/\s+/u', $name);
        usort($words, fn (string $first, string $second): int => mb_strlen($second) <=> mb_strlen($first));

        return trim($words[0], '()–-,.');
    }

/**
 * The fields of the form: the services of one entity, the others empty.
 *
 * @param string $entityKey Entity whose services are chosen.
 * @param array<int, string> $services Keys chosen.
 * @param array $changes Fields to change.
 * @return array
 */
    private function _fields(string $entityKey, array $services, array $changes = []): array {
        $fields = [
            'place' => 'Na sede da junta',
            'address' => '',
            'phone' => '',
            'email' => 'cidadao@cidadao.example',
            'other_services' => "Levantar a pensão de uma tia\n",
            'counters' => ['sns24'],
            'notes' => 'Traga o Cartão de Cidadão.',
            'published' => ['1'],
        ];
        foreach (array_keys(Catalogue::entities()) as $key) {
            $fields['services_' . $key] = $key === $entityKey ? $services : [];
        }

        return $changes + $fields;
    }

/**
 * A logo on disk (a 1x1 PNG).
 *
 * @param string $contents Contents (the PNG by default).
 * @param string $name File name.
 * @return string Path.
 */
    private function _logoFile(string $contents = '', string $name = 'logotipo.png'): string {
        $path = TEST_ROOT . 'tmp' . DIRECTORY_SEPARATOR . $name;
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        file_put_contents($path, $contents === '' ? base64_decode(self::PNG) : $contents);

        return $path;
    }

/**
 * The Espaço Cidadão of the freguesia.
 *
 * @return \Nata\ORM\Entity
 */
    private function _space(): Entity {
        $space = $this->withTenant($this->_tenant, fn () => TableRegistry::get('CitizenSpace.CitizenSpaces')->current());
        $this->assertNotNull($space);

        return $space;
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
