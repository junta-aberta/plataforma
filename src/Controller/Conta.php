<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Auth\DefinicaoPalavraPasse;
use App\Core\Auth\Papeis;
use App\Core\Auth\ServicoLogin;
use App\Core\Auth\SessaoUtilizador;
use MethodNotAllowedException;

/**
 * Login, logout e definição da palavra-passe das contas de uma freguesia.
 */
class Conta extends App {

/**
 * Formulários com proteção CSRF; páginas nunca em cache.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $this->loadComponent('Csrf');
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);

        return parent::beforeFilter();
    }

/**
 * Formulário de login e tentativa de login.
 *
 * @return \Nata\Http\Response|null
 */
    public function entrar() {
        $this->_titulo('Entrar');
        $sessao = $this->request->getSession();
        $this->set(['erro' => null, 'email' => '']);

        if (!$this->request->is('post')) {
            return null;
        }

        $email = (string)$this->request->data('email');
        $utilizador = (new ServicoLogin())->entrar($email, (string)$this->request->data('palavra_passe'), (string)$this->request->clientIp(), $sessao);
        if ($utilizador === null) {
            $this->set(['erro' => ServicoLogin::MENSAGEM_FALHA, 'email' => $email]);

            return null;
        }

        $daGestao = array_intersect(Papeis::GESTAO, Papeis::doUtilizador((int)$utilizador->id)) !== [];

        return $this->_redirecionar($daGestao ? '/gestao' : '/');
    }

/**
 * Termina a sessão (só por POST, com CSRF).
 *
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Fora de POST.
 */
    public function sair() {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão "Sair".');
        }
        (new ServicoLogin())->sair($this->request->getSession(), (string)$this->request->clientIp());

        return $this->_redirecionar('/');
    }

/**
 * Definição da palavra-passe por um link de uso único.
 *
 * @param string|null $token Token do link.
 * @return void
 */
    public function definirPalavraPasse($token = null): void {
        $this->_titulo('Definir a palavra-passe');
        $token = (string)$token;
        $utilizador = DefinicaoPalavraPasse::utilizadorDoToken($token);
        $this->set(['valido' => $utilizador !== null, 'definida' => false, 'erro' => null, 'email' => $utilizador?->email]);

        if ($utilizador === null || !$this->request->is('post')) {
            return;
        }

        $palavraPasse = (string)$this->request->data('palavra_passe');
        if ($palavraPasse !== (string)$this->request->data('confirmacao')) {
            $this->set('erro', 'As duas palavras-passe não coincidem.');

            return;
        }
        $erro = DefinicaoPalavraPasse::definir($token, $palavraPasse, (string)$this->request->clientIp());
        $this->set(['erro' => $erro, 'definida' => $erro === null]);
        if ($erro === null) {
            SessaoUtilizador::terminar($this->request->getSession());
        }
    }

/**
 * Redireciona (303 depois de um POST).
 *
 * @param string $url Caminho.
 * @return \Nata\Http\Response
 */
    protected function _redirecionar(string $url) {
        $this->redirect($url, 303, false);

        return $this->response;
    }

}
