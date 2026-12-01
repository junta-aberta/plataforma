# Bugs do NataPHP contornados no Junta Aberta

Versão afetada: `nataphp/core` **v1.1.8** (a instalada em `composer.lock`). Os caminhos e as linhas referem-se a essa versão.

Cada bug tem:
- uma reprodução em PHPUnit, para colar em `tests/` do core (usa SQLite em memória, como os testes existentes do core);
- o contorno no Junta Aberta, marcado no código com `CONTORNO-NATAPHP-<n>`. Para os encontrar: `git grep -n "CONTORNO-NATAPHP"`;
- um teste-sentinela em `tests/TestCase/NataphpBugsTest.php`, que **falha quando o bug for corrigido** no core e indica que contornos retirar.

Depois de corrigir um bug no core e atualizar o `nataphp/core` aqui:
1. `vendor/bin/phpunit --filter NataphpBugsTest`: o sentinela do bug corrigido falha.
2. Retirar os contornos com o marcador desse número (instruções em cada secção).
3. Apagar o sentinela e a secção deste ficheiro (ou passá-la para "Corrigidos").

---

## NATAPHP-1: `Table::get()` com cache lê uma propriedade que não existe

**Onde:** `src/ORM/Table.php:1070`, em `get()`, quando há `'cache'` e não há `'key'`:

```php
$cacheKey = sprintf("get:%s.%s%s", $this->connection()->config, $this->table(), json_encode($primaryKey));
```

`Nata\Database\Connection` não tem a propriedade `config`: o nome da configuração está em `getConfigName()`.

**Atual:** warning `Undefined property: Nata\Database\Connection::$config`. A chave fica `get:.<tabela>[…]`, sem o nome da ligação, e duas ligações com a mesma tabela partilham a entrada de cache.
**Esperado:** sem warning; chave `get:<configuração>.<tabela>[…]`.
**Correção sugerida:** `$this->connection()->getConfigName()`.

**Reprodução (core):**

```php
<?php
namespace Nata\Test\ORM;

use Nata\Cache\Cache;
use Nata\Core\Configure;
use Nata\Database\ConnectionManager;
use Nata\ORM\TableRegistry;
use PHPUnit\Framework\TestCase;

class GetCacheKeyTest extends TestCase {

    public function testGetComCacheNaoEmiteWarning(): void {
        ConnectionManager::config('get_cache', ['driver' => 'pdo_sqlite', 'memory' => true, 'dbname' => 'get_cache']);
        Configure::write('Database.config', 'get_cache');
        $db = ConnectionManager::get('get_cache')->getDoctrineConnection();
        $db->executeStatement('CREATE TABLE artigos (id INTEGER PRIMARY KEY, titulo TEXT)');
        $db->executeStatement("INSERT INTO artigos (id, titulo) VALUES (1, 'Olá')");
        Cache::config('get_cache', ['engine' => ['File'], 'path' => TMP . 'cache' . DS, 'duration' => 60]);

        $avisos = [];
        set_error_handler(function ($numero, $mensagem) use (&$avisos) {
            $avisos[] = $mensagem;
            return true;
        });
        try {
            $artigo = TableRegistry::get('Artigos')->get(1, ['cache' => 'get_cache']);
        } finally {
            restore_error_handler();
        }

        $this->assertSame('Olá', $artigo->titulo);
        $this->assertSame([], $avisos); // falha na v1.1.8: "Undefined property: ...Connection::$config"
    }

}
```

**Contorno no Junta Aberta (CONTORNO-NATAPHP-1):** `tests/TestCase/Core/Tenancy/IsolamentoTest.php`, `testCacheDeGetEPorTenant()`, passa uma `'key'` explícita. O código da aplicação não usa `get()` com cache sem chave.
**Retirar:** no teste, acrescentar também o caso sem `'key'` (o isolamento por tenant tem de se manter: a `TenantScopedQuery::cache()` prefixa a chave).

---

## NATAPHP-2: `Session` entra em recursão infinita na linha de comandos

**Onde:** `src/Http/Session.php:372-376`, em `start()`, ramo CLI:

```php
if ($this->_isCLI) {
    $_SESSION = [];
    $this->id('cli');            // id() chama start() porque _started ainda é false
    return $this->_started = true;
}
```

e `id()` (`:562`) começa por `if (!$this->started()) { $this->start(); }`.

