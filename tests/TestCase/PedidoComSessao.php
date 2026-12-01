<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase;

use Nata\Http\Request;
use Nata\Http\Session;

/**
 * Pedido HTTP (lido do ambiente, como o real) com uma sessão dada.
 *
 * Usado com a SessaoMemoria, para os testes HTTP verem a sessão de cada pedido
 * (incluindo as renovações do id).
 */
class PedidoComSessao extends Request {

/**
 * Constrói o pedido a partir do ambiente, com a sessão indicada.
 *
 * @param \Nata\Http\Session $sessao Sessão.
 */
    public function __construct(Session $sessao) {
        parent::__construct();
        $this->_session = $sessao;
    }

}
