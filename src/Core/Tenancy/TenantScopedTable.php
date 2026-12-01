<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy;

use App\Core\Tenancy\Exception\SchemaTenantInvalidoException;
use App\Core\Tenancy\Exception\TenantViolacaoException;
use Nata\Database\Query as DatabaseQuery;
use Nata\Event\Event;
use Nata\ORM\Entity;
use Nata\ORM\Table;

/**
 * Base obrigatória de todas as tabelas de domínio (tabelas com tenant_id).
 *
 * - query() devolve uma TenantScopedQuery: todas as leituras e escritas ficam
 *   limitadas ao tenant do TenantContext.
 * - Antes de guardar: preenche tenant_id, recusa tenant_id de outro tenant,
 *   recusa mudar o tenant_id de um registo e recusa guardar com a PK de um
 *   registo de outro tenant (o ORM trataria esse registo como existente).
 * - truncate() é recusado.
 * - Na primeira query valida o schema: tenant_id NOT NULL e indexado, e todos os
 *   índices UNIQUE começados por tenant_id (o ORM decide se um registo é novo
 *   pela PK e pelos UNIQUE, sem scoping).
 */
abstract class TenantScopedTable extends Table {

/**
 * Tabelas cujo schema já foi validado (por nome de tabela).
 *
 * @var array<string, bool>
 */
    private static array $_schemasValidados = [];

/**
 * Regista a guarda de tenant no beforeSave, com prioridade máxima.
 *
 * É um listener próprio (não o método beforeSave da tabela) para que uma
 * subclasse que sobreponha beforeSave() não a possa saltar.
 *
 * @param array $config Configuração da tabela.
 */
    public function __construct(array $config = []) {
        parent::__construct($config);
        $this->eventManager()->on('Model.beforeSave', [$this, 'impoeTenantAntesDeGuardar'], ['priority' => 1]);
    }

/**
 * Query com scoping de tenant.
 *
 * @return \App\Core\Tenancy\TenantScopedQuery
 */
    public function query() {
        $this->validarSchemaTenant();

        return new TenantScopedQuery($this);
    }

/**
 * Recusado: apagaria os dados de todos os tenants.
 *
 * @return never
 * @throws \App\Core\Tenancy\Exception\TenantViolacaoException Sempre.
 */
    public function truncate() {
        throw new TenantViolacaoException(sprintf('truncate() não é permitido numa tabela de domínio (%s).', $this->table()));
    }

/**
 * Guarda de tenant antes de guardar uma entidade.
 *
 * @param \Nata\Event\Event $event Evento Model.beforeSave.
 * @param \Nata\ORM\Entity $entity Entidade a guardar.
 * @return void
 * @throws \App\Core\Tenancy\Exception\TenantViolacaoException Se a operação tocaria noutro tenant.
 */
    final public function impoeTenantAntesDeGuardar(Event $event, Entity $entity): void {
        $coluna = TenantScopedQuery::COLUNA;
        $indicado = $entity->get($coluna);

        if (TenantContext::semScopingAtivo()) {
            if (empty($indicado)) {
                throw new TenantViolacaoException(sprintf('Sem scoping, guardar em %s exige tenant_id explícito.', $this->table()));
            }

            return;
        }

        $tenantId = TenantContext::id();

        if (!empty($indicado) && (int)$indicado !== $tenantId) {
            throw new TenantViolacaoException(sprintf('Registo de %s com tenant_id de outro tenant.', $this->table()));
        }

        $chave = $this->_valoresChavePrimaria($entity);
        if ($chave !== null && !$this->_pertenceAoTenant($chave)) {
            if ($this->_existeNoutroTenant($chave)) {
                throw new TenantViolacaoException(sprintf('O registo de %s pertence a outro tenant.', $this->table()));
            }
        }

        if (empty($indicado)) {
            $entity->set($coluna, $tenantId);
        }
    }

/**
 * Valida (uma vez por tabela) as regras de tenancy do schema.
 *
 * @return void
 * @throws \App\Core\Tenancy\Exception\SchemaTenantInvalidoException Se o schema não as cumprir.
 */
    public function validarSchemaTenant(): void {
        $tabela = $this->table();
        if (isset(self::$_schemasValidados[$tabela])) {
            return;
        }

        $erros = self::errosSchemaTenant($this->schema());
        if ($erros !== []) {
            throw new SchemaTenantInvalidoException(sprintf('Tabela de domínio %s: %s', $tabela, implode(' ', $erros)));
        }

        self::$_schemasValidados[$tabela] = true;
    }

/**
 * Erros das regras de tenancy num schema (vazio se estiver correto).
 *
 * @param \Nata\Database\Schema $schema Schema da tabela.
 * @return array<int, string> Mensagens de erro.
 */
    public static function errosSchemaTenant($schema): array {
        $coluna = TenantScopedQuery::COLUNA;
        $erros = [];

        $definicao = $schema->column($coluna);
        if ($definicao === null) {
            return ['falta a coluna tenant_id.'];
        }
        if (!$definicao->getNotnull()) {
            $erros[] = 'tenant_id tem de ser NOT NULL.';
        }

        $indexado = false;
        foreach ((array)$schema->indexes() as $indice) {
            $colunas = $indice->getColumns();
            if (($colunas[0] ?? null) === $coluna) {
                $indexado = true;
            }
        }
        if (!$indexado) {
            $erros[] = 'tenant_id tem de ter um índice (a começar por tenant_id).';
        }

        foreach ($schema->uniqueIndexes() as $indice) {
            if ($indice->isPrimary()) {
                continue;
            }
            $colunas = $indice->getColumns();
            if (($colunas[0] ?? null) !== $coluna) {
                $erros[] = sprintf('o índice UNIQUE %s tem de começar por tenant_id.', $indice->getName());
            }
        }

        return $erros;
    }

/**
 * Valores da chave primária da entidade, ou null se faltar algum.
 *
 * @param \Nata\ORM\Entity $entity Entidade.
 * @return array<string, mixed>|null
 */
    private function _valoresChavePrimaria(Entity $entity): ?array {
        $valores = [];
        foreach ((array)$this->primaryKey() as $campo) {
            $valor = $entity->get($campo);
            if (empty($valor)) {
                return null;
            }
            $valores[$campo] = $valor;
        }

        return $valores;
    }

/**
 * Se existe um registo com esta chave no tenant atual.
 *
 * @param array<string, mixed> $chave Valores da chave primária.
 * @return bool
 */
    private function _pertenceAoTenant(array $chave): bool {
        $condicoes = [];
        foreach ($chave as $campo => $valor) {
            $condicoes[$this->aliasField($campo)] = $valor;
        }

        return (bool)$this->query()->select(array_keys($condicoes))->where($condicoes)->hydrate(false)->first();
    }

/**
 * Se existe um registo com esta chave em qualquer tenant (consulta sem scoping,
 * só para recusar a operação: nada é devolvido a quem chama).
 *
 * @param array<string, mixed> $chave Valores da chave primária.
 * @return bool
 */
    private function _existeNoutroTenant(array $chave): bool {
        $query = (new DatabaseQuery($this->connection()))
            ->select(array_keys($chave))
            ->from($this->table(), $this->table())
            ->where($chave)
            ->limit(1);

        return (bool)$query->fetch();
    }

}
