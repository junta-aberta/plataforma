<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy;

use App\Core\Tenancy\Exception\TenantViolacaoException;
use Nata\Database\Query\Upsert;
use Nata\ORM\Query;
use Nata\ORM\Table;

/**
 * Query de uma tabela de domínio: aplica a condição de tenant imediatamente antes
 * de gerar o SQL.
 *
 * - SELECT: AND <alias>.tenant_id = ?
 * - UPDATE/DELETE: AND tenant_id = ?
 * - INSERT: tenant_id tem de ser o do contexto (preenchido se faltar).
 * - SQL em bruto e UPSERT são recusados.
 *
 * Todas as operações do ORM (find, get, count, exists, save, delete, updateAll,
 * deleteAll, associações e eager loading) passam por Table::query() e acabam em
 * sql(), por isso esta é a única porta para a base de dados.
 *
 * A condição é idempotente: aplica-se uma vez por query, um clone (count(),
 * paginação) herda-a sem a duplicar, e where(), que limpa as condições, obriga a
 * aplicá-la de novo.
 */
class TenantScopedQuery extends Query {

/**
 * Coluna do tenant.
 *
 * @var string
 */
    public const COLUNA = 'tenant_id';

/**
 * True quando a condição de tenant já está nas condições desta query.
 *
 * @var bool
 */
    private bool $_scopeAplicado = false;

/**
 * Alias da tabela no FROM (a condição dos SELECT usa-o, para evitar ambiguidade
 * com joins).
 *
 * @var string
 */
    private string $_aliasTenant;

/**
 * True quando o FROM é uma subquery já com scoping (a condição fica nela).
 *
 * @var bool
 */
    private bool $_fromSubqueryComScoping = false;

/**
 * True quando um INSERT passou pela verificação de tenant_id em values().
 *
 * @var bool
 */
    private bool $_insertVerificado = false;

/**
 * Constrói a query para a tabela de domínio $table.
 *
 * @param \Nata\ORM\Table $table Tabela de domínio.
 */
    public function __construct(Table $table) {
        parent::__construct($table);
        $this->_aliasTenant = (string)$table->alias();
    }

/**
 * SQL da query, com a condição de tenant.
 *
 * O beforeFind corre antes de aplicar a condição: um listener que chame where()
 * já não a pode apagar. Se algo a apagar durante a construção (eager loading), a
 * condição é aplicada de novo e o SQL gerado outra vez.
 *
 * @return string
 */
    public function sql() {
        $this->triggerBeforeFind();
        $this->_aplicarScope();
        $sql = parent::sql();
        if (!$this->_scopeAplicado) {
            $this->_aplicarScope();
            $sql = parent::sql();
        }

        return $sql;
    }

/**
 * Parâmetros da query. Usada como subquery, o core lê os parâmetros antes de
 * gerar o SQL: a condição de tenant é aplicada primeiro para que o parâmetro do
 * tenant_id esteja incluído.
 *
 * CONTORNO-NATAPHP-3 (docs/nataphp-bugs.md): Comparison lê params() antes de
 * sql(). Com o core corrigido, este método pode ser apagado (a condição passa a
 * ser aplicada no sql(), que é chamado primeiro).
 *
 * @param mixed $param Nome do parâmetro (null para os ler todos).
 * @param mixed $value Valor.
 * @return mixed
 */
    public function params($param = null, $value = null) {
        if ($param === null) {
            $this->triggerBeforeFind();
            $this->_aplicarScope();

            return parent::params();
        }

        return func_num_args() === 2 ? parent::params($param, $value) : parent::params($param);
    }

/**
 * Executa a query. SQL em bruto é recusado: passaria ao lado da condição de tenant.
 *
 * @param string|null $sql Tem de ser null.
 * @param array $params Parâmetros (ignorados sem $sql).
 * @return mixed
 * @throws \App\Core\Tenancy\Exception\TenantViolacaoException Com SQL em bruto.
 */
    public function execute($sql = null, array $params = []) {
        if ($sql !== null) {
            throw new TenantViolacaoException(sprintf(
                'SQL em bruto não é permitido numa tabela de domínio (%s).',
                $this->repository()->table()
            ));
        }

        return parent::execute();
    }

/**
 * Define as condições WHERE (substitui as anteriores, incluindo a de tenant, que
 * volta a ser aplicada ao gerar o SQL).
 *
 * @param array|string|null $conditions Condições.
 * @return mixed
 */
    public function where($conditions = null) {
        if (func_num_args() === 0) {
            return parent::where();
        }
        $result = parent::where($conditions);
        $this->_scopeAplicado = false;

        return $result;
    }

/**
 * Define o FROM. Só a própria tabela (com qualquer alias) ou uma subquery de
 * domínio são aceites.
 *
 * @param mixed $table Tabela ou subquery.
 * @param string|null $alias Alias.
 * @return mixed
 * @throws \App\Core\Tenancy\Exception\TenantViolacaoException Com outra tabela.
 */
    public function from($table = null, $alias = null) {
        if ($table === null) {
            return parent::from();
        }

        if ($table instanceof self) {
            $this->_fromSubqueryComScoping = true;
        } elseif (is_string($table) && trim($table, '`') === $this->repository()->table()) {
            $this->_fromSubqueryComScoping = false;
            $this->_aliasTenant = (string)($alias ?: $table);
        } else {
            throw new TenantViolacaoException(sprintf(
                'Uma query de %s só pode ler da própria tabela ou de uma subquery de domínio.',
                $this->repository()->table()
            ));
        }
        $this->_scopeAplicado = false;

        return parent::from($table, $alias);
    }

/**
 * Valores de um INSERT: tenant_id tem de ser o do contexto (é preenchido se faltar).
 *
 * @param array|string|null $fields Campos e valores.
 * @param mixed $value Valor, quando $fields é um nome.
 * @return mixed
 */
    public function values($fields = null, $value = null) {
        if ($fields === null) {
            return parent::values();
        }

        return parent::values($this->_valoresComTenant($fields, $value));
    }

/**
 * Valores de um UPDATE. Mudar o tenant_id de registos é recusado: moveria dados
 * de uma freguesia para outra. Só é aceite o próprio tenant_id atual (o ORM
 * envia-o ao guardar uma entidade), e nunca sem scoping.
 *
 * @param array|string|null $fields Campos e valores.
 * @param mixed $value Valor, quando $fields é um nome.
 * @return mixed
 * @throws \App\Core\Tenancy\Exception\TenantViolacaoException Com outro tenant_id nos valores.
 */
    public function set($fields = null, $value = null) {
        $valores = is_array($fields) ? $fields : [$fields => $value];
        foreach ($valores as $campo => $valor) {
            if (!is_string($campo) || self::_nomeColuna($campo) !== self::COLUNA) {
                continue;
            }
            $mesmoTenant = !TenantContext::semScopingAtivo() && TenantContext::definido() && (int)$valor === TenantContext::id();
            if (!$mesmoTenant) {
                throw new TenantViolacaoException(sprintf('Não é permitido mudar o tenant_id em %s.', $this->repository()->table()));
            }
        }

        return parent::set($fields, $value);
    }

/**
 * Acrescenta valores a um INSERT, com a mesma verificação de values().
 *
 * @param array|string $fields Campos e valores.
 * @param mixed $value Valor, quando $fields é um nome.
 * @return mixed
 */
    public function addValues($fields, $value = null) {
        return parent::addValues($this->_valoresComTenant($fields, $value));
    }

/**
 * Cache de resultados com a chave prefixada pelo tenant.
 *
 * Sem isto, Table::get($id, ['cache' => ...]) usaria a mesma chave em todas as
 * freguesias e devolveria a uma o registo em cache de outra. Sem scoping, a cache
 * é recusada.
 *
 * @param string|callable|array|false $key Chave, closure ou [key, config]; false desliga.
 * @param string $config Configuração de cache.
 * @return mixed
 * @throws \App\Core\Tenancy\Exception\TenantViolacaoException Sem scoping.
 */
    public function cache($key, $config = 'default') {
        if (is_array($key)) {
            $config = $key['config'] ?? $config;
            $key = $key['key'] ?? false;
        }
        if ($key === false) {
            return parent::cache(false);
        }
        if (TenantContext::semScopingAtivo()) {
            throw new TenantViolacaoException('Cache de queries não é permitida sem scoping.');
        }
        if (is_callable($key)) {
            $key = $key($this);
        }

        return parent::cache('tenant_' . TenantContext::id() . '.' . $key, $config);
    }

/**
 * UPSERT não passa pela condição de tenant: recusado.
 *
 * @param string $table Tabela.
 * @param string|null $alias Alias.
 * @return \Nata\Database\Query\Upsert Nunca devolve.
 * @throws \App\Core\Tenancy\Exception\TenantViolacaoException Sempre.
 */
    public function upsert($table, $alias = null): Upsert {
        throw new TenantViolacaoException('UPSERT não é permitido numa tabela de domínio.');
    }

/**
 * Garante que os valores de um INSERT têm o tenant_id do contexto.
 *
 * Sem scoping (administração global) o tenant_id tem de vir explícito.
 *
 * @param array|string $fields Campos e valores.
 * @param mixed $value Valor, quando $fields é um nome.
 * @return array Valores com tenant_id.
 * @throws \App\Core\Tenancy\Exception\TenantViolacaoException Com tenant_id de outro tenant ou em falta.
 */
    private function _valoresComTenant($fields, $value): array {
        if (!is_array($fields)) {
            $fields = [$fields => $value];
        }

        $tabela = $this->repository()->table();
        $indicado = $fields[self::COLUNA] ?? null;

        if (TenantContext::semScopingAtivo()) {
            if (empty($indicado)) {
                throw new TenantViolacaoException(sprintf('INSERT em %s sem tenant_id.', $tabela));
            }
        } else {
            $tenantId = TenantContext::id();
            if (!empty($indicado) && (int)$indicado !== $tenantId) {
                throw new TenantViolacaoException(sprintf('INSERT em %s com tenant_id de outro tenant.', $tabela));
            }
            $fields[self::COLUNA] = $tenantId;
        }

        $this->_insertVerificado = true;

        return $fields;
    }

/**
 * Nome da coluna sem alias nem aspas (ex. "`Noticias`.`tenant_id`" -> "tenant_id").
 *
 * @param string $campo Campo.
 * @return string
 */
    private static function _nomeColuna(string $campo): string {
        $partes = explode('.', $campo);

        return strtolower(trim((string)end($partes), '` '));
    }

/**
 * Aplica a condição de tenant, uma só vez.
 *
 * @return void
 * @throws \App\Core\Tenancy\Exception\TenantContextAusenteException Sem tenant (falha fechada).
 * @throws \App\Core\Tenancy\Exception\TenantViolacaoException INSERT sem verificação, UPSERT.
 */
    private function _aplicarScope(): void {
        if ($this->_scopeAplicado) {
            return;
        }

        $tipo = $this->getTypeName();
        $tabela = $this->repository()->table();

        if ($tipo === 'upsert') {
            throw new TenantViolacaoException('UPSERT não é permitido numa tabela de domínio.');
        }

        if ($tipo === 'insert') {
            if (!$this->_insertVerificado) {
                throw new TenantViolacaoException(sprintf('INSERT em %s sem valores verificados.', $tabela));
            }
            TenantContext::registarOperacao('insert ' . $tabela);
            $this->_scopeAplicado = true;

            return;
        }

        if (TenantContext::semScopingAtivo()) {
            TenantContext::registarOperacao($tipo . ' ' . $tabela);
            $this->_scopeAplicado = true;

            return;
        }

        $tenantId = TenantContext::id();
        TenantContext::registarOperacao($tipo . ' ' . $tabela);

        if ($tipo === 'select' && $this->_fromSubqueryComScoping) {
            $this->_scopeAplicado = true;

            return;
        }

        $campo = $tipo === 'select' ? $this->_aliasTenant . '.' . self::COLUNA : self::COLUNA;
        parent::andWhere([$campo => $tenantId]);
        $this->_scopeAplicado = true;
    }

}
