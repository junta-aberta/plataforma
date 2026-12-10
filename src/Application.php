<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App;

use App\Core\Auth\Middleware\TenantSession;
use App\Core\Campaigns\Middleware\RecordCampaignVisit;
use App\Core\Features\Middleware\CheckFeature;
use App\Core\Files\Middleware\LimitUploads;
use App\Core\Tenancy\Middleware\CheckArea;
use App\Core\Tenancy\Middleware\ResolveTenant;
use App\Core\Tenancy\Middleware\TenantErrorPages;
use Nata\Http\BaseApplication;
use Nata\Http\Middleware\CheckMaintenanceMode;
use Nata\Http\Middleware\CsrfProtection;
use Nata\Http\Middleware\Routing;
use Nata\Http\MiddlewareQueue;
use Nata\Http\Request;

/**
 * Junta Aberta application.
 */
class Application extends BaseApplication {

/**
 * Middleware queue. The order matters:
 *
 * 1. ResolveTenant: tenant from the host (neutral 404 without a tenant); the
 *    rest runs in its context. The platform host stays without a tenant.
 * 2. TenantErrorPages: errors from here on show the freguesia's identity
 *    (neutral on the platform host).
 * 3. TenantSession: destroys sessions of another freguesia or another area.
 * 3a. RecordCampaignVisit: a page of a freguesia with ?utm_source= records
 *    the visit and goes to the address without the utm_* parameters.
 * 4. Routing.
 * 5. CheckArea: platform routes only on the platform host, and vice versa.
 * 6. CheckFeature: 404 on the routes of disabled features.
 * 7. Maintenance mode.
 * 8. CsrfProtection: every POST, PUT, PATCH and DELETE of the freguesias and
 *    of the platform carries the token. The product site is left out: its
 *    conversation form is a plain POST from a page cached for everyone
 *    (it has its own checks against robots).
 * 9. LimitUploads: files sent by the upload fields, per IP and per hour.
 *
 * @param \Nata\Http\MiddlewareQueue $middlewareQueue Queue.
 * @return \Nata\Http\MiddlewareQueue
 */
    public function middleware(MiddlewareQueue $middlewareQueue) {
        $middlewareQueue->add(new ResolveTenant());
        $middlewareQueue->add(new TenantErrorPages());
        $middlewareQueue->add(new TenantSession());
        $middlewareQueue->add(new RecordCampaignVisit());
        $middlewareQueue->add(new Routing(['configDir' => $this->_configDir]));
        $middlewareQueue->add(new CheckArea());
        $middlewareQueue->add(new CheckFeature());
        $middlewareQueue->add(new CheckMaintenanceMode());
        $middlewareQueue->add(new CsrfProtection([
            'skip' => fn (Request $request) => ($request->params[ResolveTenant::AREA_PARAM] ?? null) === ResolveTenant::AREA_SITE,
        ]));
        $middlewareQueue->add(new LimitUploads());

        return $middlewareQueue;
    }

}
