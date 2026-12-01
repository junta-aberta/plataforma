<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Tenancy\Middleware\ResolveTenant;
use App\Core\Tenancy\Middleware\TenantErrorPages;
use ForbiddenException;
use Nata\Core\Configure;
use Nata\Http\MiddlewareQueue;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;
use Nata\Http\Server\MiddlewareInterface;
use NotFoundException;
use RuntimeException;
use TestCase\DatabaseTestCase;
use TestCase\HttpRequests;
use Throwable;

/**
 * Errors inside a valid tenant show that tenant's identity; a host without a tenant
 * shows the neutral page.
 */
class TenantErrorPagesTest extends DatabaseTestCase {

    use HttpRequests;

/**
 * Debug value before the test.
 *
 * @var mixed
 */
    private $_debug;

/**
 * Saves the debug mode (some tests turn it off).
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_debug = Configure::read('debug');
    }

/**
 * Restores the debug mode.
 *
 * @return void
 */
    protected function tearDown(): void {
        Configure::write('debug', $this->_debug);
        parent::tearDown();
    }

/**
 * Disabled feature: 404 with the tenant layout.
 *
 * @return void
 */
    public function testDisabledFeatureShowsTheTenant(): void {
        $tenant = $this->createTenant('erros', ['name' => 'Freguesia de Erros Teste']);
        $this->setFeatures($tenant, ['news' => false, 'events' => true]);

        $response = $this->get('erros.localhost', '/noticias');

        $this->assertSame(404, $response->statusCode());
        $this->_assertTenantPage('Freguesia de Erros Teste', 'Página não encontrada');
        $this->assertStringContainsString('href="/agenda"', $this->body(), 'The tenant menu is present.');
    }

/**
 * Non-existent route in a tenant: 404 with the tenant layout.
 *
 * @return void
 */
    public function testNonExistentRouteShowsTheTenant(): void {
        $this->createTenant('erros', ['name' => 'Freguesia de Erros Teste']);

        $response = $this->get('erros.localhost', '/nao-existe');

        $this->assertSame(404, $response->statusCode());
        $this->_assertTenantPage('Freguesia de Erros Teste', 'Página não encontrada');
    }

/**
 * Access denied: 403 with the tenant layout.
 *
 * @return void
 */
    public function testAccessDeniedShowsTheTenant(): void {
        $this->createTenant('erros', ['name' => 'Freguesia de Erros Teste']);

        $response = $this->get('erros.localhost', '/', self::_queueThatThrows(new ForbiddenException('Sem permissão')));

        $this->assertSame(403, $response->statusCode());
        $this->_assertTenantPage('Freguesia de Erros Teste', 'Acesso negado');
    }

/**
 * Internal error (without debug): 500 with the tenant layout, without revealing the exception.
 *
 * @return void
 */
    public function testInternalErrorShowsTheTenant(): void {
        $this->createTenant('erros', ['name' => 'Freguesia de Erros Teste']);
        Configure::write('debug', false);

        $response = $this->get('erros.localhost', '/', self::_queueThatThrows(new RuntimeException('secret internal detail')));

        $this->assertSame(500, $response->statusCode());
        $this->_assertTenantPage('Freguesia de Erros Teste', 'Ocorreu um erro');
        $this->assertStringNotContainsString('secret internal detail', $this->body());
    }

/**
 * In debug mode, 5xx errors go on to the global handler (exception details).
 *
 * @return void
 */
    public function testInternalErrorInDebugGoesToTheHandler(): void {
        $this->createTenant('erros');
        Configure::write('debug', true);

        $this->expectException(RuntimeException::class);
        $this->get('erros.localhost', '/', self::_queueThatThrows(new RuntimeException('failure')));
    }

/**
 * Host without a tenant: ResolveTenant throws 404 before the error middleware, and the
 * error page (rendered without context, as in the global handler) is neutral.
 *
 * @return void
 */
    public function testHostWithoutTenantHasNeutralPage(): void {
        $this->createTenant('erros', ['name' => 'Freguesia de Erros Teste']);

        try {
            $this->get('desconhecido.localhost', '/');
            $this->fail('It should throw 404.');
        } catch (NotFoundException $exception) {
            $response = TenantErrorPages::errorPage($exception, new Request('/', false));
        }

        $body = (string)$response->body();
        $this->assertSame(404, $response->statusCode());
        $this->assertStringContainsString('Página não encontrada', $body);
        $this->assertStringNotContainsString('Freguesia de Erros Teste', $body);
        $this->assertStringNotContainsString('--tenant-primary:', $body);
        $this->assertStringNotContainsString('<header', $body);
    }

/**
 * Confirms that the last response has the tenant identity and the error title.
 *
 * @param string $tenantName Tenant name.
 * @param string $title Error title.
 * @return void
 */
    private function _assertTenantPage(string $tenantName, string $title): void {
        $body = $this->body();
        $this->assertStringContainsString('<title>' . $title . ' · ' . $tenantName . '</title>', $body);
        $this->assertStringContainsString('<h1 class="text-2xl-bold">' . $title . '</h1>', $body);
        $this->assertMatchesRegularExpression('#<header class="bg-primary[^"]*">.*' . preg_quote($tenantName, '#') . '#s', $body);
        $this->assertStringContainsString('--tenant-primary:#1f5f8b', $body);
        $this->assertStringContainsString('<meta name="robots" content="noindex">', $body);
    }

/**
 * Queue ResolveTenant + TenantErrorPages + a middleware that throws $error.
 *
 * @param \Throwable $error Exception to throw inside the tenant.
 * @return \Nata\Http\MiddlewareQueue
 */
    private static function _queueThatThrows(Throwable $error): MiddlewareQueue {
        $queue = new MiddlewareQueue();
        $queue->add(new ResolveTenant());
        $queue->add(new TenantErrorPages());
        $queue->add(new class($error) implements MiddlewareInterface {

/**
 * Builds the middleware.
 *
 * @param \Throwable $error Exception to throw.
 */
            public function __construct(private Throwable $error) {}

/**
 * Throws the exception.
 *
 * @param \Nata\Http\Request $request Request.
 * @param \Nata\Http\Response $response Response.
 * @param \Nata\Http\Runner $next Rest of the queue.
 * @return never
 */
            public function process(Request $request, Response $response, Runner $next) {
                throw $this->error;
            }

        });

        return $queue;
    }

}
