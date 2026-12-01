<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use LogicException;
use Nata\Console\Command;

/**
 * Autorização de administração global: a única forma de desativar o scoping de
 * tenant (TenantContext::semScoping) ou de agir sobre outra freguesia
 * (TenantContext::executarComo).
 *
 * O construtor é privado. Só é emitida:
 *  - paraConsola(): por um comando de consola (seeds, migrações, manutenção);
 *  - para administradores da plataforma autenticados, quando o modelo de
 *    utilizadores existir (tabela global separada; ainda por implementar).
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

}
