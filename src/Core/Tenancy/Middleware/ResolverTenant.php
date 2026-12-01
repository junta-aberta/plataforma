<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy\Middleware;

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
 * Resolve a freguesia (tenant) pelo host do pedido, antes do routing e de
 * qualquer controlador.
 *
 * 0. Host da administração da plataforma (Tenancy.hostPlataforma): continua sem
 *    freguesia; só as rotas da plataforma respondem (VerificarArea).
 * 1. Domínio próprio da junta: tenants.dominio = host.
 * 2. Subdomínio da plataforma: <slug>.<Tenancy.dominioBase>.
 * Sem tenant ativo, o pedido termina com 404.
 *
 * O resto do pedido corre dentro de TenantContext::executarCom(): no fim, mesmo
 * com exceção, o contexto fica limpo.
 */
class ResolverTenant implements MiddlewareInterface {

/**
 * Parâmetro do pedido com a área do host.
 *
 * @var string
 */
    public const PARAMETRO_AREA = 'hostArea';

/**
 * Host de uma freguesia.
 *
 * @var string
 */
    public const AREA_FREGUESIA = 'freguesia';

/**
 * Host da administração da plataforma.
 *
 * @var string
 */
    public const AREA_PLATAFORMA = 'plataforma';

/**
 * Resolve o tenant e continua a fila dentro do seu contexto.
 *
 * @param \Nata\Http\Request $request Pedido.
 * @param \Nata\Http\Response $response Resposta.
 * @param \Nata\Http\Runner $next Resto da fila.
 * @return \Nata\Http\Response
 * @throws \NotFoundException Sem tenant ativo para o host.
 */
    public function process(Request $request, Response $response, Runner $next) {
        if (self::ehHostPlataforma((string)$request->getHost())) {
            // Administração da plataforma: sem freguesia (só as rotas da plataforma, ver VerificarArea).
            $request->addParams([self::PARAMETRO_AREA => self::AREA_PLATAFORMA]);

            return $next->process($request, $response);
        }

        $tenant = self::resolver((string)$request->getHost());
        if ($tenant === null) {
            throw new NotFoundException('Página não encontrada.');
        }
        $request->addParams([self::PARAMETRO_AREA => self::AREA_FREGUESIA]);

        return TenantContext::executarCom($tenant, function () use ($request, $response, $next) {
            return $next->process($request, $response);
        });
    }

/**
 * Se o host é o da administração da plataforma (Tenancy.hostPlataforma).
 *
 * @param string $host Host do pedido.
 * @return bool
 */
    public static function ehHostPlataforma(string $host): bool {
        $hostPlataforma = self::normalizarHost((string)Configure::read('Tenancy.hostPlataforma'));

        return $hostPlataforma !== '' && self::normalizarHost($host) === $hostPlataforma;
    }

/**
 * Tenant ativo de um host, ou null.
 *
 * @param string $host Host do pedido (pode trazer porta e maiúsculas).
 * @return \App\Core\Tenancy\Model\Entity\Tenant|null
 */
    public static function resolver(string $host): ?Tenant {
        $host = self::normalizarHost($host);
        if ($host === '') {
            return null;
        }

        $tenants = TableRegistry::get('Tenancy.Tenants');
        $tenant = $tenants->ativoPorDominio($host);
        if ($tenant !== null) {
            return $tenant;
        }

        $slug = self::slugDoSubdominio($host);

        return $slug === null ? null : $tenants->ativoPorSlug($slug);
    }

/**
 * Host em minúsculas, sem porta e sem ponto final.
 *
 * @param string $host Host do pedido.
 * @return string
 */
    public static function normalizarHost(string $host): string {
        $host = strtolower(trim($host));
        $host = (string)preg_replace('/:\d+$/', '', $host);

        return rtrim($host, '.');
    }

/**
 * Slug de um host <slug>.<Tenancy.dominioBase>, ou null se o host não for um
 * subdomínio direto do domínio base.
 *
 * @param string $host Host normalizado.
 * @return string|null
 */
    public static function slugDoSubdominio(string $host): ?string {
        $dominioBase = strtolower(trim((string)Configure::read('Tenancy.dominioBase'), '.'));
        if ($dominioBase === '') {
            return null;
        }

        $sufixo = '.' . $dominioBase;
        if (!str_ends_with($host, $sufixo)) {
            return null;
        }

        $slug = substr($host, 0, -strlen($sufixo));
        if (!preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/', $slug)) {
            return null;
        }

        return $slug;
    }

}
