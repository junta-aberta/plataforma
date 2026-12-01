<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth\Middleware;

use App\Core\Tenancy\TenantContext;
use Nata\Core\Configure;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;
use Nata\Http\Server\MiddlewareInterface;
use Nata\Http\Session;

/**
 * Liga a sessão à freguesia onde foi criada.
 *
 * No login, associar() guarda o tenant_id na sessão. Em cada pedido, uma sessão
 * com o tenant_id de outra freguesia é destruída: uma sessão criada num tenant
 * nunca autentica noutro.
 *
 * O cookie de sessão é só do host (sem atributo Domain), Secure, HttpOnly e
 * SameSite=Lax (config/bootstrap.inc.php, Session).
 */
class SessaoTenant implements MiddlewareInterface {

/**
 * Chave da sessão com o tenant.
 *
 * @var string
 */
    public const CHAVE = 'Tenancy.tenant_id';

/**
 * Chave que marca uma sessão da administração da plataforma.
 *
 * @var string
 */
    public const CHAVE_PLATAFORMA = 'Plataforma.administrador_id';

/**
 * Verifica a sessão do pedido e continua a fila.
 *
 * @param \Nata\Http\Request $request Pedido.
 * @param \Nata\Http\Response $response Resposta.
 * @param \Nata\Http\Runner $next Resto da fila.
 * @return \Nata\Http\Response
 */
    public function process(Request $request, Response $response, Runner $next) {
        // Sem cookie de sessão não há sessão a verificar (e um visitante anónimo
        // não abre uma sessão só por visitar o site). Isto é intencional e fica
        // mesmo depois de corrigido o NATAPHP-2 (não é um contorno).
        $cookie = (string)Configure::read('Session.cookie');
        if ($cookie !== '' && $request->cookies($cookie) !== null) {
            self::verificar($request->getSession());
        }

        return $next->process($request, $response);
    }

/**
 * Destrói a sessão se pertencer a outra freguesia ou a outra área.
 *
 * - Host de uma freguesia: sessão de outra freguesia, ou da administração da
 *   plataforma, é destruída.
 * - Host da plataforma (sem freguesia): sessão de uma freguesia é destruída.
 *
 * @param \Nata\Http\Session $session Sessão do pedido.
 * @return bool True se a sessão foi destruída.
 */
    public static function verificar(Session $session): bool {
        $tenantDaSessao = $session->read(self::CHAVE);
        $daPlataforma = $session->read(self::CHAVE_PLATAFORMA) !== null;

        if (TenantContext::definido()) {
            $alheia = $daPlataforma || ($tenantDaSessao !== null && (int)$tenantDaSessao !== TenantContext::id());
        } else {
            $alheia = $tenantDaSessao !== null;
        }
        if (!$alheia) {
            return false;
        }

        $session->destroy();

        return true;
    }

/**
 * Associa a sessão ao tenant atual (no login), com um id de sessão novo.
 *
 * @param \Nata\Http\Session $session Sessão do pedido.
 * @return void
 */
    public static function associar(Session $session): void {
        $session->renew();
        $session->write(self::CHAVE, TenantContext::id());
    }

}
