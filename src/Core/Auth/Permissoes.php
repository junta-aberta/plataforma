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
 * Permissões por módulo, atribuídas a cada utilizador e auditadas.
 *
 * Os módulos com dados sensíveis (ex. ação social) exigem uma permissão
 * explícita: ser funcionário não basta. Um módulo destes verifica sempre
 * Permissoes::tem(), nunca só o papel.
 */
class Permissoes {

/**
 * Se o utilizador tem a permissão no módulo (freguesia atual).
 *
 * @param int $utilizadorId Utilizador.
 * @param string $modulo Módulo (ex. acao_social).
 * @param string $permissao Permissão (ex. ver).
 * @return bool
 */
    public static function tem(int $utilizadorId, string $modulo, string $permissao): bool {
        return TableRegistry::get('Auth.UtilizadorPermissoes')->exists([
            'UtilizadorPermissoes.utilizador_id' => $utilizadorId,
            'UtilizadorPermissoes.modulo' => $modulo,
            'UtilizadorPermissoes.permissao' => $permissao,
        ]);
    }

/**
 * Concede uma permissão (sem efeito se já a tiver).
 *
 * @param int $utilizadorId Utilizador.
 * @param string $modulo Módulo.
 * @param string $permissao Permissão.
 * @param \App\Core\Auth\Ator $ator Quem concede.
 * @return void
 */
    public static function conceder(int $utilizadorId, string $modulo, string $permissao, Ator $ator): void {
        self::_validar($modulo, $permissao);
        if (self::tem($utilizadorId, $modulo, $permissao)) {
            return;
        }
        TableRegistry::get('Auth.UtilizadorPermissoes')->save([
            'utilizador_id' => $utilizadorId,
            'modulo' => $modulo,
            'permissao' => $permissao,
        ]);
        RegistoAuditoria::evento('auth.permissao_concedida', $ator, TenantContext::id(), 'Permissão concedida', [
            'utilizador_id' => $utilizadorId,
            'modulo' => $modulo,
            'permissao' => $permissao,
        ]);
    }

/**
 * Revoga uma permissão (sem efeito se não a tiver).
 *
 * @param int $utilizadorId Utilizador.
 * @param string $modulo Módulo.
 * @param string $permissao Permissão.
 * @param \App\Core\Auth\Ator $ator Quem revoga.
 * @return void
 */
    public static function revogar(int $utilizadorId, string $modulo, string $permissao, Ator $ator): void {
        self::_validar($modulo, $permissao);
        $apagadas = TableRegistry::get('Auth.UtilizadorPermissoes')->deleteAll([
            'utilizador_id' => $utilizadorId,
            'modulo' => $modulo,
            'permissao' => $permissao,
        ]);
        if ($apagadas > 0) {
            RegistoAuditoria::evento('auth.permissao_revogada', $ator, TenantContext::id(), 'Permissão revogada', [
                'utilizador_id' => $utilizadorId,
                'modulo' => $modulo,
                'permissao' => $permissao,
            ]);
        }
    }

/**
 * Garante nomes de módulo e permissão simples.
 *
 * @param string $modulo Módulo.
 * @param string $permissao Permissão.
 * @return void
 * @throws \InvalidArgumentException Nome inválido.
 */
    private static function _validar(string $modulo, string $permissao): void {
        foreach ([$modulo, $permissao] as $nome) {
            if (!preg_match('/^[a-z][a-z0-9_]{0,39}$/', $nome)) {
                throw new InvalidArgumentException(sprintf('Nome de módulo ou permissão inválido: %s', $nome));
            }
        }
    }

}
