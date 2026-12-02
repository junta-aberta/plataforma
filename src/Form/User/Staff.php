<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\User;

use App\Core\Auth\Roles;
use App\Core\Auth\StaffAccounts;
use App\Form\App;

/**
 * A management account (/gestao/utilizadores): name and email (only when it
 * is created), management role, module permissions and, when editing, whether
 * it is active.
 */
class Staff extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $roles = [];
        foreach (Roles::MANAGEMENT as $role) {
            $roles[$role] = Roles::LABELS[$role];
        }

        $this->elements()->loadAll([
            $this->fieldFormError(),
            [
                'type' => 'text',
                'name' => 'name',
                'label' => 'Nome',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'email',
                'name' => 'email',
                'label' => 'Email',
                'description' => 'Recebe um link para escolher a palavra-passe.',
                'required' => true,
                'attrs' => ['autocomplete' => 'off', 'spellcheck' => 'false'],
            ],
            [
                'type' => 'select',
                'name' => 'role',
                'label' => 'Papel',
                'description' => 'Funcionário e executivo gerem os conteúdos e as ocorrências; o administrador da junta também gere as contas e os dados da freguesia.',
                'required' => true,
                'options' => $roles,
            ],
            [
                'type' => 'checkbox',
                'name' => 'permissions',
                'label' => 'Permissões',
                'description' => 'Acesso a dados pessoais sensíveis. Dê só a quem precisa.',
                'multiple' => true,
                'options' => StaffAccounts::availablePermissions(),
            ],
            [
                'type' => 'checkbox',
                'name' => 'active',
                'label' => 'Estado',
                'options' => [1 => 'Conta ativa (pode entrar)'],
            ],
        ]);
    }

}
