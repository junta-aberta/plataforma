<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Ficheiros\ArmazenamentoFicheiros;
use App\Core\Ficheiros\PoliticaFicheiros;
use NotFoundException;
use TestCase\DatabaseTestCase;
use TestCase\HttpRequests;

/**
 * Ficheiros privados (só pelo controlador, com tenant e permissão) e públicos
 * (pasta pública separada por freguesia).
 */
class FicheirosTest extends DatabaseTestCase {

    use HttpRequests;

/**
 * Categoria de teste com acesso permitido.
 *
 * @var string
 */
    private const CATEGORIA_PERMITIDA = 'teste-permitido';

/**
 * Ficheiro temporário de origem.
 *
 * @var string
 */
    private string $_origem;

/**
 * Cria o ficheiro de origem e regista a política da categoria de teste.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_origem = TMP . 'origem-' . bin2hex(random_bytes(4)) . '.pdf';
        file_put_contents($this->_origem, '%PDF-1.4 conteúdo de teste');
        PoliticaFicheiros::registar(self::CATEGORIA_PERMITIDA, fn () => true);
    }

/**
 * Remove o ficheiro de origem e a política.
 *
 * @return void
 */
    protected function tearDown(): void {
        @unlink($this->_origem);
        PoliticaFicheiros::remover(self::CATEGORIA_PERMITIDA);
        parent::tearDown();
    }

/**
 * Um ficheiro privado fica fora da pasta pública, com nome UUID, na pasta da
 * sua freguesia.
 *
 * @return void
 */
    public function testPrivadoFicaForaDaPastaPublicaComNomeUuid(): void {
        $tenant = $this->criarTenant('ficheiros-a');
        $ficheiro = $this->comTenant($tenant, fn () => ArmazenamentoFicheiros::guardarPrivado($this->_origem, 'Atestado de residência.pdf', 'atestados'));

        $caminho = ArmazenamentoFicheiros::caminhoAbsoluto($ficheiro);
        $this->assertFileExists($caminho);
        $this->assertStringStartsWith(ArmazenamentoFicheiros::pastaPrivada() . $tenant->id . DS . 'atestados' . DS, $caminho);
        $this->assertStringNotContainsString(DS . 'public' . DS, $caminho);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', basename($caminho));
        $this->assertSame('Atestado de residência.pdf', $ficheiro->nome_original);
    }

/**
 * Um ficheiro do tenant A pedido a partir do host do tenant B dá 404; no host
 * de A, com permissão, é servido.
 *
 * @return void
 */
    public function testFicheiroDeOutraFreguesiaDa404(): void {
        $tenantA = $this->criarTenant('ficheiros-a');
        $this->criarTenant('ficheiros-b');
        $ficheiro = $this->comTenant($tenantA, fn () => ArmazenamentoFicheiros::guardarPrivado($this->_origem, 'anexo.pdf', self::CATEGORIA_PERMITIDA));

        try {
            $this->get('ficheiros-b.localhost', '/ficheiros/' . $ficheiro->uuid);
            $this->fail('Devia dar 404.');
        } catch (NotFoundException $exception) {
            $this->assertSame(404, $exception->getCode());
        }

        // Response::file() fecha um buffer de saída: abre-se um próprio para não fechar o do PHPUnit.
        $nivel = ob_get_level();
        ob_start();
        try {
            $resposta = $this->get('ficheiros-a.localhost', '/ficheiros/' . $ficheiro->uuid);
        } finally {
            while (ob_get_level() > $nivel) {
                ob_end_clean();
            }
        }
        $this->assertSame(200, $resposta->statusCode());
        $this->assertSame('private, no-store', $resposta->header()['Cache-Control'] ?? null);
    }

/**
 * Sem política para a categoria, o acesso é recusado (404, sem revelar que existe).
 *
 * @return void
 */
    public function testSemPoliticaDa404(): void {
        $tenant = $this->criarTenant('sem-politica');
        $ficheiro = $this->comTenant($tenant, fn () => ArmazenamentoFicheiros::guardarPrivado($this->_origem, 'anexo.pdf', 'categoria-sem-politica'));

        $this->expectException(NotFoundException::class);
        $this->get('sem-politica.localhost', '/ficheiros/' . $ficheiro->uuid);
    }

/**
 * Um ficheiro público vai para public/tenants/{tenant_id}/; o caminho é o URL.
 *
 * @return void
 */
    public function testPublicoFicaNaPastaPublicaDaFreguesia(): void {
        $tenant = $this->criarTenant('publico');
        $ficheiro = $this->comTenant($tenant, fn () => ArmazenamentoFicheiros::guardarPublico($this->_origem, 'imagem.pdf', 'noticias'));

        $this->assertMatchesRegularExpression('#^tenants/' . $tenant->id . '/noticias/[0-9a-f-]{36}\.pdf$#', $ficheiro->caminho);
        $this->assertFileExists(ArmazenamentoFicheiros::pastaPublica() . str_replace('/', DS, $ficheiro->caminho));
    }

}
