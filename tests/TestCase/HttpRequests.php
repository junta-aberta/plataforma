<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase;

use App\Application;
use Nata\Http\MiddlewareQueue;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;

/**
 * Pedidos HTTP nos testes: a fila de middleware completa (ResolverTenant,
 * SessaoTenant, Routing, VerificarFeature) e o controlador, sem Apache.
 *
 * As exceções (ex. NotFoundException) não são desenhadas: chegam ao teste.
 */
trait HttpRequests {

/**
 * Última resposta.
 *
 * @var \Nata\Http\Response|null
 */
    protected ?Response $_response = null;

/**
 * Faz um pedido GET.
 *
 * @param string $host Host do pedido (decide a freguesia).
 * @param string $caminho Caminho, com query string se houver.
 * @param \Nata\Http\MiddlewareQueue|null $fila Fila de middleware à medida (por omissão, a da aplicação).
 * @return \Nata\Http\Response
 */
    protected function get(string $host, string $caminho, ?MiddlewareQueue $fila = null): Response {
        $guardado = [$_SERVER, $_GET, $_POST];
        $query = (string)parse_url($caminho, PHP_URL_QUERY);
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = $caminho;
        $_SERVER['QUERY_STRING'] = $query;
        $_SERVER['HTTP_HOST'] = $host;
        $_SERVER['HTTPS'] = 'on';
        $_SERVER['REMOTE_ADDR'] = '203.0.113.7';
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SERVER['PHP_SELF'] = '/index.php';
        parse_str($query, $_GET);
        $_POST = [];

        try {
            if ($fila === null) {
                $aplicacao = new Application(ROOT . 'config' . DS);
                $fila = $aplicacao->middleware(new MiddlewareQueue());
                $fila->add($aplicacao);
            }
            $resposta = (new Runner())->run($fila, new Request(), new Response());
        } finally {
            [$_SERVER, $_GET, $_POST] = $guardado;
        }

        return $this->_response = $resposta;
    }

/**
 * Corpo da última resposta.
 *
 * @return string
 */
    protected function corpo(): string {
        return (string)$this->_response?->body();
    }

}
