<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use App\Core\Auth\Middleware\SessaoTenant;
use Nata\Core\Configure;
use Nata\Http\Session;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * Utilizador autenticado de uma freguesia, guardado na sessão.
 *
 * A sessão guarda só o id e os instantes de início e de última atividade. O
 * utilizador e os papéis são lidos da base de dados em cada pedido: uma conta
 * desativada ou um papel retirado têm efeito imediato.
 */
class SessaoUtilizador {

/**
 * Chave do id do utilizador.
 *
 * @var string
 */
    public const CHAVE_ID = 'Auth.utilizador_id';

/**
 * Chave do instante de início da sessão.
 *
 * @var string
 */
    public const CHAVE_INICIO = 'Auth.inicio';

/**
 * Chave do instante da última atividade.
 *
 * @var string
 */
    public const CHAVE_ATIVIDADE = 'Auth.atividade';

/**
 * Inicia a sessão do utilizador na freguesia atual.
 *
 * O id da sessão é renovado aqui (SessaoTenant::associar() chama renew()),
 * contra a fixação de sessão.
 *
 * @param \Nata\Http\Session $sessao Sessão do pedido.
 * @param \Nata\ORM\Entity $utilizador Utilizador.
 * @return void
 */
    public static function iniciar(Session $sessao, Entity $utilizador): void {
        SessaoTenant::associar($sessao);
        $agora = time();
        $sessao->write(self::CHAVE_ID, (int)$utilizador->id);
        $sessao->write(self::CHAVE_INICIO, $agora);
        $sessao->write(self::CHAVE_ATIVIDADE, $agora);
    }

/**
 * Utilizador autenticado, ou null. Termina a sessão expirada (inatividade ou
 * duração máxima) ou de uma conta desativada.
 *
 * @param \Nata\Http\Session $sessao Sessão do pedido.
 * @return \Nata\ORM\Entity|null
 */
    public static function atual(Session $sessao): ?Entity {
        $id = $sessao->read(self::CHAVE_ID);
        if ($id === null) {
            return null;
        }

        $agora = time();
        $inicio = (int)$sessao->read(self::CHAVE_INICIO);
        $atividade = (int)$sessao->read(self::CHAVE_ATIVIDADE);
        $expirada = $agora - $atividade > (int)Configure::read('Login.inatividadeSegundos')
            || $agora - $inicio > (int)Configure::read('Login.duracaoMaximaSegundos');
        $utilizador = $expirada ? null : TableRegistry::get('Auth.Utilizadores')->ativoPorId((int)$id);
        if ($utilizador === null) {
            self::terminar($sessao);

            return null;
        }

        $sessao->write(self::CHAVE_ATIVIDADE, $agora);

        return $utilizador;
    }

/**
 * Termina a sessão (destrói os dados e renova o id).
 *
 * @param \Nata\Http\Session $sessao Sessão do pedido.
 * @return void
 */
    public static function terminar(Session $sessao): void {
        $sessao->destroy();
        $sessao->renew();
    }

}
