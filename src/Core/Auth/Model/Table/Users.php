<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth\Model\Table;

use App\Core\Auth\DuplicateAccountException;
use App\Core\Auth\Email;
use App\Core\Tenancy\TenantScopedTable;
use Nata\Event\Event;
use Nata\ORM\Entity;

/**
 * Accounts of a tenant (staff, executivo, fregueses). Domain table: the same
 * email on two tenants means two accounts.
 */
class Users extends TenantScopedTable {

/**
 * Always stores the normalized email.
 *
 * @param \Nata\Event\Event $event Model.beforeSave event.
 * @param \Nata\ORM\Entity $entity User.
 * @return void
 * @throws \App\Core\Auth\DuplicateAccountException New account with an email that already has an account.
 */
    public function beforeSave(Event $event, Entity $entity): void {
        if (!$entity->has('email')) {
            return;
        }
        $email = Email::normalize((string)$entity->get('email'));
        $entity->set('email', $email);

        // The ORM's save() treats a new record with a repeated UNIQUE value as the
        // existing record (it runs an UPDATE): creating an account with an email
        // already in use would replace the other account. Refused.
        if (empty($entity->get('id')) && $this->exists(['Users.email' => $email])) {
            throw new DuplicateAccountException('Já existe uma conta com esse email nesta freguesia.');
        }
    }

/**
 * Active account with this email (normalized), on the current tenant.
 *
 * @param string $email Email as typed.
 * @return \Nata\ORM\Entity|null
 */
    public function activeByEmail(string $email): ?Entity {
        return $this->find()->where([
            'Users.email' => Email::normalize($email),
            'Users.active' => 1,
        ])->first() ?: null;
    }

/**
 * Active account with this id, on the current tenant.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity|null
 */
    public function activeById(int $id): ?Entity {
        return $this->find()->where(['Users.id' => $id, 'Users.active' => 1])->first() ?: null;
    }

}
