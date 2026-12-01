<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Paginas\Controller;

use App\Controller\App;

/**
 * Páginas: páginas públicas.
 */
class Paginas extends App {

/**
 * Página inicial da secção (ainda sem conteúdo).
 *
 * @return void
 */
    public function index(): void {
        $this->_titulo('Páginas');
    }

}