**Atual:** qualquer `read()`, `write()`, `check()` ou `id()` na CLI (testes, comandos) entra em `start() → id() → start() → …` até esgotar a memória ou a pilha (com Xdebug: "possible infinite loop … stack depth of '256'").
**Esperado:** na CLI, a sessão funciona em memória (`$_SESSION`).
**Correção sugerida:** marcar `$this->_started = true` antes de `$this->id('cli')`, ou chamar `session_id('cli')` diretamente em vez de `$this->id()`.

**Reprodução (core):** correr num processo à parte, porque o bug esgota a memória.

```php
<?php
namespace Nata\Test\Http;

use Nata\Http\Session;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

class SessionCliTest extends TestCase {

    #[RunInSeparateProcess]
    public function testSessaoFuncionaNaCli(): void {
        $session = new Session(['cookie' => 'teste']);
        $session->write('a', 1);              // v1.1.8: recursão infinita aqui

        $this->assertSame(1, $session->read('a'));
    }

}
```

**Contorno no Junta Aberta (CONTORNO-NATAPHP-2):** `tests/TestCase/Core/Auth/SessaoTenantTest.php` usa uma sessão em memória (subclasse de `Session`), em vez da sessão real.
**Retirar:** usar a `Session` real no teste e acrescentar um teste HTTP completo: pedido com o cookie de sessão de outra freguesia, que tem de ser destruída. Nota: em `SessaoTenant`, só verificar a sessão quando há cookie **não** é um contorno e fica.

---

## NATAPHP-3: subqueries leem os parâmetros antes de gerar o SQL

**Onde:** `src/Database/Query/Comparison.php`:

```php
// :167-169, _getValueSql()
$this->_params = $this->_value->params();
return sprintf('%s %s (%s)', $this->_field, $this->_operator, $this->_value->sql());

// :204-206, _prepareValue()
$this->_mergeParams($value->params());
$value = '(' . $value->sql() . ')';
```

Uma query que acrescenta condições ao gerar o SQL perde os parâmetros dessas condições quando é usada como subquery. É o caso de `ORM\Query`, que dispara `Model.beforeFind` em `sql()`: um behavior que acrescente uma condição no `beforeFind` também é afetado. Os parâmetros são lidos antes de existirem. (`Query::from()` já faz pela ordem certa: o comentário em `src/Database/Query.php:657` diz "SQL first".)

**Atual:** o SQL tem um `?` a mais do que os parâmetros. No MySQL: `SQLSTATE[HY093]: Invalid parameter number`. No SQLite não há erro: o parâmetro em falta fica `NULL` e a condição filtra tudo, por isso a query devolve resultados errados sem aviso.
**Esperado:** os parâmetros da subquery incluem os acrescentados ao gerar o SQL.
**Correção sugerida:** chamar `sql()` antes de `params()` nos dois sítios.

**Reprodução (core):**

```php
<?php
namespace Nata\Test\Database;

use Nata\Database\Connection;
use Nata\Database\Query;
use PHPUnit\Framework\TestCase;

class SubqueryParamsTest extends TestCase {

    public function testParametrosAcrescentadosAoGerarOSqlChegamAQueryExterior(): void {
        $connection = new Connection(['driver' => 'pdo_sqlite', 'memory' => true, '_configName' => 'test']);
        $db = $connection->getDoctrineConnection();
        $db->executeStatement('CREATE TABLE a (id INTEGER, tenant_id INTEGER)');
        $db->executeStatement('CREATE TABLE b (id INTEGER)');
        $db->executeStatement('INSERT INTO a VALUES (1, 7)');
        $db->executeStatement('INSERT INTO b VALUES (1)');

        // Como a ORM\Query com um beforeFind: a condição só entra ao gerar o SQL.
        $subquery = new class($connection) extends Query {
            private bool $aplicado = false;
            public function sql() {
                if (!$this->aplicado) {
                    $this->aplicado = true;
                    $this->andWhere(['A.tenant_id' => 7]);
                }
                return parent::sql();
            }
        };
        $subquery->select('A.id')->from('a', 'A');
        $query = (new Query($connection))->select('B.id')->from('b', 'B')->where(['B.id IN' => $subquery]);

        $this->assertCount(1, $query->fetchAll()); // v1.1.8: 0 (o ? da subquery fica NULL)
    }

}
```

