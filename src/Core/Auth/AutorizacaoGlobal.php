<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use App\Core\Auth\Plataforma\LoginPlataforma;
use LogicException;
use Nata\Console\Command;
use Nata\Http\Session;

/**
 * Autorização de administração global: a única forma de desativar o scoping de
 * tenant (TenantContext::semScoping) ou de agir sobre outra freguesia
 * (TenantContext::executarComo).
 *
 * O construtor é privado. Só é emitida:
 *  - paraConsola(): por um comando de consola (seeds, migrações, manutenção);
 *  - paraAdministrador(): para o administrador da plataforma autenticado na
 *    sessão, com palavra-passe e 2FA (tabela global administradores_plataforma).
 * Cada uso fica no audit_log com o tipo e o identificador de quem a obteve.
 */
final class AutorizacaoGlobal {

/**
 * Origem: comando de consola.
 *
 * @var string
 */
    public const CONSOLA = 'consola';

/**
 * Origem: administrador da plataforma (com 2FA).
 *
 * @var string
 */
    public const ADMINISTRADOR = 'administrador';

/**
 * Constrói a autorização (só pelos métodos de emissão).
 *
 * @param string $tipo Origem (CONSOLA).
 * @param string $identificador Quem a obteve (nome do comando, id do administrador).
 */
    private function __construct(
        public readonly string $tipo,
        public readonly string $identificador
    ) {}

/**
 * Autorização para um comando de consola.
 *
 * @param \Nata\Console\Command $comando Comando em execução.
 * @return self
 * @throws \LogicException Fora da linha de comandos.
 */
    public static function paraConsola(Command $comando): self {
        if (PHP_SAPI !== 'cli') {
            throw new LogicException('Autorização de consola fora da linha de comandos.');
        }

        return new self(self::CONSOLA, get_class($comando));
    }

/**
 * Autorização para o administrador da plataforma autenticado na sessão (com
 * palavra-passe e 2FA).
 *
 * @param \Nata\Http\Session $sessao Sessão do pedido (host da plataforma).
 * @param \App\Core\Auth\Plataforma\LoginPlataforma|null $login Serviço de login.
 * @return self
 * @throws \LogicException Sem administrador autenticado com 2FA.
 */
    public static function paraAdministrador(Session $sessao, ?LoginPlataforma $login = null): self {
        $administrador = ($login ?? new LoginPlataforma())->autenticado($sessao);
        if ($administrador === null) {
            throw new LogicException('Só um administrador da plataforma autenticado (com 2FA) obtém uma autorização global.');
        }

        return new self(self::ADMINISTRADOR, (string)$administrador->id);
    }

}
