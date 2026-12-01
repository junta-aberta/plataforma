<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App;

use App\Core\Auth\Middleware\SessaoTenant;
use App\Core\Features\Middleware\VerificarFeature;
use App\Core\Tenancy\Middleware\ErrosDaFreguesia;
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
 * 1. ResolverTenant: tenant pelo host (404 neutro sem tenant); o resto corre no seu contexto.
 * 2. ErrosDaFreguesia: os erros a partir daqui mostram a identidade da freguesia.
 * 3. SessaoTenant: destrói sessões de outra freguesia.
 * 4. Routing.
 * 5. VerificarFeature: 404 nas rotas de features desativadas.
 * 6. Modo de manutenção.
 *
 * @param \Nata\Http\MiddlewareQueue $middlewareQueue Fila.
 * @return \Nata\Http\MiddlewareQueue
 */
    public function middleware(MiddlewareQueue $middlewareQueue) {
        $middlewareQueue->add(new ResolverTenant());
        $middlewareQueue->add(new ErrosDaFreguesia());
        $middlewareQueue->add(new SessaoTenant());
        $middlewareQueue->add(new Routing(['configDir' => $this->_configDir]));
        $middlewareQueue->add(new VerificarFeature());
        $middlewareQueue->add(new CheckMaintenanceMode());

        return $middlewareQueue;
    }

}
