<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Tenancy\Middleware\ErrosDaFreguesia;
use App\Core\Tenancy\Middleware\ResolverTenant;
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
 * Erros dentro de uma freguesia válida mostram a identidade dessa freguesia; um
 * host sem freguesia mostra a página neutra.
 */
class ErrosDaFreguesiaTest extends DatabaseTestCase {

    use HttpRequests;

/**
 * Valor de debug antes do teste.
 *
 * @var mixed
 */
    private $_debug;

/**
 * Guarda o modo de depuração (alguns testes desligam-no).
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_debug = Configure::read('debug');
    }

/**
 * Repõe o modo de depuração.
 *
 * @return void
 */
    protected function tearDown(): void {
        Configure::write('debug', $this->_debug);
        parent::tearDown();
    }

/**
 * Feature desativada: 404 com o layout da freguesia.
 *
 * @return void
 */
    public function testFeatureDesativadaMostraAFreguesia(): void {
        $tenant = $this->criarTenant('erros', ['nome' => 'Freguesia de Erros Teste']);
        $this->definirFeatures($tenant, ['noticias' => false, 'agenda' => true]);

        $resposta = $this->get('erros.localhost', '/noticias');

        $this->assertSame(404, $resposta->statusCode());
        $this->_assertPaginaDaFreguesia('Freguesia de Erros Teste', 'Página não encontrada');
        $this->assertStringContainsString('href="/agenda"', $this->corpo(), 'O menu da freguesia está presente.');
    }

/**
 * Rota inexistente numa freguesia: 404 com o layout da freguesia.
 *
 * @return void
 */
    public function testRotaInexistenteMostraAFreguesia(): void {
        $this->criarTenant('erros', ['nome' => 'Freguesia de Erros Teste']);

        $resposta = $this->get('erros.localhost', '/nao-existe');

        $this->assertSame(404, $resposta->statusCode());
        $this->_assertPaginaDaFreguesia('Freguesia de Erros Teste', 'Página não encontrada');
    }

/**
 * Acesso negado: 403 com o layout da freguesia.
 *
 * @return void
 */
    public function testAcessoNegadoMostraAFreguesia(): void {
        $this->criarTenant('erros', ['nome' => 'Freguesia de Erros Teste']);

        $resposta = $this->get('erros.localhost', '/', self::_filaQueLanca(new ForbiddenException('Sem permissão')));

        $this->assertSame(403, $resposta->statusCode());
        $this->_assertPaginaDaFreguesia('Freguesia de Erros Teste', 'Acesso negado');
    }

/**
 * Erro interno (sem depuração): 500 com o layout da freguesia, sem revelar a exceção.
 *
 * @return void
 */
    public function testErroInternoMostraAFreguesia(): void {
        $this->criarTenant('erros', ['nome' => 'Freguesia de Erros Teste']);
        Configure::write('debug', false);

        $resposta = $this->get('erros.localhost', '/', self::_filaQueLanca(new RuntimeException('detalhe interno secreto')));

        $this->assertSame(500, $resposta->statusCode());
        $this->_assertPaginaDaFreguesia('Freguesia de Erros Teste', 'Ocorreu um erro');
        $this->assertStringNotContainsString('detalhe interno secreto', $this->corpo());
    }

/**
 * Em modo de depuração, os erros 5xx seguem para o handler global (detalhe da exceção).
 *
 * @return void
 */
    public function testErroInternoEmDepuracaoSegueParaOHandler(): void {
        $this->criarTenant('erros');
        Configure::write('debug', true);

        $this->expectException(RuntimeException::class);
        $this->get('erros.localhost', '/', self::_filaQueLanca(new RuntimeException('falha')));
    }

/**
 * Host sem freguesia: o ResolverTenant lança 404 antes do middleware de erros, e
 * a página de erro (desenhada sem contexto, como no handler global) é neutra.
 *
 * @return void
 */
    public function testHostSemFreguesiaTemPaginaNeutra(): void {
        $this->criarTenant('erros', ['nome' => 'Freguesia de Erros Teste']);

        try {
            $this->get('desconhecido.localhost', '/');
            $this->fail('Devia lançar 404.');
        } catch (NotFoundException $exception) {
            $resposta = ErrosDaFreguesia::paginaDeErro($exception, new Request('/', false));
        }

        $corpo = (string)$resposta->body();
        $this->assertSame(404, $resposta->statusCode());
        $this->assertStringContainsString('Página não encontrada', $corpo);
        $this->assertStringNotContainsString('Freguesia de Erros Teste', $corpo);
        $this->assertStringNotContainsString('--tenant-primary:', $corpo);
        $this->assertStringNotContainsString('<header', $corpo);
    }

/**
 * Confirma que a última resposta tem a identidade da freguesia e o título do erro.
 *
 * @param string $nomeFreguesia Nome da freguesia.
 * @param string $titulo Título do erro.
 * @return void
 */
    private function _assertPaginaDaFreguesia(string $nomeFreguesia, string $titulo): void {
        $corpo = $this->corpo();
        $this->assertStringContainsString('<title>' . $titulo . ' · ' . $nomeFreguesia . '</title>', $corpo);
        $this->assertStringContainsString('<h1 class="text-2xl-bold">' . $titulo . '</h1>', $corpo);
        $this->assertMatchesRegularExpression('#<header class="bg-primary[^"]*">.*' . preg_quote($nomeFreguesia, '#') . '#s', $corpo);
        $this->assertStringContainsString('--tenant-primary:#1f5f8b', $corpo);
        $this->assertStringContainsString('<meta name="robots" content="noindex">', $corpo);
    }

/**
 * Fila ResolverTenant + ErrosDaFreguesia + um middleware que lança $erro.
 *
 * @param \Throwable $erro Exceção a lançar dentro da freguesia.
 * @return \Nata\Http\MiddlewareQueue
 */
    private static function _filaQueLanca(Throwable $erro): MiddlewareQueue {
        $fila = new MiddlewareQueue();
        $fila->add(new ResolverTenant());
        $fila->add(new ErrosDaFreguesia());
        $fila->add(new class($erro) implements MiddlewareInterface {

/**
 * Constrói o middleware.
 *
 * @param \Throwable $erro Exceção a lançar.
 */
            public function __construct(private Throwable $erro) {}

/**
 * Lança a exceção.
 *
 * @param \Nata\Http\Request $request Pedido.
 * @param \Nata\Http\Response $response Resposta.
 * @param \Nata\Http\Runner $next Resto da fila.
 * @return never
 */
            public function process(Request $request, Response $response, Runner $next) {
                throw $this->erro;
            }

        });

        return $fila;
    }

}
