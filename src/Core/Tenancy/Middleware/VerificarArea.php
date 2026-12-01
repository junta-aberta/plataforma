<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy\Middleware;

use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;
use Nata\Http\Server\MiddlewareInterface;
use NotFoundException;

/**
 * Separa as rotas da plataforma das rotas das freguesias.
 *
 * Corre depois do Routing. As rotas da administração da plataforma têm
 * 'plataforma' => true e só respondem no host da plataforma; todas as outras só
 * respondem nos hosts das freguesias. Fora da sua área, 404.
 */
class VerificarArea implements MiddlewareInterface {

/**
 * Verifica a área da rota e continua a fila.
 *
 * @param \Nata\Http\Request $request Pedido.
 * @param \Nata\Http\Response $response Resposta.
 * @param \Nata\Http\Runner $next Resto da fila.
 * @return \Nata\Http\Response
 * @throws \NotFoundException Rota de outra área.
 */
    public function process(Request $request, Response $response, Runner $next) {
        $rotaDaPlataforma = !empty($request->params['plataforma']);
        $hostDaPlataforma = ($request->params[ResolverTenant::PARAMETRO_AREA] ?? null) === ResolverTenant::AREA_PLATAFORMA;
        if ($rotaDaPlataforma !== $hostDaPlataforma) {
            throw new NotFoundException('Página não encontrada.');
        }

        return $next->process($request, $response);
    }

}
