<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Tenancy;

use App\Core\Tenancy\Exception\SchemaTenantInvalidoException;
use App\Core\Tenancy\Exception\TenantContextAusenteException;
use App\Core\Tenancy\Exception\TenantViolacaoException;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Tenancy\TenantScopedQuery;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Nata\ORM\TableRegistry;
use RecordNotFoundException;
use TestCase\DatabaseTestCase;
use TestCase\Fixture\Model\Table\TesteFilhos;
use TestCase\Fixture\Model\Table\TestePais;
use TestCase\Fixture\Model\Table\TesteTenantNulo;
use TestCase\Fixture\Model\Table\TesteUniqueErrado;

/**
 * Isolamento entre freguesias: leituras, contagens, updates e deletes nunca
 * cruzam tenants.
 */
class IsolamentoTest extends DatabaseTestCase {

/**
 * Freguesia A.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenantA;

/**
 * Freguesia B.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenantB;

/**
 * Ids das notícias criadas em cada freguesia: ['a' => [...], 'b' => [...]].
 *
 * @var array<string, array<int, int>>
 */
    private array $_ids = [];

/**
 * Duas freguesias com notícias em cada uma.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenantA = $this->criarTenant('alfa');
        $this->_tenantB = $this->criarTenant('beta');

        foreach (['a' => $this->_tenantA, 'b' => $this->_tenantB] as $chave => $tenant) {
            $this->_ids[$chave] = $this->comTenant($tenant, function () use ($chave) {
                $ids = [];
                foreach ([1, 2, 3] as $numero) {
                    $noticia = $this->_noticias()->save([
                        'titulo' => sprintf('Notícia %s%d', $chave, $numero),
                        'slug' => 'noticia-' . $numero,
                    ]);
                    $ids[] = (int)$noticia->id;
                }

                return $ids;
            });
        }
    }

/**
 * find() só devolve os registos do tenant atual.
 *
 * @return void
 */
    public function testFindSoDevolveOTenantAtual(): void {
        $titulos = $this->comTenant($this->_tenantA, fn () => $this->_noticias()->find()->order(['Noticias.id' => 'ASC'])->toArray());
        $titulos = array_map(fn ($noticia) => $noticia->titulo, $titulos);

        $this->assertSame(['Notícia a1', 'Notícia a2', 'Notícia a3'], array_values($titulos));
    }

/**
 * count() e exists() só contam o tenant atual.
 *
 * @return void
 */
    public function testContagensSoDoTenantAtual(): void {
        $this->comTenant($this->_tenantB, function () {
            $this->assertSame(3, $this->_noticias()->find()->count());
            $this->assertFalse($this->_noticias()->exists(['Noticias.id' => $this->_ids['a'][0]]));
            $this->assertTrue($this->_noticias()->exists(['Noticias.id' => $this->_ids['b'][0]]));
        });
    }

/**
 * get() de um registo de outro tenant falha como inexistente.
 *
 * @return void
 */
    public function testGetDeOutroTenantNaoEncontra(): void {
        $this->expectException(RecordNotFoundException::class);
        $this->comTenant($this->_tenantB, fn () => $this->_noticias()->get($this->_ids['a'][0]));
    }

/**
 * save() com a PK de um registo de outro tenant é recusado e não altera nada.
 *
 * @return void
 */
    public function testSaveComPkDeOutroTenantERecusado(): void {
        try {
            $this->comTenant($this->_tenantB, fn () => $this->_noticias()->save([
                'id' => $this->_ids['a'][0],
                'titulo' => 'Sequestrada',
            ]));
            $this->fail('Devia ter recusado.');
        } catch (TenantViolacaoException $exception) {
            $this->assertStringContainsString('outro tenant', $exception->getMessage());
        }

        $titulo = $this->comTenant($this->_tenantA, fn () => $this->_noticias()->get($this->_ids['a'][0])->titulo);
        $this->assertSame('Notícia a1', $titulo);
    }

/**
 * save() com tenant_id de outro tenant é recusado.
 *
 * @return void
 */
    public function testSaveComTenantIdAlheioERecusado(): void {
        $this->expectException(TenantViolacaoException::class);
        $this->comTenant($this->_tenantB, fn () => $this->_noticias()->save([
            'tenant_id' => $this->_tenantA->id,
            'titulo' => 'Intrusa',
            'slug' => 'intrusa',
        ]));
    }

/**
 * Mudar o tenant_id de um registo existente é recusado.
 *
 * @return void
 */
    public function testMudarTenantIdERecusado(): void {
        $this->expectException(TenantViolacaoException::class);
        $this->comTenant($this->_tenantA, function () {
            $noticia = $this->_noticias()->get($this->_ids['a'][0]);
            $noticia->set('tenant_id', $this->_tenantB->id);
            $this->_noticias()->save($noticia);
        });
    }

/**
 * Um insert recebe o tenant_id do contexto.
 *
 * @return void
 */
    public function testInsertRecebeOTenantDoContexto(): void {
        $noticia = $this->comTenant($this->_tenantB, fn () => $this->_noticias()->save(['titulo' => 'Nova', 'slug' => 'nova']));

        $this->assertSame((int)$this->_tenantB->id, (int)$noticia->tenant_id);
        $this->assertSame((int)$this->_tenantB->id, (int)self::_ligacao()->fetchOne('SELECT tenant_id FROM noticias WHERE id = ?', [$noticia->id]));
    }

/**
 * O mesmo slug pode existir em freguesias diferentes (UNIQUE começa por tenant_id).
 *
 * @return void
 */
    public function testUniqueEPorTenant(): void {
        $noticia = $this->comTenant($this->_tenantB, fn () => $this->_noticias()->save(['titulo' => 'Outra', 'slug' => 'noticia-9']));
        $mesmoSlug = $this->comTenant($this->_tenantA, fn () => $this->_noticias()->save(['titulo' => 'Mesmo slug', 'slug' => 'noticia-9']));

        $this->assertNotSame((int)$noticia->id, (int)$mesmoSlug->id);
        $this->assertSame('Outra', self::_ligacao()->fetchOne('SELECT titulo FROM noticias WHERE id = ?', [$noticia->id]));
    }

/**
 * updateAll() só altera o tenant atual.
 *
 * @return void
 */
    public function testUpdateAllSoAlteraOTenantAtual(): void {
        $alteradas = $this->comTenant($this->_tenantA, fn () => $this->_noticias()->updateAll(['resumo' => 'alterado'], ['id >' => 0]));

        $this->assertSame(3, $alteradas);
        $this->assertSame(0, (int)self::_ligacao()->fetchOne("SELECT COUNT(*) FROM noticias WHERE tenant_id = ? AND resumo = 'alterado'", [$this->_tenantB->id]));
    }

/**
 * updateAll() não pode mover registos para outra freguesia (mudar tenant_id).
 *
 * @return void
 */
    public function testUpdateAllNaoMudaTenantId(): void {
        try {
            $this->comTenant($this->_tenantA, fn () => $this->_noticias()->updateAll(['tenant_id' => $this->_tenantB->id], ['id >' => 0]));
            $this->fail('Devia ter recusado.');
        } catch (TenantViolacaoException $exception) {
            $this->assertStringContainsString('tenant_id', $exception->getMessage());
        }

        $this->assertSame(3, (int)self::_ligacao()->fetchOne('SELECT COUNT(*) FROM noticias WHERE tenant_id = ?', [$this->_tenantA->id]));
    }

/**
 * Guardar uma entidade existente do próprio tenant continua a funcionar.
 *
 * @return void
 */
    public function testGuardarEntidadeDoProprioTenant(): void {
        $this->comTenant($this->_tenantA, function () {
            $this->_noticias()->save(['id' => $this->_ids['a'][1], 'titulo' => 'Editada']);
            $this->assertSame('Editada', $this->_noticias()->get($this->_ids['a'][1])->titulo);
        });
    }

/**
 * updateAll() com o id de outro tenant não altera nada.
 *
 * @return void
 */
    public function testUpdateAllComIdAlheioNaoAltera(): void {
        $alteradas = $this->comTenant($this->_tenantB, fn () => $this->_noticias()->updateAll(['titulo' => 'x'], ['id' => $this->_ids['a'][0]]));

        $this->assertSame(0, $alteradas);
        $this->assertSame('Notícia a1', self::_ligacao()->fetchOne('SELECT titulo FROM noticias WHERE id = ?', [$this->_ids['a'][0]]));
    }

/**
 * delete() de uma entidade de outro tenant não apaga nada.
 *
 * @return void
 */
    public function testDeleteDeOutroTenantNaoApaga(): void {
        $apagou = $this->comTenant($this->_tenantB, fn () => $this->_noticias()->delete(['id' => $this->_ids['a'][0]]));

        $this->assertFalse($apagou);
        $this->assertSame(1, (int)self::_ligacao()->fetchOne('SELECT COUNT(*) FROM noticias WHERE id = ?', [$this->_ids['a'][0]]));
    }

/**
 * deleteAll() só apaga o tenant atual.
 *
 * @return void
 */
    public function testDeleteAllSoApagaOTenantAtual(): void {
        $apagadas = $this->comTenant($this->_tenantA, fn () => $this->_noticias()->deleteAll(['id >' => 0]));

        $this->assertSame(3, $apagadas);
        $this->assertSame(3, (int)self::_ligacao()->fetchOne('SELECT COUNT(*) FROM noticias WHERE tenant_id = ?', [$this->_tenantB->id]));
    }

/**
 * Associações (contain) só trazem registos do tenant atual, e a FK composta
 * impede relações entre freguesias na própria base de dados.
 *
 * @return void
 */
    public function testAssociacoesNaoCruzamTenants(): void {
        $paiA = $this->comTenant($this->_tenantA, function () {
            $pai = TableRegistry::get(TestePais::class)->save(['nome' => 'Pai A']);
            TableRegistry::get(TesteFilhos::class)->save(['teste_pai_id' => $pai->id, 'nome' => 'Filho A']);

            return $pai;
        });
        $this->comTenant($this->_tenantB, function () {
            $pai = TableRegistry::get(TestePais::class)->save(['nome' => 'Pai B']);
            TableRegistry::get(TesteFilhos::class)->save(['teste_pai_id' => $pai->id, 'nome' => 'Filho B']);
        });

        $pais = $this->comTenant($this->_tenantA, fn () => TableRegistry::get(TestePais::class)->find()->contain(['TesteFilhos'])->toArray());
        $this->assertCount(1, $pais);
        $this->assertSame('Pai A', $pais[0]->nome);
        $nomesFilhos = [];
        foreach ($pais[0]->teste_filhos as $filho) {
            $nomesFilhos[] = $filho->nome;
        }
        $this->assertSame(['Filho A'], $nomesFilhos);

        $filhos = $this->comTenant($this->_tenantA, fn () => TableRegistry::get(TesteFilhos::class)->find()->contain(['TestePais'])->toArray());
        $this->assertCount(1, $filhos);
        $this->assertSame('Pai A', $filhos[0]->teste_pai->nome);

        // Um filho na freguesia B a apontar para o pai da A: a FK composta recusa.
        $this->expectException(ForeignKeyConstraintViolationException::class);
        $this->comTenant($this->_tenantB, fn () => TableRegistry::get(TesteFilhos::class)->save(['teste_pai_id' => $paiA->id, 'nome' => 'Intruso']));
    }

/**
 * Sem tenant definido, nenhuma query a uma tabela de domínio corre.
 *
 * @return void
 */
    public function testSemTenantFalhaFechado(): void {
        $operacoes = [
            'find' => fn () => $this->_noticias()->find()->toArray(),
            'count' => fn () => $this->_noticias()->find()->count(),
            'save' => fn () => $this->_noticias()->save(['titulo' => 'x', 'slug' => 'x']),
            'updateAll' => fn () => $this->_noticias()->updateAll(['titulo' => 'x'], ['id >' => 0]),
            'deleteAll' => fn () => $this->_noticias()->deleteAll(['id >' => 0]),
        ];
        foreach ($operacoes as $nome => $operacao) {
            try {
                $operacao();
                $this->fail($nome . ' devia ter falhado sem tenant.');
            } catch (TenantContextAusenteException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
        $this->assertSame(6, (int)self::_ligacao()->fetchOne('SELECT COUNT(*) FROM noticias'));
    }

/**
 * A condição de tenant aparece uma só vez, mesmo com o SQL gerado várias vezes,
 * com clones (count) e com paginação.
 *
 * @return void
 */
    public function testCondicaoDeTenantEIdempotente(): void {
        $this->comTenant($this->_tenantA, function () {
            $query = $this->_noticias()->find()->where(['Noticias.titulo LIKE' => 'Notícia%']);
            $query->sql();
            $query->sql();
            $this->assertSame(1, substr_count($query->sql(), 'tenant_id'));

            $clone = clone $query;
            $this->assertSame(1, substr_count($clone->sql(), 'tenant_id'));

            $this->assertSame(3, $query->count());
            $this->assertSame(1, substr_count($query->sql(), 'tenant_id'));

            $pagina = $this->_noticias()->find()->order(['Noticias.id' => 'ASC'])->page(2, 2);
            $this->assertSame(3, $pagina->count());
            $this->assertCount(1, $pagina->toArray());
            $this->assertSame(1, substr_count($pagina->sql(), 'tenant_id'));
        });
    }

/**
 * where() depois de gerado o SQL volta a aplicar a condição.
 *
 * @return void
 */
    public function testWhereDepoisDoSqlReaplicaACondicao(): void {
        $this->comTenant($this->_tenantA, function () {
            $query = $this->_noticias()->find();
            $query->sql();
            $query->where(['Noticias.id >' => 0]);

            $this->assertSame(1, substr_count($query->sql(), 'tenant_id'));
            $this->assertSame(3, $query->count());
        });
    }

/**
 * Subqueries de domínio têm a sua própria condição, uma vez.
 *
 * @return void
 */
    public function testSubqueryTemCondicaoPropria(): void {
        $this->comTenant($this->_tenantB, function () {
            $subquery = $this->_noticias()->find()->select(['Noticias.id']);
            $query = $this->_noticias()->find()->where(['Noticias.id IN' => $subquery]);
            $sql = $query->sql();

            $this->assertSame(2, substr_count($sql, 'tenant_id'));
            $this->assertSame(3, $query->count());
        });
    }

/**
 * A cache de get() tem a chave do tenant: com a mesma chave nas duas freguesias,
 * uma nunca recebe o registo em cache da outra.
 *
 * @return void
 */
    public function testCacheDeGetEPorTenant(): void {
        $id = $this->_ids['a'][0];
        // Com a chave gerada pelo core e com uma chave explícita igual nas duas freguesias.
        foreach ([['cache' => 'default'], ['cache' => 'default', 'key' => 'noticia_' . $id]] as $opcoes) {
            $titulo = $this->comTenant($this->_tenantA, fn () => $this->_noticias()->get($id, $opcoes)->titulo);
            $this->assertSame('Notícia a1', $titulo);

            try {
                $this->comTenant($this->_tenantB, fn () => $this->_noticias()->get($id, $opcoes));
                $this->fail('A freguesia B recebeu da cache o registo da A: ' . json_encode($opcoes));
            } catch (RecordNotFoundException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
    }

/**
 * SQL em bruto, UPSERT e truncate são recusados.
 *
 * @return void
 */
    public function testOperacoesSemScopingSaoRecusadas(): void {
        $this->comTenant($this->_tenantA, function () {
            foreach ([
                'execute' => fn () => $this->_noticias()->query()->execute('SELECT * FROM noticias'),
                'upsert' => fn () => $this->_noticias()->query()->upsert('noticias'),
                'truncate' => fn () => $this->_noticias()->truncate(),
                'from' => fn () => $this->_noticias()->query()->from('tenants'),
            ] as $nome => $operacao) {
                try {
                    $operacao();
                    $this->fail($nome . ' devia ser recusado.');
                } catch (TenantViolacaoException $exception) {
                    $this->assertNotEmpty($exception->getMessage());
                }
            }
        });
        $this->assertSame(6, (int)self::_ligacao()->fetchOne('SELECT COUNT(*) FROM noticias'));
    }

/**
 * As tabelas de domínio devolvem sempre queries com scoping.
 *
 * @return void
 */
    public function testQueriesSaoComScoping(): void {
        $this->assertInstanceOf(TenantScopedQuery::class, $this->_noticias()->find());
        $this->assertInstanceOf(TenantScopedQuery::class, $this->_noticias()->query());
    }

/**
 * Um UNIQUE que não começa por tenant_id ou um tenant_id que aceita NULL
 * impedem a tabela de funcionar.
 *
 * @return void
 */
    public function testSchemaInvalidoERecusado(): void {
        foreach ([TesteUniqueErrado::class => 'tem de começar por tenant_id', TesteTenantNulo::class => 'NOT NULL'] as $classe => $mensagem) {
            try {
                $this->comTenant($this->_tenantA, fn () => TableRegistry::get($classe)->find()->toArray());
                $this->fail($classe . ' devia ser recusada.');
            } catch (SchemaTenantInvalidoException $exception) {
                $this->assertStringContainsString($mensagem, $exception->getMessage());
            }
        }
    }

/**
 * Tabela de notícias.
 *
 * @return \Domain\Noticias\Model\Table\Noticias
 */
    private function _noticias() {
        return TableRegistry::get('Noticias.Noticias');
    }

}
