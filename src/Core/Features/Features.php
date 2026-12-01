<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Features;

use App\Core\Tenancy\TenantContext;
use InvalidArgumentException;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

/**
 * Feature toggles por freguesia.
 *
 * As features existentes estão em config/features.php (Features.disponiveis). O
 * estado de cada uma está em tenant_features: sem linha, ou com ativo = 0, a
 * feature está desativada.
 *
 * Nos controladores: Features::ativa('noticias'). Nas vistas: a variável
 * $features (feature => bool), definida pelo controlador base. As rotas com o
 * parâmetro 'feature' devolvem 404 quando a feature está desativada
 * (middleware VerificarFeature).
 */
class Features {

/**
 * Estado lido da base de dados, por tenant: [tenantId => [feature => [ativo, config]]].
 *
 * @var array<int, array<string, array{ativo: bool, config: array}>>
 */
    private static array $_estado = [];

/**
 * Features existentes (chave => nome).
 *
 * @return array<string, string>
 */
    public static function disponiveis(): array {
        return (array)Configure::read('Features.disponiveis');
    }

/**
 * Se a feature está ativa no tenant atual.
 *
 * @param string $feature Chave da feature.
 * @return bool
 * @throws \InvalidArgumentException Feature desconhecida.
 */
    public static function ativa(string $feature): bool {
        self::_validar($feature);

        return self::_estadoDoTenant()[$feature]['ativo'] ?? false;
    }

/**
 * Configuração da feature no tenant atual.
 *
 * @param string $feature Chave da feature.
 * @return array
 * @throws \InvalidArgumentException Feature desconhecida.
 */
    public static function config(string $feature): array {
        self::_validar($feature);

        return self::_estadoDoTenant()[$feature]['config'] ?? [];
    }

/**
 * Mapa feature => ativa, de todas as features existentes (para as vistas).
 *
 * @return array<string, bool>
 */
    public static function mapa(): array {
        $mapa = [];
        foreach (array_keys(self::disponiveis()) as $feature) {
            $mapa[$feature] = self::ativa($feature);
        }

        return $mapa;
    }

/**
 * Ativa ou desativa uma feature no tenant atual.
 *
 * @param string $feature Chave da feature.
 * @param bool $ativo Novo estado.
 * @param array|null $config Configuração (null mantém a atual).
 * @return void
 * @throws \InvalidArgumentException Feature desconhecida.
 */
    public static function definir(string $feature, bool $ativo, ?array $config = null): void {
        self::_validar($feature);
        $tabela = TableRegistry::get('Features.TenantFeatures');
        $linha = $tabela->find()->where(['TenantFeatures.feature' => $feature])->first();

        $dados = ['feature' => $feature, 'ativo' => $ativo ? 1 : 0];
        if ($config !== null) {
            // Coluna json: o array é codificado pelo ORM.
            $dados['config'] = $config;
        }
        if ($linha) {
            $dados['id'] = $linha->id;
        }
        $tabela->save($dados);

        self::limparCache();
    }

/**
 * Esquece o estado lido (depois de alterações, ou entre testes).
 *
 * @return void
 */
    public static function limparCache(): void {
        self::$_estado = [];
    }

/**
 * Estado das features do tenant atual (lido uma vez por tenant).
 *
 * @return array<string, array{ativo: bool, config: array}>
 */
    private static function _estadoDoTenant(): array {
        $tenantId = TenantContext::id();
        if (isset(self::$_estado[$tenantId])) {
            return self::$_estado[$tenantId];
        }

        $estado = [];
        $linhas = TableRegistry::get('Features.TenantFeatures')->find()->hydrate(false)->toArray();
        foreach ($linhas as $linha) {
            $config = $linha['config'] ?? null;
            if (is_string($config)) {
                $config = json_decode($config, true);
            }
            $estado[(string)$linha['feature']] = [
                'ativo' => (bool)$linha['ativo'],
                'config' => is_array($config) ? $config : [],
            ];
        }

        return self::$_estado[$tenantId] = $estado;
    }

/**
 * Garante que a feature existe.
 *
 * @param string $feature Chave da feature.
 * @return void
 * @throws \InvalidArgumentException Feature desconhecida.
 */
    private static function _validar(string $feature): void {
        if (!array_key_exists($feature, self::disponiveis())) {
            throw new InvalidArgumentException(sprintf('Feature desconhecida: %s', $feature));
        }
    }

}
