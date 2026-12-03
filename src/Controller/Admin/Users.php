<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin;

use App\Core\Auth\Actor;
use App\Core\Auth\Roles;
use App\Core\Auth\StaffAccounts;
use InvalidArgumentException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Management accounts of the tenant (/gestao/utilizadores), for its junta
 * admin: list, create (the person gets the link to set the password by
 * email) and change the role, the module permissions and the state. The
 * accounts of the fregueses are not listed here.
 */
class Users extends App {

/**
 * Only the junta admin.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        if ($this->getAuthUser() !== null) {
            $this->_requireJuntaAdmin();
        }

        return $result;
    }

/**
 * List of the management accounts.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Utilizadores');
        $rows = [];
        $permissions = StaffAccounts::availablePermissions();
        foreach (StaffAccounts::all() as $user) {
            $rows[] = [
                'user' => $user,
                'role' => Roles::LABELS[StaffAccounts::managementRole((int)$user->id)] ?? '',
                'permissions' => implode('; ', array_map(fn (string $key) => $permissions[$key], StaffAccounts::permissionsOf((int)$user->id))),
            ];
        }
        $this->set(['rows' => $rows, 'flash' => $this->_takeFlash()]);
    }

/**
 * New management account.
 *
 * @return \Nata\Http\Response|null
 */
    public function add() {
        $this->_title('Nova conta de gestão');
        $this->viewBuilder()->template('edit');
        $form = $this->Form->get('User/Staff', ['action' => '/gestao/utilizadores/nova', 'data' => ['role' => Roles::STAFF, 'active' => [1]]]);
        $form->elements()->remove('active');
        $this->set('account', null);
        if (!$form->isValid()) {
            return null;
        }

        try {
            $result = StaffAccounts::create((string)$form->data('name'), (string)$form->data('email'), (string)$form->data('role'), (array)$form->data('permissions'), Actor::user($this->getAuthUser()));
        } catch (InvalidArgumentException $exception) {
            $form->formError($exception->getMessage());

            return null;
        }
        $this->_putFlash($result['existing']
            ? sprintf('%s já tinha conta no site: passou a ter acesso à gestão e foi avisado por email.', $result['user']->email)
            : sprintf('Conta criada. %s recebeu um email para escolher a palavra-passe.', $result['user']->email));

        return $this->_redirectTo('/gestao/utilizadores');
    }

/**
 * Change a management account.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 */
    public function edit($id = null) {
        $account = $this->_account((int)$id);
        $this->_title('Editar conta de gestão');
        $form = $this->Form->get('User/Staff', ['action' => '/gestao/utilizadores/' . $account->id . '/editar', 'data' => [
            'name' => (string)$account->name,
            'email' => (string)$account->email,
            'role' => StaffAccounts::managementRole((int)$account->id),
            'permissions' => StaffAccounts::permissionsOf((int)$account->id),
            'active' => $account->active ? [1] : [],
        ]]);
        // The name and the email belong to the person (they change them in their own account).
        $form->elements()->get('name')->readOnly(true);
        $form->elements()->get('email')->readOnly(true)->required(false)->description('');
        $this->set('account', $account);
        if (!$form->isValid()) {
            return null;
        }

        try {
            StaffAccounts::update($account, (string)$form->data('role'), (array)$form->data('permissions'), in_array('1', array_map('strval', (array)$form->data('active')), true), $this->getAuthUser());
        } catch (InvalidArgumentException $exception) {
            $form->formError($exception->getMessage());

            return null;
        }
        $this->_putFlash('Conta guardada.');

        return $this->_redirectTo('/gestao/utilizadores');
    }

/**
 * A management account of the tenant.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing, of another tenant or without a management role.
 */
    private function _account(int $id): Entity {
        $account = TableRegistry::get('Auth.Users')->find()->where(['Users.id' => $id])->first();
        if ($account === null || StaffAccounts::managementRole((int)$account->id) === null) {
            throw new NotFoundException('Conta não encontrada.');
        }

        return $account;
    }

}
