<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use Nata\Controller\Controller;

/**
 * Páginas de erro.
 *
 * São neutras (sem a identidade da freguesia): quando o erro é desenhado, o
 * contexto do tenant já foi limpo, e um 404 pode ser precisamente um host sem
 * freguesia.
 */
class Error extends Controller {

/**
 * Erros 4xx.
 *
 * @param \Throwable $exception Exceção.
 * @param int $code Código HTTP.
 * @return void
 */
    public function error400($exception, $code) {
        $this->_paginaErro('Página não encontrada');
    }

/**
 * Erros 5xx.
 *
 * @param \Throwable $exception Exceção.
 * @param int $code Código HTTP.
 * @return void
 */
    public function error500($exception, $code) {
        $this->_paginaErro('Ocorreu um erro');
    }

/**
 * Outros erros da aplicação.
 *
 * @param \Throwable $exception Exceção.
 * @param int $code Código HTTP.
 * @return void
 */
    public function appError($exception, $code) {
        if ($code >= 500) {
            $this->error500($exception, $code);
            $this->viewBuilder()->template('error500');
        } else {
            $this->error400($exception, $code);
            $this->viewBuilder()->template('error400');
        }
    }

/**
 * Prepara a página de erro com o layout neutro.
 *
 * @param string $titulo Título.
 * @return void
 */
    protected function _paginaErro(string $titulo): void {
        $this->viewBuilder()->prefix('');
        $this->viewBuilder()->layout('layout_erro');
        $this->title($titulo);
        $this->set([
            'titulo_erro' => $titulo,
            'css_versao' => App::versaoRecurso('css/app.css'),
        ]);
    }

}
