<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Atestados\Controller;

use App\Controller\App;

/**
 * Atestados: páginas públicas.
 */
class Atestados extends App {

/**
 * Página inicial da secção (ainda sem conteúdo).
 *
 * @return void
 */
    public function index(): void {
        $this->_titulo('Atestados');
    }

}
