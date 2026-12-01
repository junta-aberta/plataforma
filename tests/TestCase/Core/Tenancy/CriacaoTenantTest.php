<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Tenancy;

use App\Command\App as Comando;
use App\Core\Auth\AutorizacaoGlobal;
use App\Core\Features\Features;
use App\Core\Tenancy\CriacaoTenant;
use InvalidArgumentException;
use Nata\ORM\TableRegistry;
use TestCase\DatabaseTestCase;

/**
 * Criação de freguesias: validação, features, horário (JSON), auditoria e avisos de cores.
 */
class CriacaoTenantTest extends DatabaseTestCase {

/**
 * Cria a freguesia com horário, features e avisos de contraste, e regista no audit_log.
 *
 * @return void
 */
    public function testCriaFreguesia(): void {
        $criada = CriacaoTenant::criar([
            'slug' => 'Vale-Exemplo',
            'nome' => 'Freguesia de Vale Exemplo',
            'dominio' => 'Vale-Exemplo.localhost',
            'cor_primaria' => '#1D5C4A',
            'cor_secundaria' => '#b4632a',
            'horario' => [['dias' => 'Segunda a sexta', 'horas' => '9h00–17h30']],
        ], ['noticias', 'agenda'], AutorizacaoGlobal::paraConsola(new Comando()));

        $tenant = TableRegistry::get('Tenancy.Tenants')->get($criada['tenant']->id);
        $this->assertSame('vale-exemplo', $tenant->slug);
        $this->assertSame('vale-exemplo.localhost', $tenant->dominio);
        $this->assertSame('#1d5c4a', $tenant->cor_primaria);
        $this->assertSame([['dias' => 'Segunda a sexta', 'horas' => '9h00–17h30']], $tenant->linhasHorario());

        $estado = $this->comTenant($tenant, fn () => Features::mapa());
        $this->assertTrue($estado['noticias']);
        $this->assertTrue($estado['agenda']);
        $this->assertFalse($estado['atestados']);

        $this->assertNotEmpty($criada['avisos'], 'A cor secundária precisa de ajuste e deve gerar aviso.');
        $this->assertSame(1, (int)self::_ligacao()->fetchOne("SELECT COUNT(*) FROM audit_log WHERE acao = 'tenancy.criar_tenant' AND tenant_id = ?", [$tenant->id]));
    }

/**
 * A configuração de uma feature guarda-se e lê-se como array.
 *
 * @return void
 */
    public function testConfigDeFeature(): void {
        $tenant = $this->criarTenant('config');
        $this->comTenant($tenant, fn () => Features::definir('noticias', true, ['por_pagina' => 12, 'titulo' => 'Últimas']));
        Features::limparCache();

        // O MySQL reordena as chaves dos objetos JSON: compara-se sem ordem.
        $this->assertEquals(['por_pagina' => 12, 'titulo' => 'Últimas'], $this->comTenant($tenant, fn () => Features::config('noticias')));
    }

/**
 * Slug, domínio e cores inválidos, e slug repetido, são recusados.
 *
 * @return void
 */
    public function testDadosInvalidosSaoRecusados(): void {
        $this->criarTenant('existente');
        $autorizacao = AutorizacaoGlobal::paraConsola(new Comando());
        $validos = ['slug' => 'nova', 'nome' => 'Freguesia Nova', 'dominio' => 'nova.localhost'];

        foreach ([
            ['slug' => 'com espaços'],
            ['dominio' => 'sem-ponto'],
            ['cor_primaria' => 'vermelho'],
            ['slug' => 'existente'],
            ['nome' => ''],
        ] as $invalidos) {
            try {
                CriacaoTenant::criar($invalidos + $validos, [], $autorizacao);
                $this->fail('Devia recusar: ' . json_encode($invalidos));
            } catch (InvalidArgumentException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
    }

}
