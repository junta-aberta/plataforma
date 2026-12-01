<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Orgaos\Controller;

use App\Controller\App;

/**
 * Órgãos: páginas públicas.
 */
class Orgaos extends App {

/**
 * Página inicial da secção (ainda sem conteúdo).
 *
 * @return void
 */
    public function index(): void {
        $this->_titulo('Órgãos');
    }

}
