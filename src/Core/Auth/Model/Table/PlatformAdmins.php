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
 * A new record is always inserted: save() never takes a row with the same
 * UNIQUE value as the existing one (NataPHP 1.1.10; ignored by 1.1.9, where the
 * code checks the duplicates itself before saving).
 *
 * @var bool
 */
    protected $_matchUnique = false;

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

        // As in Users: a new one with a repeated email is refused.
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
