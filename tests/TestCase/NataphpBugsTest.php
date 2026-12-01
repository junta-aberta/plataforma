<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase;

use Nata\Cache\Cache;
use Nata\Database\Connection;
use Nata\Database\ConnectionManager;
use Nata\Database\Query;
use Nata\Http\Response;
use Nata\Http\Session;
use Nata\ORM\TableRegistry;
use Nata\View\View;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionMethod;

/**
 * Sentinelas dos bugs do NataPHP contornados (docs/nataphp-bugs.md).
 *
 * Cada teste confirma que o bug AINDA existe. Quando o core for corrigido, o
 * sentinela falha: é o sinal para retirar os contornos com o marcador
 * CONTORNO-NATAPHP-<n> e apagar o sentinela.
 */
class NataphpBugsTest extends TestCase {

/**
 * Mensagem de falha de um sentinela.
 *
 * @param int $numero Número do bug.
 * @return string
 */
    private static function _corrigido(int $numero): string {
        return sprintf(
            'O bug NATAPHP-%1$d parece corrigido no core: retirar os contornos marcados CONTORNO-NATAPHP-%1$d '
            . '(git grep -n "CONTORNO-NATAPHP-%1$d"), seguir docs/nataphp-bugs.md e apagar este sentinela.',
            $numero
        );
    }

/**
 * NATAPHP-1: Table::get() com cache e sem 'key' emite um warning.
 *
 * @return void
 */
    public function testBug1GetComCacheEmiteWarning(): void {
        ConnectionManager::config('sentinela_1', ['driver' => 'pdo_sqlite', 'memory' => true, 'dbname' => 'sentinela_1']);
        $db = ConnectionManager::get('sentinela_1')->getDoctrineConnection();
        $db->executeStatement('CREATE TABLE sentinela_artigos (id INTEGER PRIMARY KEY, titulo TEXT)');
        $db->executeStatement("INSERT INTO sentinela_artigos (id, titulo) VALUES (1, 'x')");

        $avisos = [];
        set_error_handler(function ($numero, $mensagem) use (&$avisos) {
            $avisos[] = $mensagem;

            return true;
        });
        try {
            TableRegistry::get('SentinelaArtigos', ['connection' => 'sentinela_1'])->get(1, ['cache' => 'default']);
        } finally {
            restore_error_handler();
            TableRegistry::clear();
            Cache::clear(false, 'default');
        }

        $this->assertNotEmpty(preg_grep('/Undefined property.*Connection::\$config/', $avisos), self::_corrigido(1));
    }

/**
 * NATAPHP-2: Session::start() na CLI chama id() antes de se marcar iniciada.
 *
 * Verificado pelo código-fonte: executar o bug esgotaria a memória do processo.
 *
 * @return void
 */
    public function testBug2SessaoCliChamaIdAntesDeIniciar(): void {
        $metodo = new ReflectionMethod(Session::class, 'start');
        $linhas = array_slice(file($metodo->getFileName()), $metodo->getStartLine() - 1, $metodo->getEndLine() - $metodo->getStartLine() + 1);
        $codigo = implode('', $linhas);
        $ramoCli = substr($codigo, (int)strpos($codigo, '$this->_isCLI'));
        $posicaoId = strpos($ramoCli, '$this->id(');
        $posicaoIniciada = strpos($ramoCli, '_started = true');

        $this->assertTrue($posicaoId !== false && $posicaoIniciada !== false && $posicaoId < $posicaoIniciada, self::_corrigido(2));
    }

/**
 * NATAPHP-3: uma subquery perde os parâmetros acrescentados ao gerar o SQL.
 *
 * @return void
 */
    public function testBug3SubqueryPerdeParametros(): void {
        $connection = new Connection(['driver' => 'pdo_sqlite', 'memory' => true, '_configName' => 'sentinela_3']);
        $subquery = new class($connection) extends Query {

/**
 * Se a condição já foi acrescentada.
 *
 * @var bool
 */
            private bool $_aplicado = false;

/**
 * Acrescenta uma condição só ao gerar o SQL (como a ORM\Query com beforeFind).
 *
 * @return string
 */
            public function sql() {
                if (!$this->_aplicado) {
                    $this->_aplicado = true;
                    $this->andWhere(['A.tenant_id' => 7]);
                }

                return parent::sql();
            }

        };
        $subquery->select('A.id')->from('a', 'A');
        $query = (new Query($connection))->select('B.id')->from('b', 'B')->where(['B.id IN' => $subquery]);

        $marcadores = substr_count($query->sql(), '?');
        $parametros = count($query->getParameterManager()->getPrepared(false));
        $this->assertGreaterThan($parametros, $marcadores, self::_corrigido(3));
    }

/**
 * NATAPHP-4: View::loadHelper() cria propriedades dinâmicas.
 *
 * @return void
 */
    public function testBug4ViewCriaPropriedadesDinamicas(): void {
        $depreciacoes = [];
        set_error_handler(function ($numero, $mensagem) use (&$depreciacoes) {
            $depreciacoes[] = $mensagem;

            return true;
        }, E_DEPRECATED);
        try {
            (new View())->loadHelper('Url');
        } finally {
            restore_error_handler();
        }

        $this->assertNotEmpty(preg_grep('/Creation of dynamic property/', $depreciacoes), self::_corrigido(4));
    }

/**
 * NATAPHP-5: Response::file() fecha um buffer de saída que não abriu.
 *
 * @return void
 */
    public function testBug5FileFechaBufferAlheio(): void {
        $ficheiro = TMP . 'sentinela-5.txt';
        file_put_contents($ficheiro, 'x');
        $nivel = ob_get_level();
        ob_start();
        try {
            (new Response())->file($ficheiro);
            $depois = ob_get_level();
        } finally {
            while (ob_get_level() > $nivel) {
                ob_end_clean();
            }
            unlink($ficheiro);
        }

        $this->assertSame($nivel, $depois, self::_corrigido(5));
    }

/**
 * Cada marcador CONTORNO-NATAPHP-<n> no código tem a sua secção em
 * docs/nataphp-bugs.md e o seu sentinela neste ficheiro.
 *
 * @return void
 */
    public function testMarcadoresEstaoDocumentados(): void {
        $documento = (string)file_get_contents(ROOT . 'docs' . DS . 'nataphp-bugs.md');
        $sentinelas = (string)file_get_contents(__FILE__);
        $numeros = [];
        foreach ([ROOT . 'src', ROOT . 'Domain', ROOT . 'tests', ROOT . 'config'] as $pasta) {
            $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pasta, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($iterador as $ficheiro) {
                if ($ficheiro->getPathname() === __FILE__) {
                    continue;
                }
                preg_match_all('/CONTORNO-NATAPHP-(\d+)/', (string)file_get_contents($ficheiro->getPathname()), $encontrados);
                $numeros = array_merge($numeros, $encontrados[1]);
            }
        }
        preg_match_all('/CONTORNO-NATAPHP-(\d+)/', (string)file_get_contents(ROOT . 'phpunit.xml.dist'), $encontrados);
        $numeros = array_unique(array_merge($numeros, $encontrados[1]));
        sort($numeros);

        $this->assertSame(['1', '2', '3', '4', '5'], array_values($numeros), 'Marcadores encontrados no código.');
        foreach ($numeros as $numero) {
            $this->assertStringContainsString('## NATAPHP-' . $numero . ':', $documento, 'Falta a secção do bug ' . $numero);
            $this->assertStringContainsString('function testBug' . $numero, $sentinelas, 'Falta o sentinela do bug ' . $numero);
        }
    }

}
