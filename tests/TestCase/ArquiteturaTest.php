<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase;

use App\Core\Tenancy\TenantScopedTable;
use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;

/**
 * Regras de arquitetura (ver CLAUDE.md), verificadas no código.
 */
class ArquiteturaTest extends TestCase {

/**
 * Marca que justifica um join() manual em Domain/ (na mesma linha).
 *
 * @var string
 */
    public const JUSTIFICACAO_JOIN = 'junta-aberta: join-justificado:';

/**
 * Padrões proibidos no código de Domain/: [regex => motivo].
 *
 * @return array<string, string>
 */
    public static function padroesProibidos(): array {
        return [
            '/\b(executeQuery|executeStatement|fetchAssociative|fetchAllAssociative|getDoctrineConnection)\s*\(/' => 'SQL direto na ligação: passa ao lado do scoping de tenant.',
            '/\bConnectionManager\b/' => 'Acesso direto à ligação: usar as tabelas de domínio.',
            '/\bNata\\\\Database\\\\Query\b|new\s+DatabaseQuery\b/' => 'Query sem scoping: usar Table::find()/query().',
            '/->execute\s*\(\s*[\'"$]/' => 'SQL em bruto.',
            '/->upsert\s*\(/' => 'UPSERT não passa pelo scoping.',
            '/\bNata\\\\Cache\\\\Cache\b|\bCache::/' => 'Cache só por App\\Core\\Cache\\CacheTenant (chaves por tenant).',
            '/TenantContext::(executarCom|executarComo|semScoping)\b|\bAutorizacaoGlobal\b|\bExecutorTenant\b/' => 'O código de domínio nunca define nem troca o tenant.',
            '/->file\s*\(|\bmove_uploaded_file\s*\(|\breadfile\s*\(/' => 'Ficheiros só por ArmazenamentoFicheiros e pelo controlador Ficheiros.',
            '/->(join|innerJoin|leftJoin|rightJoin)\s*\(/' => 'join() manual não é filtrado por tenant: usar associações (ou justificar).',
        ];
    }

/**
 * Nenhum ficheiro de Domain/ usa padrões proibidos (joins só com justificação).
 *
 * @return void
 */
    public function testDomainNaoUsaPadroesProibidos(): void {
        $violacoes = [];
        foreach (self::_ficheiros(ROOT . 'Domain', ['php', 'tpl']) as $ficheiro) {
            foreach (file($ficheiro) as $numero => $linha) {
                foreach (self::padroesProibidos() as $padrao => $motivo) {
                    if (!preg_match($padrao, $linha)) {
                        continue;
                    }
                    if (str_contains($padrao, 'join') && str_contains($linha, self::JUSTIFICACAO_JOIN)) {
                        continue;
                    }
                    $violacoes[] = sprintf('%s:%d %s', self::_relativo($ficheiro), $numero + 1, $motivo);
                }
            }
        }

        $this->assertSame([], $violacoes, "Regras de arquitetura violadas:\n" . implode("\n", $violacoes));
    }

/**
 * Os padrões detetam o que devem detetar (salvaguarda contra regex que nunca casam).
 *
 * @return void
 */
    public function testPadroesDetetamExemplos(): void {
        $exemplos = [
            '$this->getConnection()->executeQuery("SELECT 1");',
            'use Nata\\Cache\\Cache;',
            'Cache::write("x", 1);',
            '$query->leftJoin(["t" => "tenants"]);',
            'TenantContext::semScoping($auth, "x", fn () => 1);',
            '$this->response->file($caminho);',
            '$query->execute("DELETE FROM noticias");',
        ];
        foreach ($exemplos as $exemplo) {
            $detetado = false;
            foreach (array_keys(self::padroesProibidos()) as $padrao) {
                $detetado = $detetado || (bool)preg_match($padrao, $exemplo);
            }
            $this->assertTrue($detetado, $exemplo);
        }
    }

/**
 * Todas as tabelas de Domain/ estendem TenantScopedTable.
 *
 * @return void
 */
    public function testTabelasDeDomainTemScoping(): void {
        $semScoping = [];
        foreach (self::_ficheiros(ROOT . 'Domain', ['php']) as $ficheiro) {
            if (!str_contains(str_replace('\\', '/', $ficheiro), '/Model/Table/')) {
                continue;
            }
            $codigo = (string)file_get_contents($ficheiro);
            if (!preg_match('/^namespace\s+([^;]+);/m', $codigo, $namespace) || !preg_match('/^(?:abstract\s+|final\s+)?class\s+(\w+)/m', $codigo, $classe)) {
                continue;
            }
            $nome = trim($namespace[1]) . '\\' . $classe[1];
            if (!(new ReflectionClass($nome))->isSubclassOf(TenantScopedTable::class)) {
                $semScoping[] = $nome;
            }
        }

        $this->assertSame([], $semScoping, 'Tabelas de domínio sem TenantScopedTable.');
    }

/**
 * Nenhum recurso (CSS, JS, fontes, imagens) é carregado de domínios de terceiros.
 *
 * @return void
 */
    public function testRecursosSaoLocais(): void {
        $ficheiros = array_merge(
            self::_ficheiros(ROOT . 'templates', ['tpl']),
            self::_ficheiros(ROOT . 'Domain', ['tpl']),
            self::_ficheiros(ROOT . 'resources' . DS . 'css', ['css']),
            self::_ficheiros(ROOT . 'tokens', ['css']),
            [ROOT . 'public' . DS . 'css' . DS . 'app.css']
        );
        $padroes = [
            '/<(link|script|img|source|iframe|video|audio|embed|object)\b[^>]*\b(src|href|data|srcset)\s*=\s*["\']?\s*(https?:)?\/\//i',
            '/url\(\s*["\']?\s*(https?:)?\/\//i',
            '/@import\s+(url\()?\s*["\']?\s*(https?:)?\/\//i',
        ];

        $externos = [];
        foreach ($ficheiros as $ficheiro) {
            $conteudo = (string)file_get_contents($ficheiro);
            foreach ($padroes as $padrao) {
                if (preg_match_all($padrao, $conteudo, $encontrados)) {
                    foreach ($encontrados[0] as $encontrado) {
                        $externos[] = self::_relativo($ficheiro) . ': ' . $encontrado;
                    }
                }
            }
        }

        $this->assertSame([], $externos, 'Recursos de terceiros.');
    }

/**
 * Layout público acessível: lang, viewport sem bloqueio de zoom, skip link e landmarks.
 *
 * @return void
 */
    public function testLayoutAcessivel(): void {
        foreach (['layout.tpl', 'layout_erro.tpl'] as $nome) {
            // Sem os comentários Smarty, que podem falar dos atributos proibidos.
            $layout = (string)preg_replace('/\{\*.*?\*\}/s', '', (string)file_get_contents(ROOT . 'templates' . DS . 'http' . DS . $nome));

            $this->assertStringContainsString('<html lang="pt-PT">', $layout, $nome);
            $this->assertMatchesRegularExpression('/<meta name="viewport" content="width=device-width, initial-scale=1">/', $layout, $nome);
            $this->assertDoesNotMatchRegularExpression('/maximum-scale|user-scalable/i', $layout, $nome);
            $this->assertStringContainsString('href="#conteudo" class="saltar-conteudo"', $layout, $nome);
            $this->assertStringContainsString('<main id="conteudo"', $layout, $nome);
        }

        $layout = (string)file_get_contents(ROOT . 'templates' . DS . 'http' . DS . 'layout.tpl');
        foreach (['<header', '<nav aria-label="Principal"', '<main', '<footer'] as $marco) {
            $this->assertStringContainsString($marco, $layout);
        }
        $this->assertStringContainsString('$tenant->brasao_path', $layout, 'O brasão da freguesia tem de estar no cabeçalho.');
        $this->assertStringContainsString('{$tenant_css nofilter}', $layout, 'As cores da freguesia têm de ser aplicadas no layout.');
    }

/**
 * Os tokens do Ágora não trazem as paletas primary/secondary do gov.pt.
 *
 * @return void
 */
    public function testTokensSemPaletasDoGovPt(): void {
        $tokens = (string)file_get_contents(ROOT . 'tokens' . DS . 'agora.css');

        $this->assertDoesNotMatchRegularExpression('/--color-(primary|secondary)|--color-mask-(primary|secondary)/', $tokens);
        $this->assertStringContainsString('MIT — Copyright (c) AMA', $tokens);
        $this->assertStringContainsString('@ama-pt/agora-design-system, versão 4.0.4', $tokens);
    }

/**
 * Ficheiros com as extensões indicadas, numa pasta.
 *
 * @param string $pasta Pasta.
 * @param array<int, string> $extensoes Extensões.
 * @return array<int, string>
 */
    private static function _ficheiros(string $pasta, array $extensoes): array {
        if (!is_dir($pasta)) {
            return [];
        }
        $ficheiros = [];
        $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pasta, FilesystemIterator::SKIP_DOTS));
        foreach ($iterador as $ficheiro) {
            if (in_array($ficheiro->getExtension(), $extensoes, true)) {
                $ficheiros[] = $ficheiro->getPathname();
            }
        }
        sort($ficheiros);

        return $ficheiros;
    }

/**
 * Caminho relativo à raiz do projeto.
 *
 * @param string $ficheiro Caminho absoluto.
 * @return string
 */
    private static function _relativo(string $ficheiro): string {
        return str_replace('\\', '/', substr($ficheiro, strlen(ROOT)));
    }

}
