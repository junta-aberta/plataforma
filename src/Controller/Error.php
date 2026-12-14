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
 * Error pages.
 *
 * - Inside a valid tenant (the TenantErrorPages middleware renders the error
 *   with the context still active): public layout, with the tenant's identity.
 * - Without a tenant (unknown host, or an error rendered by NataPHP's global
 *   handler): neutral layout.
 */
class Error extends Controller {

/**
 * Titles and messages by HTTP status code.
 *
 * @var array<int, array{0: string, 1: string}>
 */
    private const MESSAGES = [
        403 => ['Acesso negado', 'Não tem permissão para ver esta página.'],
        404 => ['Página não encontrada', 'A página que procura não existe ou já não está disponível.'],
    ];

/**
 * View helpers of the public layout (Content: the note of the phone number
 * in the footer; Images: the address of the coat of arms).
 *
 * @var array<int, string>
 */
    public $helpers = ['Content', 'Images'];

/**
 * 4xx errors.
 *
 * @param \Throwable $exception Exception.
 * @param int $code HTTP status code.
 * @return void
 */
    public function error400($exception, $code) {
        $this->_errorPage((int)$code);
    }

/**
 * 5xx errors.
 *
 * @param \Throwable $exception Exception.
 * @param int $code HTTP status code.
 * @return void
 */
    public function error500($exception, $code) {
        $this->_errorPage((int)$code);
    }

/**
 * Other application errors (debug mode of the global handler).
 *
 * @param \Throwable $exception Exception.
 * @param int $code HTTP status code.
 * @return void
 */
    public function appError($exception, $code) {
        $this->_errorPage((int)$code);
    }

/**
 * Prepares the error page: template, texts and layout (the tenant's or the
 * neutral one).
 *
 * @param int $statusCode HTTP status code.
 * @return void
 */
    protected function _errorPage(int $statusCode): void {
        [$title, $message] = self::MESSAGES[$statusCode] ?? ($statusCode >= 500
            ? ['Não foi possível mostrar esta página', 'Tente novamente dentro de alguns minutos.']
            : ['Não foi possível abrir esta página', 'Volte à página anterior e tente outra vez.']);

        $this->viewBuilder()->prefix('');
        $this->viewBuilder()->templatePath('Error');
        $this->viewBuilder()->template($statusCode >= 500 ? 'error500' : 'error400');
        $this->response->header(['X-Robots-Tag' => 'noindex']);

        if (TenantContext::isSet()) {
            $tenant = TenantContext::current();
            $this->viewBuilder()->layout('layout');
            $this->title($title, (string)$tenant->name);
            $this->set(App::tenantViewVars($tenant, (string)$this->request->here));
        } else {
            $this->viewBuilder()->layout('error_layout');
            $this->title($title);
            $this->set('css_version', App::assetVersion('css/app.css'));
        }

        $this->set([
            'error_title' => $title,
            'error_message' => $message,
        ]);
    }

}
