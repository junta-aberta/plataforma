<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy;

use App\Core\Audit\RegistoAuditoria;
use App\Core\Auth\AutorizacaoGlobal;
use App\Core\Features\Features;
use App\Core\Ficheiros\ArmazenamentoFicheiros;
use App\Core\Tema\Contraste;
use App\Core\Tema\CoresTenant;
use App\Core\Tenancy\Model\Entity\Tenant;
use InvalidArgumentException;
use Nata\ORM\TableRegistry;

/**
 * Criação de uma freguesia (administração global, registada no audit_log).
 */
class CriacaoTenant {

/**
 * Cria a freguesia e ativa as features indicadas.
 *
 * @param array $dados slug, nome, dominio e, opcionalmente, concelho, distrito,
 *   cor_primaria, cor_secundaria, email, telefone, morada, horario (array).
 * @param array<int, string> $features Features a ativar.
 * @param \App\Core\Auth\AutorizacaoGlobal $autorizacao Quem cria.
 * @return array{tenant: \App\Core\Tenancy\Model\Entity\Tenant, avisos: array<int, string>}
 *   avisos: ajustes de contraste das cores (para mostrar a quem criou).
 * @throws \InvalidArgumentException Dados inválidos ou slug/domínio já usados.
 */
    public static function criar(array $dados, array $features, AutorizacaoGlobal $autorizacao): array {
        $dados = self::validar($dados);
        $tenants = TableRegistry::get('Tenancy.Tenants');
        if ($tenants->exists(['Tenants.slug' => $dados['slug']]) || $tenants->exists(['Tenants.dominio' => $dados['dominio']])) {
            throw new InvalidArgumentException(sprintf('Já existe uma freguesia com o slug "%s" ou o domínio "%s".', $dados['slug'], $dados['dominio']));
        }

        // Colunas json: o array é codificado pelo ORM (uma string seria codificada outra vez).
        if (isset($dados['horario']) && is_array($dados['horario'])) {
            $dados['horario'] = array_values($dados['horario']);
        }
        $tenant = $tenants->save($dados + ['ativo' => 1]);

        $auditoriaId = RegistoAuditoria::registar('tenancy.criar_tenant', $autorizacao, 'Criação da freguesia ' . $dados['slug'], (int)$tenant->id);
        RegistoAuditoria::concluir($auditoriaId, ['insert tenants']);

        ExecutorTenant::executar($tenant, function () use ($features) {
            foreach ($features as $feature) {
                Features::definir($feature, true);
            }
        });

        $cores = CoresTenant::calcular($tenant->cor_primaria, $tenant->cor_secundaria);

        return ['tenant' => $tenant, 'avisos' => $cores['avisos']];
    }

/**
 * Valida e normaliza os dados de uma freguesia.
 *
 * @param array $dados Dados.
 * @return array Dados normalizados.
 * @throws \InvalidArgumentException Dados inválidos.
 */
    public static function validar(array $dados): array {
        foreach (['slug', 'nome', 'dominio'] as $obrigatorio) {
            if (trim((string)($dados[$obrigatorio] ?? '')) === '') {
                throw new InvalidArgumentException(sprintf('Falta o campo "%s".', $obrigatorio));
            }
        }

        $dados['slug'] = strtolower(trim((string)$dados['slug']));
        if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $dados['slug'])) {
            throw new InvalidArgumentException('O slug só pode ter letras minúsculas, algarismos e hífenes.');
        }

        $dados['dominio'] = strtolower(trim((string)$dados['dominio']));
        if (!preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9-]{2,63}$/', $dados['dominio'])) {
            throw new InvalidArgumentException(sprintf('Domínio inválido: %s', $dados['dominio']));
        }

        foreach (['cor_primaria', 'cor_secundaria'] as $cor) {
            if (isset($dados[$cor])) {
                if (!Contraste::valida((string)$dados[$cor])) {
                    throw new InvalidArgumentException(sprintf('Cor inválida em %s: %s', $cor, $dados[$cor]));
                }
                $dados[$cor] = Contraste::normalizar((string)$dados[$cor]);
            }
        }

        return array_intersect_key($dados, array_flip([
            'slug', 'nome', 'dominio', 'concelho', 'distrito', 'cor_primaria', 'cor_secundaria',
            'email', 'telefone', 'morada', 'horario', 'ativo',
        ]));
    }

/**
 * Guarda o brasão (ficheiro público da freguesia) e atualiza tenants.brasao_path.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia.
 * @param string $ficheiro Caminho do SVG/PNG do brasão.
 * @return string Caminho relativo a public/.
 */
    public static function definirBrasao(Tenant $tenant, string $ficheiro): string {
        $guardado = ExecutorTenant::executar($tenant, fn () => ArmazenamentoFicheiros::guardarPublico($ficheiro, basename($ficheiro), 'brasao'));
        TableRegistry::get('Tenancy.Tenants')->updateAll(['brasao_path' => $guardado->caminho], ['id' => $tenant->id]);
        $tenant->set('brasao_path', $guardado->caminho);

        return (string)$guardado->caminho;
    }

}
