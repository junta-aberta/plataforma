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
 * Returns 404 on the routes of a feature disabled in the request's tenant.
 *
 * Runs after Routing: the route names the feature in the 'feature' parameter
 * (e.g. Router::connect('/noticias', [..., 'feature' => 'news'])).
 */
class CheckFeature implements MiddlewareInterface {

/**
 * Checks the route's feature and continues the queue.
 *
 * @param \Nata\Http\Request $request Request.
 * @param \Nata\Http\Response $response Response.
 * @param \Nata\Http\Runner $next Rest of the queue.
 * @return \Nata\Http\Response
 * @throws \NotFoundException Disabled feature.
 */
    public function process(Request $request, Response $response, Runner $next) {
        $feature = $request->params['feature'] ?? null;
        if (is_string($feature) && $feature !== '' && !Features::enabled($feature)) {
            throw new NotFoundException('Página não encontrada.');
        }

        return $next->process($request, $response);
    }

}
