<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy\Middleware;

use App\Controller\Error as ControladorErro;
use Nata\Core\Configure;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;
use Nata\Http\Server\MiddlewareInterface;
use Nata\Log\Log;
use Throwable;

/**
 * Desenha os erros de uma freguesia válida com a identidade dessa freguesia.
 *
 * Corre logo a seguir ao ResolverTenant, dentro do contexto do tenant: uma
 * exceção (feature desativada, acesso negado, erro interno) dá uma resposta com o
 * código HTTP certo e o layout da freguesia. O handler global do NataPHP só
 * desenha depois de o contexto ser limpo, por isso não o pode fazer.
 *
 * Um host sem freguesia nunca chega aqui: o ResolverTenant lança o 404 e o
 * handler global desenha a página neutra.
 *
 * Em modo de depuração, os erros 5xx seguem para o handler global, que mostra o
 * detalhe da exceção.
 */
class ErrosDaFreguesia implements MiddlewareInterface {

/**
 * Continua a fila e converte as exceções em páginas de erro da freguesia.
 *
 * @param \Nata\Http\Request $request Pedido.
 * @param \Nata\Http\Response $response Resposta.
 * @param \Nata\Http\Runner $next Resto da fila.
 * @return \Nata\Http\Response
 * @throws \Throwable Erros 5xx em modo de depuração, ou se a própria página de erro falhar.
 */
    public function process(Request $request, Response $response, Runner $next) {
        try {
            return $next->process($request, $response);
        } catch (Throwable $exception) {
            $codigo = self::codigoHttp($exception);
            if ($codigo >= 500 && Configure::read('debug')) {
                throw $exception;
            }
            if ($codigo >= 500) {
                Log::write(LOG_ERR, sprintf('[%s] %s em %s:%d', get_class($exception), $exception->getMessage(), $exception->getFile(), $exception->getLine()));
            }

            try {
                return self::paginaDeErro($exception, $request);
            } catch (Throwable $erroNaPagina) {
                throw $exception;
            }
        }
    }

/**
 * Resposta com a página de erro (da freguesia se houver contexto, neutra se não).
 *
 * @param \Throwable $exception Exceção.
 * @param \Nata\Http\Request $request Pedido.
 * @return \Nata\Http\Response
 */
    public static function paginaDeErro(Throwable $exception, Request $request): Response {
        $codigo = self::codigoHttp($exception);
        // Um erro antes do routing deixa o pedido sem ação; a vista precisa de uma.
        if (empty($request->params['action'])) {
            $request->addParams(['action' => 'error']);
        }
        $controlador = new ControladorErro($request, new Response(['charset' => Configure::read('App.encoding')]));
        $controlador->startupProcess();
        $controlador->response->statusCode($codigo);
        if ($codigo >= 500) {
            $controlador->error500($exception, $codigo);
        } else {
            $controlador->error400($exception, $codigo);
        }

        return $controlador->render();
    }

/**
 * Código HTTP de uma exceção (o seu código, se for 4xx/5xx; senão 500).
 *
 * @param \Throwable $exception Exceção.
 * @return int
 */
    public static function codigoHttp(Throwable $exception): int {
        $codigo = (int)$exception->getCode();

        return $codigo >= 400 && $codigo <= 505 ? $codigo : 500;
    }

}
