<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Features\Features;
use App\Core\Tema\CoresTenant;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Tenancy\TenantContext;
use Nata\Controller\Controller;

/**
 * Controlador base de todas as páginas (da aplicação e dos domínios).
 *
 * Dá às vistas a freguesia do pedido ($tenant), as features ativas ($features),
 * as variáveis CSS das cores da freguesia ($tenant_css) e o horário.
 */
class App extends Controller {

/**
 * Antes de cada ação: as páginas dependem da freguesia, nunca de uma cache partilhada.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $this->response->header('Cache-Control', 'private, no-cache');

        return parent::beforeFilter();
    }

/**
 * Antes de desenhar a vista: identidade da freguesia e features.
 *
 * @return mixed
 */
    public function beforeRender() {
        $tenant = TenantContext::atual();
        if (empty($this->title)) {
            $this->title((string)$tenant->nome);
        }
        $this->set(self::variaveisDaFreguesia($tenant));
        $this->set('csrf_token', (string)($this->request->params['_csrfToken'] ?? ''));

        return parent::beforeRender();
    }

/**
 * Variáveis de vista com a identidade da freguesia, usadas pelo layout público
 * (também pelas páginas de erro de uma freguesia).
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia do pedido.
 * @return array<string, mixed>
 */
    public static function variaveisDaFreguesia(Tenant $tenant): array {
        $cores = CoresTenant::calcular($tenant->cor_primaria, $tenant->cor_secundaria);

        $features = Features::mapa();
        $menu = [];
        foreach (Features::disponiveis() as $feature => $nome) {
            if ($features[$feature]) {
                $menu[] = ['url' => '/' . $feature, 'nome' => $nome];
            }
        }

        return [
            'tenant' => $tenant,
            'tenant_css' => CoresTenant::css($cores['variaveis']),
            'features' => $features,
            'menu' => $menu,
            'horario' => $tenant->linhasHorario(),
            'css_versao' => self::versaoRecurso('css/app.css'),
        ];
    }

/**
 * Versão de um recurso de public/ (data de modificação), para o URL mudar a cada
 * alteração e o recurso poder ficar em cache um ano.
 *
 * @param string $caminho Caminho relativo a public/.
 * @return string
 */
    public static function versaoRecurso(string $caminho): string {
        $ficheiro = ROOT . 'public' . DS . str_replace('/', DS, $caminho);

        return is_file($ficheiro) ? (string)filemtime($ficheiro) : '0';
    }

/**
 * Título da página: "<página> · <freguesia>".
 *
 * @param string $pagina Título da página.
 * @return void
 */
    protected function _titulo(string $pagina): void {
        $this->title($pagina, (string)TenantContext::atual()->nome);
    }

}
