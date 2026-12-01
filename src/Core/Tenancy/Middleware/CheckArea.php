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
 * Separates the platform routes from the freguesia routes.
 *
 * Runs after Routing. The platform administration routes are the ones with the
 * routing prefix 'platform' (Router::scope('/plataforma', ['prefix' => 'platform'],
 * ...)) and only respond on the platform host; every other route only responds
 * on the freguesia hosts. Outside their area, 404.
 */
class CheckArea implements MiddlewareInterface {

/**
 * Routing prefix of the platform administration routes.
 *
 * @var string
 */
    public const PLATFORM_PREFIX = 'platform';

/**
 * Checks the route's area and continues the queue.
 *
 * @param \Nata\Http\Request $request Request.
 * @param \Nata\Http\Response $response Response.
 * @param \Nata\Http\Runner $next Rest of the queue.
 * @return \Nata\Http\Response
 * @throws \NotFoundException Route of another area.
 */
    public function process(Request $request, Response $response, Runner $next) {
        $isPlatformRoute = ($request->params['prefix'] ?? null) === self::PLATFORM_PREFIX;
        $isPlatformHost = ($request->params[ResolveTenant::AREA_PARAM] ?? null) === ResolveTenant::AREA_PLATFORM;
        if ($isPlatformRoute !== $isPlatformHost) {
            throw new NotFoundException('Página não encontrada.');
        }

        return $next->process($request, $response);
    }

}
