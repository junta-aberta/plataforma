<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Auth\Papeis;
use App\Core\Auth\SessaoUtilizador;
use ForbiddenException;
use Nata\ORM\Entity;

/**
 * Área de gestão (back-office) de uma freguesia: só para funcionários,
 * executivo e administradores da junta.
 *
 * Cada ação começa por _exigirGestao(): o NataPHP invoca sempre a ação, mesmo
 * depois de um redirecionamento no beforeFilter().
 */
class Gestao extends App {

/**
 * Proteção CSRF; páginas nunca em cache.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $this->loadComponent('Csrf');
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);

        return parent::beforeFilter();
    }

/**
 * Página inicial da gestão (ainda sem funcionalidades).
 *
 * @return \Nata\Http\Response|null
 */
    public function index() {
        $utilizador = $this->_exigirGestao();
        if ($utilizador === null) {
            return $this->response;
        }

        $this->_titulo('Gestão');
        $this->set([
            'utilizador' => $utilizador,
            'papeis' => Papeis::doUtilizador((int)$utilizador->id),
        ]);

        return null;
    }

/**
 * Utilizador autenticado com papel de gestão. Sem sessão, redireciona para o
 * login e devolve null.
 *
 * @return \Nata\ORM\Entity|null
 * @throws \ForbiddenException Utilizador sem papel de gestão.
 */
    protected function _exigirGestao(): ?Entity {
        $utilizador = SessaoUtilizador::atual($this->request->getSession());
        if ($utilizador === null) {
            $this->redirect('/entrar', 303, false);

            return null;
        }
        if (array_intersect(Papeis::GESTAO, Papeis::doUtilizador((int)$utilizador->id)) === []) {
            throw new ForbiddenException('Sem acesso à gestão.');
        }

        return $utilizador;
    }

}
