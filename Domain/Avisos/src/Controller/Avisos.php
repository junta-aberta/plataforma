<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Avisos\Controller;

use App\Controller\App;

/**
 * Avisos: páginas públicas.
 */
class Avisos extends App {

/**
 * Página inicial da secção (ainda sem conteúdo).
 *
 * @return void
 */
    public function index(): void {
        $this->_titulo('Avisos');
    }

}
