<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth\Model\Table;

use App\Core\Auth\ContaDuplicadaException;
use App\Core\Auth\Email;
use Nata\Event\Event;
use Nata\ORM\Entity;
use Nata\ORM\Table;

/**
 * Administradores da plataforma: tabela global (sem freguesia, sem scoping). São
 * os únicos que obtêm AutorizacaoGlobal, sempre com 2FA.
 */
class AdministradoresPlataforma extends Table {

/**
 * Guarda sempre o email normalizado.
 *
 * @param \Nata\Event\Event $event Evento Model.beforeSave.
 * @param \Nata\ORM\Entity $entity Administrador.
 * @return void
 */
    public function beforeSave(Event $event, Entity $entity): void {
        if (!$entity->has('email')) {
            return;
        }
        $email = Email::normalizar((string)$entity->get('email'));
        $entity->set('email', $email);

        // Como em Utilizadores: um novo com email repetido substituiria o existente.
        if (empty($entity->get('id')) && $this->exists(['AdministradoresPlataforma.email' => $email])) {
            throw new ContaDuplicadaException('Já existe um administrador com esse email.');
        }
    }

/**
 * Administrador ativo com este email (normalizado).
 *
 * @param string $email Email tal como foi escrito.
 * @return \Nata\ORM\Entity|null
 */
    public function ativoPorEmail(string $email): ?Entity {
        return $this->find()->where([
            'AdministradoresPlataforma.email' => Email::normalizar($email),
            'AdministradoresPlataforma.ativo' => 1,
        ])->first() ?: null;
    }

/**
 * Administrador ativo com este id.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity|null
 */
    public function ativoPorId(int $id): ?Entity {
        return $this->find()->where(['AdministradoresPlataforma.id' => $id, 'AdministradoresPlataforma.ativo' => 1])->first() ?: null;
    }

}
