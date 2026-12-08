<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy\Middleware;

use App\Core\Files\FileStorage;
use App\Core\Site\SiteArea;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Tenancy\TenantContext;
use Nata\Core\Configure;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;
use Nata\Http\Server\MiddlewareInterface;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Resolves the freguesia (tenant) from the request host, before routing and any
 * controller.
 *
 * 0. Platform administration host (Tenancy.platformHost) and the product
 *    site's host (Site.host, App\Core\Site\SiteArea): stay without a
 *    freguesia; only the routes of their area respond (CheckArea).
 * 1. The junta's own domain: tenants.domain = host.
 * 2. Platform subdomain: <slug>.<Tenancy.baseDomain>.
 * Without an active tenant, the request ends with a 404.
 *
 * The rest of the request runs inside TenantContext::run(): at the end, even on
 * exception, the context is cleared.
 */
class ResolveTenant implements MiddlewareInterface {

/**
 * Request parameter holding the host area.
 *
 * @var string
 */
    public const AREA_PARAM = 'hostArea';

/**
 * Host of a freguesia.
 *
 * @var string
 */
    public const AREA_TENANT = 'tenant';

/**
 * Host of the platform administration.
 *
 * @var string
 */
    public const AREA_PLATFORM = 'platform';

/**
 * Host of the product site (junta-aberta.pt).
 *
 * @var string
 */
    public const AREA_SITE = 'site';

/**
 * Resolves the tenant and continues the queue inside its context.
 *
 * @param \Nata\Http\Request $request Request.
 * @param \Nata\Http\Response $response Response.
 * @param \Nata\Http\Runner $next Rest of the queue.
 * @return \Nata\Http\Response
 * @throws \NotFoundException No active tenant for the host.
 */
    public function process(Request $request, Response $response, Runner $next) {
        if (self::isPlatformHost((string)$request->getHost())) {
            // Platform administration: no freguesia (only the platform routes, see CheckArea).
            $request->addParams([self::AREA_PARAM => self::AREA_PLATFORM]);

            return $next->process($request, $response);
        }
        if (SiteArea::isHost((string)$request->getHost())) {
            // Product site: no freguesia (only the site's routes, see CheckArea).
            $request->addParams([self::AREA_PARAM => self::AREA_SITE]);

            return $next->process($request, $response);
        }

        $tenant = self::resolve((string)$request->getHost());
        if ($tenant === null) {
            throw new NotFoundException('Página não encontrada.');
        }
        $request->addParams([self::AREA_PARAM => self::AREA_TENANT]);

        return TenantContext::run($tenant, function () use ($tenant, $request, $response, $next) {
            FileStorage::configureTextImagesStore((int)$tenant->id);
            FileStorage::configureUploadsStore((int)$tenant->id);

            return $next->process($request, $response);
        });
    }

/**
 * Whether the host is the platform administration's (Tenancy.platformHost).
 *
 * @param string $host Request host.
 * @return bool
 */
    public static function isPlatformHost(string $host): bool {
        $platformHost = self::normalizeHost((string)Configure::read('Tenancy.platformHost'));

        return $platformHost !== '' && self::normalizeHost($host) === $platformHost;
    }

/**
 * Active tenant of a host, or null.
 *
 * @param string $host Request host (may carry a port and uppercase letters).
 * @return \App\Core\Tenancy\Model\Entity\Tenant|null
 */
    public static function resolve(string $host): ?Tenant {
        $host = self::normalizeHost($host);
        if ($host === '') {
            return null;
        }

        $tenants = TableRegistry::get('Tenancy.Tenants');
        $tenant = $tenants->activeByDomain($host);
        if ($tenant !== null) {
            return $tenant;
        }

        $slug = self::subdomainSlug($host);

        return $slug === null ? null : $tenants->activeBySlug($slug);
    }

/**
 * Host in lowercase, without port and without a trailing dot.
 *
 * @param string $host Request host.
 * @return string
 */
    public static function normalizeHost(string $host): string {
        $host = strtolower(trim($host));
        $host = (string)preg_replace('/:\d+$/', '', $host);

        return rtrim($host, '.');
    }

/**
 * Slug of a host <slug>.<Tenancy.baseDomain>, or null if the host is not a
 * direct subdomain of the base domain.
 *
 * @param string $host Normalized host.
 * @return string|null
 */
    public static function subdomainSlug(string $host): ?string {
        $baseDomain = strtolower(trim((string)Configure::read('Tenancy.baseDomain'), '.'));
        if ($baseDomain === '') {
            return null;
        }

        $suffix = '.' . $baseDomain;
        if (!str_ends_with($host, $suffix)) {
            return null;
        }

        $slug = substr($host, 0, -strlen($suffix));
        if (!preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/', $slug)) {
            return null;
        }

        return $slug;
    }

}
