<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Features\Middleware;

use App\Core\Features\Features;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;
use Nata\Http\Server\MiddlewareInterface;
use NotFoundException;

/**
 * Devolve 404 nas rotas de uma feature desativada no tenant do pedido.
 *
 * Corre depois do Routing: a rota indica a feature no parâmetro 'feature'
 * (ex. Router::connect('/noticias', [..., 'feature' => 'noticias'])).
 */
class VerificarFeature implements MiddlewareInterface {

/**
 * Verifica a feature da rota e continua a fila.
 *
 * @param \Nata\Http\Request $request Pedido.
 * @param \Nata\Http\Response $response Resposta.
 * @param \Nata\Http\Runner $next Resto da fila.
 * @return \Nata\Http\Response
 * @throws \NotFoundException Feature desativada.
 */
    public function process(Request $request, Response $response, Runner $next) {
        $feature = $request->params['feature'] ?? null;
        if (is_string($feature) && $feature !== '' && !Features::ativa($feature)) {
            throw new NotFoundException('Página não encontrada.');
        }

        return $next->process($request, $response);
    }

}
