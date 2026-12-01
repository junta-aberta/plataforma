<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Servicos\Controller;

use App\Controller\App;

/**
 * Serviços: páginas públicas.
 */
class Servicos extends App {

/**
 * Página inicial da secção (ainda sem conteúdo).
 *
 * @return void
 */
    public function index(): void {
        $this->_titulo('Serviços');
    }

}
