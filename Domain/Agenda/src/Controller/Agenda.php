<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Agenda\Controller;

use App\Controller\App;

/**
 * Agenda: páginas públicas.
 */
class Agenda extends App {

/**
 * Página inicial da secção (ainda sem conteúdo).
 *
 * @return void
 */
    public function index(): void {
        $this->_titulo('Agenda');
    }

}
