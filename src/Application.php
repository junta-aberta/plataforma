<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App;

use App\Core\Auth\Middleware\SessaoTenant;
use App\Core\Features\Middleware\VerificarFeature;
use App\Core\Tenancy\Middleware\ResolverTenant;
use Nata\Http\BaseApplication;
use Nata\Http\Middleware\CheckMaintenanceMode;
use Nata\Http\Middleware\Routing;
use Nata\Http\MiddlewareQueue;

/**
 * Aplicação Junta Aberta.
 */
class Application extends BaseApplication {

/**
 * Fila de middleware. A ordem importa:
 *
 * 1. ResolverTenant: tenant pelo host (404 sem tenant); o resto corre no seu contexto.
 * 2. SessaoTenant: destrói sessões de outra freguesia.
 * 3. Routing.
 * 4. VerificarFeature: 404 nas rotas de features desativadas.
 * 5. Modo de manutenção.
 *
 * @param \Nata\Http\MiddlewareQueue $middlewareQueue Fila.
 * @return \Nata\Http\MiddlewareQueue
 */
    public function middleware(MiddlewareQueue $middlewareQueue) {
        $middlewareQueue->add(new ResolverTenant());
        $middlewareQueue->add(new SessaoTenant());
        $middlewareQueue->add(new Routing(['configDir' => $this->_configDir]));
        $middlewareQueue->add(new VerificarFeature());
        $middlewareQueue->add(new CheckMaintenanceMode());

        return $middlewareQueue;
    }

}
