<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy\Middleware;

use App\Core\Site\SiteArea;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;
use Nata\Http\Server\MiddlewareInterface;
use NotFoundException;

/**
 * Keeps each route on the hosts of its area.
 *
 * Runs after Routing. Three areas, one per kind of host (ResolveTenant):
 * - platform administration: the routes with the routing prefix 'platform'
 *   (Router::scope(<platform host>, ['prefix' => 'platform'], ...)), only on
 *   the platform host;
 * - product site: the routes of the site plugin (['plugin' => 'Site'],
 *   App\Core\Site\SiteArea), only on the site host;
 * - freguesias: every other route, only on the freguesia hosts.
 * A route outside its area is a 404.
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
        $hostArea = $request->params[ResolveTenant::AREA_PARAM] ?? null;
        if (self::routeArea($request->params) !== $hostArea) {
            throw new NotFoundException('Página não encontrada.');
        }

        return $next->process($request, $response);
    }

/**
 * Area of a route, from its routing parameters.
 *
 * @param array $params Routing parameters (prefix, plugin, ...).
 * @return string ResolveTenant::AREA_*.
 */
    public static function routeArea(array $params): string {
        if (($params['prefix'] ?? null) === self::PLATFORM_PREFIX) {
            return ResolveTenant::AREA_PLATFORM;
        }
        if (($params['plugin'] ?? null) === SiteArea::PLUGIN) {
            return ResolveTenant::AREA_SITE;
        }

        return ResolveTenant::AREA_TENANT;
    }

}