**Contorno no Junta Aberta (CONTORNO-NATAPHP-3):** `src/Core/Tenancy/TenantScopedQuery.php`, método `params()`, aplica a condição de tenant antes de devolver os parâmetros.
**Retirar:** apagar o método `params()` e correr `IsolamentoTest::testSubqueryTemCondicaoPropria`, que tem de continuar a passar.

---

## NATAPHP-4: `View::loadHelper()` cria propriedades dinâmicas (depreciadas no PHP 8.2)

**Onde:** `src/View/View.php:273`:

```php
return $this->{$class} = $this->helpers()->load($name, $config);
```

**Atual:** em PHP ≥ 8.2, `Deprecated: Creation of dynamic property Nata\View\View::$Url is deprecated`, um por helper (Alert, Style, Script, Url, Form, Image, File) em cada vista. No PHP 9 será um erro.
**Esperado:** sem depreciações.
**Correção sugerida:** guardar os helpers num array e servi-los pelo `__get()` que já existe (`View.php:294`), ou `#[\AllowDynamicProperties]` na classe como solução mínima.

**Reprodução (core):**

```php
<?php
namespace Nata\Test\View;

use Nata\View\View;
use PHPUnit\Framework\TestCase;

class LoadHelperTest extends TestCase {

    public function testLoadHelperSemDepreciacoes(): void {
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

        $this->assertSame([], $depreciacoes); // v1.1.8: "Creation of dynamic property ...View::$Url"
    }

}
```

**Contorno no Junta Aberta (CONTORNO-NATAPHP-4):** `phpunit.xml.dist`, `<source restrictDeprecations="true">`: só as depreciações de `src/` e `Domain/` falham os testes.
**Retirar:** a restrição pode ficar, mas convém removê-la uma vez para confirmar que o core já não emite depreciações.

---

## NATAPHP-5: `Response::file()` fecha um buffer de saída que não abriu

**Onde:** `src/Http/Response.php:1187`, `file()` chama `_clearBuffer()` (`:1269`, `@ob_end_clean()`) ao preparar a resposta, e não ao enviá-la.

**Atual:** quem chama `file()` dentro de um `ob_start()` próprio (testes, middleware que captura saída, renderização em buffer) perde esse buffer. O PHPUnit marca o teste como arriscado: "closed output buffers other than its own".
**Esperado:** `file()` só prepara a resposta. Limpar os buffers, se for preciso, faz parte de `send()`, quando o ficheiro vai mesmo ser enviado.
**Correção sugerida:** passar o `_clearBuffer()` de `file()` para `send()`/`_sendFile()`.

**Reprodução (core):**

```php
<?php
namespace Nata\Test\Http;

use Nata\Http\Response;
use PHPUnit\Framework\TestCase;

class ResponseFileBufferTest extends TestCase {

    public function testFileNaoFechaBuffersDeQuemChama(): void {
        $ficheiro = tempnam(sys_get_temp_dir(), 'nata');
        file_put_contents($ficheiro, 'conteúdo');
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

        $this->assertSame($nivel + 1, $depois); // v1.1.8: $nivel (o buffer foi fechado)
    }

}
```

**Contorno no Junta Aberta (CONTORNO-NATAPHP-5):** `tests/TestCase/Http/FicheirosTest.php`, `testFicheiroDeOutraFreguesiaDa404()`, abre um buffer próprio antes do pedido.
**Retirar:** apagar o `ob_start()` e o `finally` à volta do pedido.

---

## Observações (sem contorno a retirar)

- **Colunas `json`: `save()` e `updateAll()` tratam os valores de forma diferente.** `save()` converte pelo tipo Doctrine (um array é codificado; uma string JSON é codificada outra vez e fica uma string JSON dentro de JSON), enquanto `updateAll()` grava o valor tal como vem (é preciso passar a string JSON). O Junta Aberta passa arrays a `save()` e strings a `updateAll()` (`RegistoAuditoria::concluir()`). Seria mais previsível converter pelo tipo da coluna nos dois casos.
- **As páginas de erro do handler global são desenhadas depois de a fila de middleware terminar.** `Renderer::render()` devolve `$response->send()`, por isso não dá para obter a resposta e devolvê-la a partir de um middleware. Qualquer estado montado por um middleware (aqui, a freguesia do pedido) já não existe quando o erro é desenhado. O Junta Aberta resolve-o com o middleware `ErrosDaFreguesia`, que desenha o erro ele próprio. Isso é desenho da aplicação e fica.
