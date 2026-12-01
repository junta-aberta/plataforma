<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Ocorrencias\Controller;

use App\Controller\App;

/**
 * Ocorrências: páginas públicas.
 */
class Ocorrencias extends App {

/**
 * Página inicial da secção (ainda sem conteúdo).
 *
 * @return void
 */
    public function index(): void {
        $this->_titulo('Ocorrências');
    }

}
