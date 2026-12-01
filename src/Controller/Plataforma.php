<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Auth\Plataforma\LoginPlataforma;
use App\Core\Auth\ServicoLogin;
use MethodNotAllowedException;
use Nata\Controller\Controller;

/**
 * Administração da plataforma (só no host da plataforma, sem freguesia).
 *
 * Login com palavra-passe e 2FA (TOTP) obrigatório; sem 2FA configurado, a
 * configuração é o passo seguinte ao login. Cada ação começa por verificar o
 * passo da sessão: o NataPHP invoca sempre a ação.
 */
class Plataforma extends Controller {

/**
 * Serviço de login.
 *
 * @var \App\Core\Auth\Plataforma\LoginPlataforma
 */
    protected LoginPlataforma $_login;

/**
 * Layout neutro da plataforma, CSRF e páginas nunca em cache.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $this->_login = new LoginPlataforma();
        $this->loadComponent('Csrf');
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);
        $this->viewBuilder()->layout('layout_plataforma');

        return parent::beforeFilter();
    }

/**
 * Variáveis comuns das vistas.
 *
 * @return mixed
 */
    public function beforeRender() {
        $this->set([
            'csrf_token' => (string)($this->request->params['_csrfToken'] ?? ''),
            'css_versao' => App::versaoRecurso('css/app.css'),
        ]);

        return parent::beforeRender();
    }

/**
 * Página inicial da administração.
 *
 * @return \Nata\Http\Response|null
 */
    public function index() {
        $administrador = $this->_login->autenticado($this->request->getSession());
        if ($administrador === null) {
            return $this->_redirecionar('/plataforma/entrar');
        }
        $this->title('Administração da plataforma');
        $this->set('administrador', $administrador);

        return null;
    }

/**
 * Primeiro passo: email e palavra-passe.
 *
 * @return \Nata\Http\Response|null
 */
    public function entrar() {
        $this->title('Entrar · Administração da plataforma');
        $this->set(['erro' => null, 'email' => '']);
        if (!$this->request->is('post')) {
            return null;
        }

        $email = (string)$this->request->data('email');
        $estado = $this->_login->entrar($email, (string)$this->request->data('palavra_passe'), (string)$this->request->clientIp(), $this->request->getSession());
        if ($estado === null) {
            $this->set(['erro' => ServicoLogin::MENSAGEM_FALHA, 'email' => $email]);

            return null;
        }

        return $this->_redirecionar($estado === LoginPlataforma::CONFIGURAR_2FA ? '/plataforma/configurar-2fa' : '/plataforma/verificar');
    }

/**
 * Segundo passo: código da aplicação de autenticação (ou de recuperação).
 *
 * @return \Nata\Http\Response|null
 */
    public function verificar() {
        $sessao = $this->request->getSession();
        if ($this->_login->emPasso($sessao, LoginPlataforma::PENDENTE_2FA) === null) {
            return $this->_redirecionar('/plataforma/entrar');
        }
        $this->title('Verificação · Administração da plataforma');
        $this->set('erro', null);
        if (!$this->request->is('post')) {
            return null;
        }

        if ($this->_login->verificarCodigo((string)$this->request->data('codigo'), (string)$this->request->clientIp(), $sessao)) {
            return $this->_redirecionar('/plataforma');
        }
        if ($this->_login->emPasso($sessao, LoginPlataforma::PENDENTE_2FA) === null) {
            return $this->_redirecionar('/plataforma/entrar');
        }
        $this->set('erro', 'Código inválido.');

        return null;
    }

/**
 * Configuração obrigatória do 2FA (primeiro acesso).
 *
 * @return \Nata\Http\Response|null
 */
    public function configurar2fa() {
        $sessao = $this->request->getSession();
        if ($this->_login->emPasso($sessao, LoginPlataforma::CONFIGURAR_2FA) === null) {
            return $this->_redirecionar('/plataforma/entrar');
        }
        $this->title('Configurar a verificação em dois passos · Administração da plataforma');
        $this->set(['erro' => null, 'codigos' => null]);

        if ($this->request->is('post')) {
            $codigos = $this->_login->confirmarConfiguracao((string)$this->request->data('codigo'), (string)$this->request->clientIp(), $sessao);
            if ($codigos !== null) {
                $this->set('codigos', $codigos);

                return null;
            }
            if ($this->_login->emPasso($sessao, LoginPlataforma::CONFIGURAR_2FA) === null) {
                return $this->_redirecionar('/plataforma/entrar');
            }
            $this->set('erro', 'Código inválido.');
        }

        $this->set('configuracao', $this->_login->iniciarConfiguracao($sessao));

        return null;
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
        $this->_login->sair($this->request->getSession(), (string)$this->request->clientIp());

        return $this->_redirecionar('/plataforma/entrar');
    }

/**
 * Redireciona (303).
 *
 * @param string $url Caminho.
 * @return \Nata\Http\Response
 */
    protected function _redirecionar(string $url) {
        $this->redirect($url, 303, false);

        return $this->response;
    }

}
