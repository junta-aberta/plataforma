<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Campaigns\Middleware;

use App\Core\Campaigns\CampaignVisits;
use App\Core\Tenancy\Middleware\ResolveTenant;
use App\Core\Tenancy\TenantContext;
use Nata\Core\Log;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;
use Nata\Http\Server\MiddlewareInterface;
use Throwable;

/**
 * A page of a freguesia asked with campaign parameters (?utm_source=flyer-v1,
 * from a flyer's QR code): records the visit (CampaignVisits, the source and
 * the time; not for robots and link previews, nor for an invalid source) and
 * sends the visitor to the same page without the utm_* parameters (302). Only
 * GET and HEAD in the area of a freguesia. A failure to record is logged and
 * never stops the visit. Runs after ResolveTenant.
 */
class RecordCampaignVisit implements MiddlewareInterface {

/**
 * Records and redirects a campaign visit; otherwise continues the queue.
 *
 * @param \Nata\Http\Request $request Request.
 * @param \Nata\Http\Response $response Response.
 * @param \Nata\Http\Runner $next Rest of the queue.
 * @return \Nata\Http\Response
 */
    public function process(Request $request, Response $response, Runner $next) {
        $query = (array)$request->query();
        $isTenantPage = ($request->params[ResolveTenant::AREA_PARAM] ?? null) === ResolveTenant::AREA_TENANT && TenantContext::isSet();
        if (!$isTenantPage || !in_array($request->method(), ['GET', 'HEAD'], true) || !CampaignVisits::hasCampaignParameters($query)) {
            return $next->process($request, $response);
        }

        $source = CampaignVisits::source($query);
        if ($source !== null && $request->method() === 'GET' && !CampaignVisits::isRobot((string)$request->header('User-Agent'))) {
            try {
                CampaignVisits::record($source, time());
            } catch (Throwable $exception) {
                Log::write('error', 'Campaign visit not recorded: ' . $exception->getMessage());
            }
        }
        $response->statusCode(302);
        $response->header('Location', CampaignVisits::cleanUrl((string)parse_url((string)$request->here(), PHP_URL_PATH), $query));
        $response->header('Cache-Control', 'no-store');

        return $response;
    }

}
