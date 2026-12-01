<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App;

use App\Core\Auth\Middleware\TenantSession;
use App\Core\Features\Middleware\CheckFeature;
use App\Core\Tenancy\Middleware\CheckArea;
use App\Core\Tenancy\Middleware\ResolveTenant;
use App\Core\Tenancy\Middleware\TenantErrorPages;
use Nata\Http\BaseApplication;
use Nata\Http\Middleware\CheckMaintenanceMode;
use Nata\Http\Middleware\Routing;
use Nata\Http\MiddlewareQueue;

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
 * 4. Routing.
 * 5. CheckArea: platform routes only on the platform host, and vice versa.
 * 6. CheckFeature: 404 on the routes of disabled features.
 * 7. Maintenance mode.
 *
 * @param \Nata\Http\MiddlewareQueue $middlewareQueue Queue.
 * @return \Nata\Http\MiddlewareQueue
 */
    public function middleware(MiddlewareQueue $middlewareQueue) {
        $middlewareQueue->add(new ResolveTenant());
        $middlewareQueue->add(new TenantErrorPages());
        $middlewareQueue->add(new TenantSession());
        $middlewareQueue->add(new Routing(['configDir' => $this->_configDir]));
        $middlewareQueue->add(new CheckArea());
        $middlewareQueue->add(new CheckFeature());
        $middlewareQueue->add(new CheckMaintenanceMode());

        return $middlewareQueue;
    }

}
