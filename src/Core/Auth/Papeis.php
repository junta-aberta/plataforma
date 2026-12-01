<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use App\Core\Audit\RegistoAuditoria;
use App\Core\Tenancy\TenantContext;
use InvalidArgumentException;
use Nata\ORM\TableRegistry;

/**
 * Papéis fixos dos utilizadores de uma freguesia. Cada alteração é auditada.
 *
 * Um papel nunca chega para dados sensíveis (ex. ação social): esses módulos
 * exigem também uma permissão (Permissoes).
 */
class Papeis {

/**
 * Fregues (conta de cidadão).
 *
 * @var string
 */
    public const FREGUES = 'fregues';

/**
 * Funcionário da junta.
 *
 * @var string
 */
    public const FUNCIONARIO = 'funcionario';

/**
 * Membro do executivo.
 *
 * @var string
 */
    public const EXECUTIVO = 'executivo';

/**
 * Administrador da junta (gere as contas da sua freguesia).
 *
 * @var string
 */
    public const ADMINISTRADOR_JUNTA = 'administrador_junta';

/**
 * Todos os papéis.
 *
 * @var array<int, string>
 */
    public const TODOS = [self::FREGUES, self::FUNCIONARIO, self::EXECUTIVO, self::ADMINISTRADOR_JUNTA];

/**
 * Papéis com acesso à gestão (back-office).
 *
 * @var array<int, string>
 */
    public const GESTAO = [self::FUNCIONARIO, self::EXECUTIVO, self::ADMINISTRADOR_JUNTA];

/**
 * Papéis de um utilizador da freguesia atual.
 *
 * @param int $utilizadorId Utilizador.
 * @return array<int, string>
 */
    public static function doUtilizador(int $utilizadorId): array {
        $linhas = TableRegistry::get('Auth.UtilizadorPapeis')->find()
            ->select(['UtilizadorPapeis.papel'])
            ->where(['UtilizadorPapeis.utilizador_id' => $utilizadorId])
            ->hydrate(false)
            ->toArray();

        return array_values(array_map(fn ($linha) => (string)$linha['papel'], $linhas));
    }

/**
 * Atribui um papel (sem efeito se já o tiver).
 *
 * @param int $utilizadorId Utilizador.
 * @param string $papel Papel.
 * @param \App\Core\Auth\Ator $ator Quem atribui.
 * @return void
 * @throws \InvalidArgumentException Papel desconhecido.
 */
    public static function atribuir(int $utilizadorId, string $papel, Ator $ator): void {
        self::_validar($papel);
        if (in_array($papel, self::doUtilizador($utilizadorId), true)) {
            return;
        }
        TableRegistry::get('Auth.UtilizadorPapeis')->save(['utilizador_id' => $utilizadorId, 'papel' => $papel]);
        RegistoAuditoria::evento('auth.papel_atribuido', $ator, TenantContext::id(), 'Papel atribuído', [
            'utilizador_id' => $utilizadorId,
            'papel' => $papel,
        ]);
    }

/**
 * Retira um papel (sem efeito se não o tiver).
 *
 * @param int $utilizadorId Utilizador.
 * @param string $papel Papel.
 * @param \App\Core\Auth\Ator $ator Quem retira.
 * @return void
 * @throws \InvalidArgumentException Papel desconhecido.
 */
    public static function retirar(int $utilizadorId, string $papel, Ator $ator): void {
        self::_validar($papel);
        $apagados = TableRegistry::get('Auth.UtilizadorPapeis')->deleteAll(['utilizador_id' => $utilizadorId, 'papel' => $papel]);
        if ($apagados > 0) {
            RegistoAuditoria::evento('auth.papel_retirado', $ator, TenantContext::id(), 'Papel retirado', [
                'utilizador_id' => $utilizadorId,
                'papel' => $papel,
            ]);
        }
    }

/**
 * Garante que o papel existe.
 *
 * @param string $papel Papel.
 * @return void
 * @throws \InvalidArgumentException Papel desconhecido.
 */
    private static function _validar(string $papel): void {
        if (!in_array($papel, self::TODOS, true)) {
            throw new InvalidArgumentException(sprintf('Papel desconhecido: %s', $papel));
        }
    }

}
