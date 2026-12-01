<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy\Exception;

use LogicException;

/**
 * Lançada quando uma tabela de domínio é usada sem tenant definido (o contexto falha fechado).
 */
class TenantContextAusenteException extends LogicException {

/**
 * Constrói a exceção com a mensagem por omissão.
 *
 * @param string $message Mensagem.
 */
    public function __construct(string $message = 'Nenhuma freguesia definida: as tabelas de domínio só podem ser lidas ou escritas com um tenant (TenantContext::executarCom).') {
        parent::__construct($message);
    }

}
