<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Pedidos\Controller;

use App\Controller\App;

/**
 * Pedidos: páginas públicas.
 */
class Pedidos extends App {

/**
 * Página inicial da secção (ainda sem conteúdo).
 *
 * @return void
 */
    public function index(): void {
        $this->_titulo('Pedidos');
    }

}
