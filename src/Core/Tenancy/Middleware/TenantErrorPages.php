<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy\Middleware;

use App\Controller\Error as ErrorController;
use Nata\Core\Configure;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;
use Nata\Http\Server\MiddlewareInterface;
use Nata\Log\Log;
use Throwable;

/**
 * Renders the errors of a valid tenant with that tenant's identity.
 *
 * Runs right after ResolveTenant, inside the tenant's context: an exception
 * (disabled feature, access denied, internal error) gives a response with the
 * right HTTP status code and the tenant's layout. NataPHP's global handler only
 * renders after the context has been cleared, so it cannot do it.
 *
 * A host without a tenant never gets here: ResolveTenant throws the 404 and
 * the global handler renders the neutral page.
 *
 * In debug mode, 5xx errors go on to the global handler, which shows the
 * details of the exception.
 */
class TenantErrorPages implements MiddlewareInterface {

/**
 * Continues the queue and turns exceptions into the tenant's error pages.
 *
 * @param \Nata\Http\Request $request Request.
 * @param \Nata\Http\Response $response Response.
 * @param \Nata\Http\Runner $next Rest of the queue.
 * @return \Nata\Http\Response
 * @throws \Throwable 5xx errors in debug mode, or if the error page itself fails.
 */
    public function process(Request $request, Response $response, Runner $next) {
        try {
            return $next->process($request, $response);
        } catch (Throwable $exception) {
            $statusCode = self::httpStatus($exception);
            if ($statusCode >= 500 && Configure::read('debug')) {
                throw $exception;
            }
            if ($statusCode >= 500) {
                Log::write(LOG_ERR, sprintf('[%s] %s in %s:%d', get_class($exception), $exception->getMessage(), $exception->getFile(), $exception->getLine()));
            }

            try {
                return self::errorPage($exception, $request);
            } catch (Throwable $errorPageException) {
                throw $exception;
            }
        }
    }

/**
 * Response with the error page (the tenant's if there is a context, neutral
 * otherwise).
 *
 * @param \Throwable $exception Exception.
 * @param \Nata\Http\Request $request Request.
 * @return \Nata\Http\Response
 */
    public static function errorPage(Throwable $exception, Request $request): Response {
        $statusCode = self::httpStatus($exception);
        // An error before routing leaves the request without an action; the view needs one.
        if (empty($request->params['action'])) {
            $request->addParams(['action' => 'error']);
        }
        $controller = new ErrorController($request, new Response(['charset' => Configure::read('App.encoding')]));
        $controller->startupProcess();
        $controller->response->statusCode($statusCode);
        if ($statusCode >= 500) {
            $controller->error500($exception, $statusCode);
        } else {
            $controller->error400($exception, $statusCode);
        }

        return $controller->render();
    }

/**
 * HTTP status code of an exception (its code, if 4xx/5xx; 500 otherwise).
 *
 * @param \Throwable $exception Exception.
 * @return int
 */
    public static function httpStatus(Throwable $exception): int {
        $statusCode = (int)$exception->getCode();

        return $statusCode >= 400 && $statusCode <= 505 ? $statusCode : 500;
    }

}
