<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Noticias\Controller;

use App\Controller\App;

/**
 * Notícias: páginas públicas.
 */
class Noticias extends App {

/**
 * Página inicial da secção (ainda sem conteúdo).
 *
 * @return void
 */
    public function index(): void {
        $this->_titulo('Notícias');
    }

}
