<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase;

use App\Command\SchemaMigrate;
use App\Core\Features\Features;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Tenancy\TenantContext;
use Nata\Cache\Cache;
use Nata\Database\ConnectionManager;
use Nata\ORM\TableRegistry;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Base dos testes com base de dados.
 *
 * O schema da base _test é reconstruído uma vez por execução a partir das
 * migrações (núcleo e domínios) e de tests/fixtures/schema_testes.sql. Cada
 * teste corre numa transação desfeita no fim.
 */
abstract class DatabaseTestCase extends TestCase {

/**
 * Se o schema já foi reconstruído nesta execução.
 *
 * @var bool
 */
    protected static bool $_schemaPronto = false;

/**
 * Prepara a base de dados e abre a transação do teste.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();

        if (!self::$_schemaPronto) {
            self::_reconstruirSchema();
            self::$_schemaPronto = true;
        }
        self::_ligacao()->executeStatement("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");

        TableRegistry::clear();
        Features::limparCache();
        // Os limites de tentativas de login vivem na cache: cada teste começa sem falhas.
        Cache::clear(false, 'rate_limit');
        self::_ligacao()->beginTransaction();
    }

/**
 * Desfaz a transação do teste e confirma que nenhum tenant ficou definido.
 *
 * @return void
 */
    protected function tearDown(): void {
        $ligacao = self::_ligacao();
        while ($ligacao->isTransactionActive()) {
            $ligacao->rollBack();
        }
        TableRegistry::clear();
        Features::limparCache();

        $tenantFicou = TenantContext::definido();
        parent::tearDown();
        $this->assertFalse($tenantFicou, 'O teste deixou um tenant definido no TenantContext.');
    }

/**
 * Cria uma freguesia (a tabela tenants é global, sem scoping).
 *
 * @param string $slug Slug.
 * @param array $dados Outros campos.
 * @return \App\Core\Tenancy\Model\Entity\Tenant
 */
    protected function criarTenant(string $slug, array $dados = []): Tenant {
        $tenant = TableRegistry::get('Tenancy.Tenants')->save($dados + [
            'slug' => $slug,
            'nome' => 'Freguesia de ' . ucfirst($slug),
            'dominio' => $slug . '.localhost',
            'cor_primaria' => '#1f5f8b',
            'cor_secundaria' => '#8b3a1f',
            'ativo' => 1,
        ]);
        $this->assertNotEmpty($tenant->id);

        return $tenant;
    }

/**
 * Executa $bloco com $tenant como tenant atual.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia.
 * @param callable $bloco Código.
 * @return mixed
 */
    protected function comTenant(Tenant $tenant, callable $bloco): mixed {
        return TenantContext::executarCom($tenant, $bloco);
    }

/**
 * Ativa ou desativa features numa freguesia.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia.
 * @param array<string, bool> $estados feature => ativa.
 * @return void
 */
    protected function definirFeatures(Tenant $tenant, array $estados): void {
        $this->comTenant($tenant, function () use ($estados) {
            foreach ($estados as $feature => $ativa) {
                Features::definir($feature, $ativa);
            }
        });
    }

/**
 * Ligação Doctrine à base de testes.
 *
 * @return \Doctrine\DBAL\Connection
 */
    protected static function _ligacao() {
        return ConnectionManager::get('test')->getDoctrineConnection();
    }

/**
 * Apaga todas as tabelas da base _test e aplica as migrações e as tabelas de teste.
 *
 * @return void
 * @throws \RuntimeException Se a base não for uma base de testes.
 */
    protected static function _reconstruirSchema(): void {
        $ligacao = self::_ligacao();
        $nomeBase = (string)$ligacao->fetchOne('SELECT DATABASE()');
        if (!str_ends_with($nomeBase, '_test')) {
            throw new RuntimeException(sprintf('Recusado reconstruir "%s": não é uma base *_test.', $nomeBase));
        }

        $ligacao->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($ligacao->fetchFirstColumn('SHOW TABLES') as $tabela) {
            $ligacao->executeStatement('DROP TABLE `' . $tabela . '`');
        }
        $ligacao->executeStatement('SET FOREIGN_KEY_CHECKS = 1');

        $ficheiros = SchemaMigrate::ficheiros();
        $ficheiros['tests/fixtures/schema_testes.sql'] = ROOT . 'tests' . DS . 'fixtures' . DS . 'schema_testes.sql';
        foreach ($ficheiros as $caminho) {
            foreach (SchemaMigrate::instrucoes((string)file_get_contents($caminho)) as $instrucao) {
                $ligacao->executeStatement($instrucao);
            }
        }
    }

}
