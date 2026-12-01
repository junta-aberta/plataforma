<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth\Model\Table;

use App\Core\Auth\ContaDuplicadaException;
use App\Core\Auth\Email;
use App\Core\Tenancy\TenantScopedTable;
use Nata\Event\Event;
use Nata\ORM\Entity;

/**
 * Contas de uma freguesia (funcionários, executivo, fregueses). Tabela de domínio:
 * o mesmo email em duas freguesias são duas contas.
 */
class Utilizadores extends TenantScopedTable {

/**
 * Guarda sempre o email normalizado.
 *
 * @param \Nata\Event\Event $event Evento Model.beforeSave.
 * @param \Nata\ORM\Entity $entity Utilizador.
 * @return void
 */
    public function beforeSave(Event $event, Entity $entity): void {
        if (!$entity->has('email')) {
            return;
        }
        $email = Email::normalizar((string)$entity->get('email'));
        $entity->set('email', $email);

        // O save() do ORM trata um registo novo com um UNIQUE repetido como o
        // registo existente (faz UPDATE): criar uma conta com um email já usado
        // substituiria a outra conta. Recusado.
        if (empty($entity->get('id')) && $this->exists(['Utilizadores.email' => $email])) {
            throw new ContaDuplicadaException('Já existe uma conta com esse email nesta freguesia.');
        }
    }

/**
 * Conta ativa com este email (normalizado), na freguesia atual.
 *
 * @param string $email Email tal como foi escrito.
 * @return \Nata\ORM\Entity|null
 */
    public function ativoPorEmail(string $email): ?Entity {
        return $this->find()->where([
            'Utilizadores.email' => Email::normalizar($email),
            'Utilizadores.ativo' => 1,
        ])->first() ?: null;
    }

/**
 * Conta ativa com este id, na freguesia atual.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity|null
 */
    public function ativoPorId(int $id): ?Entity {
        return $this->find()->where(['Utilizadores.id' => $id, 'Utilizadores.ativo' => 1])->first() ?: null;
    }

}
