<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Files\Middleware;

use App\Core\Http\SubmissionLimit;
use App\Core\Tenancy\TenantContext;
use Nata\Core\Configure;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;
use Nata\Http\Server\MiddlewareInterface;

/**
 * Limits the files sent by the upload fields (NataPHP's presigned URLs,
 * /upload/presigned-form-upload-url) per IP and per hour in each tenant
 * (Files.uploadsPerIpPerHour). Each field's token already limits its own
 * files, but the public forms (an issue, a service request) need no account:
 * reloading the page gives a new token. Runs after Routing.
 */
class LimitUploads implements MiddlewareInterface {

/**
 * Refuses the presigned URL over the limit; otherwise continues the queue.
 *
 * @param \Nata\Http\Request $request Request.
 * @param \Nata\Http\Response $response Response.
 * @param \Nata\Http\Runner $next Rest of the queue.
 * @return \Nata\Http\Response
 */
    public function process(Request $request, Response $response, Runner $next) {
        $isPresign = strtolower((string)($request->params['controller'] ?? '')) === 'upload'
            && in_array($request->params['action'] ?? null, ['presignedFormUploadUrl', 'presigned-form-upload-url'], true);
        if ($isPresign && TenantContext::isSet()) {
            $limit = (int)Configure::read('Files.uploadsPerIpPerHour');
            if (!(new SubmissionLimit())->attempt('upload', (string)$request->clientIp(), $limit, 3600)) {
                $response->statusCode(429);

                return $response->json(['error' => 'Enviou demasiados ficheiros. Tente de novo mais tarde.']);
            }
        }

        return $next->process($request, $response);
    }

}
