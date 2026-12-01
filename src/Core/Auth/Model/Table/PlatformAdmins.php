<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth\Model\Table;

use App\Core\Auth\DuplicateAccountException;
use App\Core\Auth\Email;
use Nata\Event\Event;
use Nata\ORM\Entity;
use Nata\ORM\Table;

/**
 * Platform administrators: global table (no tenant, no scoping). They are the
 * only ones who obtain a GlobalAuthorization, always with 2FA.
 */
class PlatformAdmins extends Table {

/**
 * Always stores the normalized email.
 *
 * @param \Nata\Event\Event $event Model.beforeSave event.
 * @param \Nata\ORM\Entity $entity Platform administrator.
 * @return void
 * @throws \App\Core\Auth\DuplicateAccountException New administrator with an email that already has an account.
 */
    public function beforeSave(Event $event, Entity $entity): void {
        if (!$entity->has('email')) {
            return;
        }
        $email = Email::normalize((string)$entity->get('email'));
        $entity->set('email', $email);

        // As in Users: a new one with a repeated email would replace the existing one.
        if (empty($entity->get('id')) && $this->exists(['PlatformAdmins.email' => $email])) {
            throw new DuplicateAccountException('Já existe um administrador com esse email.');
        }
    }

/**
 * Active platform administrator with this email (normalized).
 *
 * @param string $email Email as typed.
 * @return \Nata\ORM\Entity|null
 */
    public function activeByEmail(string $email): ?Entity {
        return $this->find()->where([
            'PlatformAdmins.email' => Email::normalize($email),
            'PlatformAdmins.active' => 1,
        ])->first() ?: null;
    }

/**
 * Active platform administrator with this id.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity|null
 */
    public function activeById(int $id): ?Entity {
        return $this->find()->where(['PlatformAdmins.id' => $id, 'PlatformAdmins.active' => 1])->first() ?: null;
    }

}
