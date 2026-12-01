<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Tenancy\TenantContext;
use Nata\Controller\Controller;

/**
 * Páginas de erro.
 *
 * - Dentro de uma freguesia válida (o middleware ErrosDaFreguesia desenha o
 *   erro com o contexto ainda ativo): layout público, com a identidade da freguesia.
 * - Sem freguesia (host desconhecido, ou erro desenhado pelo handler global do
 *   NataPHP): layout neutro.
 */
class Error extends Controller {

/**
 * Títulos e mensagens por código HTTP.
 *
 * @var array<int, array{0: string, 1: string}>
 */
    private const TEXTOS = [
        403 => ['Acesso negado', 'Não tem permissão para ver esta página.'],
        404 => ['Página não encontrada', 'A página que procura não existe ou já não está disponível.'],
    ];

/**
 * Erros 4xx.
 *
 * @param \Throwable $exception Exceção.
 * @param int $code Código HTTP.
 * @return void
 */
    public function error400($exception, $code) {
        $this->_paginaErro((int)$code);
    }

/**
 * Erros 5xx.
 *
 * @param \Throwable $exception Exceção.
 * @param int $code Código HTTP.
 * @return void
 */
    public function error500($exception, $code) {
        $this->_paginaErro((int)$code);
    }

/**
 * Outros erros da aplicação (modo de depuração do handler global).
 *
 * @param \Throwable $exception Exceção.
 * @param int $code Código HTTP.
 * @return void
 */
    public function appError($exception, $code) {
        $this->_paginaErro((int)$code);
    }

/**
 * Prepara a página de erro: template, textos e layout (da freguesia ou neutro).
 *
 * @param int $codigo Código HTTP.
 * @return void
 */
    protected function _paginaErro(int $codigo): void {
        [$titulo, $mensagem] = self::TEXTOS[$codigo] ?? ($codigo >= 500
            ? ['Ocorreu um erro', 'Não foi possível mostrar esta página. Tente novamente dentro de alguns minutos.']
            : ['Pedido inválido', 'Não foi possível responder a este pedido.']);

        $this->viewBuilder()->prefix('');
        $this->viewBuilder()->templatePath('Error');
        $this->viewBuilder()->template($codigo >= 500 ? 'error500' : 'error400');
        $this->response->header(['X-Robots-Tag' => 'noindex']);

        if (TenantContext::definido()) {
            $tenant = TenantContext::atual();
            $this->viewBuilder()->layout('layout');
            $this->title($titulo, (string)$tenant->nome);
            $this->set(App::variaveisDaFreguesia($tenant));
        } else {
            $this->viewBuilder()->layout('layout_erro');
            $this->title($titulo);
            $this->set('css_versao', App::versaoRecurso('css/app.css'));
        }

        $this->set([
            'titulo_erro' => $titulo,
            'mensagem_erro' => $mensagem,
        ]);
    }

}
