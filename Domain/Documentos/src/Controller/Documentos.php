<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Documentos\Controller;

use App\Controller\App;

/**
 * Documentos: páginas públicas.
 */
class Documentos extends App {

/**
 * Página inicial da secção (ainda sem conteúdo).
 *
 * @return void
 */
    public function index(): void {
        $this->_titulo('Documentos');
    }

}
