<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Account\AccountDocuments;
use App\Core\Account\AccountLinks;
use App\Core\Auth\Roles;

/**
 * "Balcão digital" (/balcao): the personal area of an account, linked from
 * the header of every page. Only with a session (the Auth component sends the
 * others to the login).
 */
class Account extends App {

/**
 * The pages of the account (AccountLinks, from the enabled modules), the
 * management for the management roles, and "Sair".
 *
 * @return void
 */
    public function index(): void {
        $user = $this->getAuthUser();
        $this->_title('Balcão digital');
        $this->set([
            'account_links' => AccountLinks::forCurrentTenant(),
            'is_management' => $user !== null && array_intersect(Roles::MANAGEMENT, Roles::forUser((int)$user->id)) !== [],
        ]);
    }

/**
 * "Os meus documentos": every document the junta issued for the account
 * (AccountDocuments, from the enabled modules), newest first.
 *
 * @return void
 */
    public function documents(): void {
        $user = $this->getAuthUser();
        $this->_title('Os meus documentos');
        $this->set('documents', $user === null ? [] : AccountDocuments::forUser((int)$user->id));
    }

}
