<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Tenancy;

use App\Core\Tenancy\Exception\TenantViolacaoException;
use App\Core\Tenancy\TenantScopedTable;
use Doctrine\DBAL\Types\Type;
use FilesystemIterator;
use Nata\ORM\TableRegistry;
use RecordNotFoundException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use TestCase\DatabaseTestCase;

/**
 * Isolamento de TODAS as tabelas de domínio, descobertas automaticamente.
 *
 * Cada classe que estende TenantScopedTable em src/ ou Domain/ fica coberta sem
 * escrever testes novos: cria-se um registo no tenant A e confirma-se que no
 * tenant B find, count, get, exists, updateAll, delete e deleteAll não o veem
 * nem o alteram.
 */
class IsolamentoGenericoTest extends DatabaseTestCase {

/**
 * Tabelas de domínio da aplicação: [classe => [classe]].
 *
 * @return array<string, array{0: string}>
 */
    public static function tabelasDeDominio(): array {
        $tabelas = [];
        foreach (self::_ficheirosDeTabelas() as $ficheiro) {
            $classe = self::_classeDoFicheiro($ficheiro);
            if ($classe === null || !class_exists($classe)) {
                continue;
            }
            $reflexao = new ReflectionClass($classe);
            if ($reflexao->isAbstract() || !$reflexao->isSubclassOf(TenantScopedTable::class)) {
                continue;
            }
            $tabelas[$classe] = [$classe];
        }
        ksort($tabelas);

        return $tabelas;
    }

/**
 * A descoberta encontra as tabelas de domínio conhecidas (salvaguarda contra uma
 * descoberta vazia, que faria o teste passar sem testar nada).
 *
 * @return void
 */
    public function testDescobreAsTabelasDeDominio(): void {
        $classes = array_keys(self::tabelasDeDominio());

        foreach (['Domain\\Noticias\\Model\\Table\\Noticias', 'App\\Core\\Features\\Model\\Table\\TenantFeatures', 'App\\Core\\Ficheiros\\Model\\Table\\Ficheiros'] as $esperada) {
            $this->assertContains($esperada, $classes);
        }
    }

/**
 * Um registo do tenant A é invisível e intocável a partir do tenant B.
 *
 * @dataProvider tabelasDeDominio
 * @param string $classe Classe da tabela.
 * @return void
 */
    public function testRegistoDoTenantANaoEVistoNemAlteradoNoTenantB(string $classe): void {
        $tenantA = $this->criarTenant('generico-a');
        $tenantB = $this->criarTenant('generico-b');
        $tabela = TableRegistry::get($classe);
        $nomeTabela = $tabela->table();
        $alias = $tabela->alias();
        $chave = (string)((array)$tabela->primaryKey())[0];

        // FKs para outras tabelas de domínio não interessam aqui: só o isolamento.
        self::_ligacao()->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        try {
            $registo = $this->comTenant($tenantA, fn () => $tabela->save(self::_valoresDeExemplo($tabela)));
        } finally {
            self::_ligacao()->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
        }
        $this->assertNotEmpty($registo, $classe . ': não foi possível criar o registo de exemplo.');
        $id = $registo->get($chave);
        $linhaOriginal = self::_ligacao()->fetchAssociative(sprintf('SELECT * FROM `%s` WHERE `%s` = ?', $nomeTabela, $chave), [$id]);
        $this->assertSame((int)$tenantA->id, (int)$linhaOriginal['tenant_id']);

        $this->comTenant($tenantB, function () use ($tabela, $alias, $chave, $id, $classe) {
            $this->assertNull($tabela->find()->where([$alias . '.' . $chave => $id])->first(), $classe . ': find');
            $this->assertSame(0, $tabela->find()->count(), $classe . ': count');
            $this->assertFalse($tabela->exists([$alias . '.' . $chave => $id]), $classe . ': exists');
            try {
                $tabela->get($id);
                $this->fail($classe . ': get devia falhar.');
            } catch (RecordNotFoundException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
            $this->assertSame(0, $tabela->updateAll(['updated' => '2000-01-01 00:00:00'], [$chave => $id], ['timestamps' => false]), $classe . ': updateAll');
            $this->assertFalse($tabela->delete([$chave => $id]), $classe . ': delete');
            $this->assertSame(0, $tabela->deleteAll([$chave => $id]), $classe . ': deleteAll');
            try {
                $tabela->updateAll(['tenant_id' => 0], [$chave => $id]);
                $this->fail($classe . ': mudar tenant_id devia falhar.');
            } catch (TenantViolacaoException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        });

        $linhaDepois = self::_ligacao()->fetchAssociative(sprintf('SELECT * FROM `%s` WHERE `%s` = ?', $nomeTabela, $chave), [$id]);
        $this->assertSame($linhaOriginal, $linhaDepois, $classe . ': o registo do tenant A foi alterado.');
    }

/**
 * Valores para as colunas obrigatórias de uma tabela (sem id, tenant_id e datas
 * automáticas).
 *
 * @param \Nata\ORM\Table $tabela Tabela.
 * @return array<string, mixed>
 */
    private static function _valoresDeExemplo($tabela): array {
        $schema = $tabela->schema();
        $valores = [];
        foreach ($schema->columns() as $nome) {
            $coluna = $schema->column($nome);
            if (in_array($nome, ['id', 'tenant_id', 'created', 'updated'], true) || $coluna->getAutoincrement()) {
                continue;
            }
            if (!$coluna->getNotnull() || $coluna->getDefault() !== null) {
                continue;
            }
            $tipo = Type::getTypeRegistry()->lookupName($coluna->getType());
            $valores[$nome] = match (true) {
                in_array($tipo, ['integer', 'smallint', 'bigint', 'boolean'], true) => 1,
                in_array($tipo, ['decimal', 'float'], true) => '1',
                in_array($tipo, ['datetime', 'datetime_immutable', 'datetimetz'], true) => '2026-01-01 10:00:00',
                in_array($tipo, ['date', 'date_immutable'], true) => '2026-01-01',
                $tipo === 'time' => '10:00:00',
                $tipo === 'json' => '{}',
                default => substr('isolamento-' . bin2hex(random_bytes(6)), 0, max(1, (int)($coluna->getLength() ?: 255))),
            };
        }

        return $valores;
    }

/**
 * Ficheiros PHP em pastas Model/Table de src/ e Domain/.
 *
 * @return array<int, string>
 */
    private static function _ficheirosDeTabelas(): array {
        $ficheiros = [];
        foreach ([ROOT . 'src', ROOT . 'Domain'] as $raiz) {
            $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz, FilesystemIterator::SKIP_DOTS));
            foreach ($iterador as $ficheiro) {
                $caminho = str_replace('\\', '/', $ficheiro->getPathname());
                if ($ficheiro->getExtension() === 'php' && str_contains($caminho, '/Model/Table/')) {
                    $ficheiros[] = $ficheiro->getPathname();
                }
            }
        }
        sort($ficheiros);

        return $ficheiros;
    }

/**
 * Nome completo da classe declarada num ficheiro.
 *
 * @param string $ficheiro Caminho.
 * @return string|null
 */
    private static function _classeDoFicheiro(string $ficheiro): ?string {
        $codigo = (string)file_get_contents($ficheiro);
        if (!preg_match('/^namespace\s+([^;]+);/m', $codigo, $namespace) || !preg_match('/^(?:abstract\s+|final\s+)?class\s+(\w+)/m', $codigo, $classe)) {
            return null;
        }

        return trim($namespace[1]) . '\\' . $classe[1];
    }

}
