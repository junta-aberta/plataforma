<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Traits;

use App\Core\Auth\Middleware\TenantSession;
use App\Core\Auth\UserSession;
use App\Core\Tenancy\TenantContext;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * Authenticated user of a tenant, from NataPHP's Auth component.
 *
 * The Auth component only knows that the session has a user id. This trait
 * applies the rules of the accounts on top of it, on every request: the
 * session must be bound to the current tenant (TenantSession::bind() at login),
 * must not be expired (UserSession: idle time and maximum duration) and the
 * account must still be active. Otherwise the session is logged out
 * (Auth::logout()), and the Auth component sends protected actions to the
 * login.
 */
trait AuthUser {

/**
 * Authenticated user (null: none, or not loaded yet).
 *
 * @var \Nata\ORM\Entity|null
 */
    protected ?Entity $_authUser = null;

/**
 * Whether loadAuthUser() already ran in this request.
 *
 * @var bool
 */
    protected bool $_authUserLoaded = false;

/**
 * Authenticated user (loaded on first use).
 *
 * @return \Nata\ORM\Entity|null User, or null when not logged in (or logged out by the rules).
 */
    protected function getAuthUser(): ?Entity {
        if (!$this->_authUserLoaded) {
            $this->loadAuthUser();
        }

        return $this->_authUser;
    }

/**
 * Loads the user of the Auth session and applies the session rules; logs the
 * session out when they fail.
 *
 * @return void
 */
    protected function loadAuthUser(): void {
        $this->_authUserLoaded = true;
        $this->_authUser = null;
        $userId = $this->Auth->user('id');
        if (empty($userId)) {
            return;
        }

        $session = $this->request->getSession();
        $isBoundToTenant = (int)$session->read(TenantSession::KEY) === TenantContext::id();
        $user = $isBoundToTenant && !UserSession::expired($session)
            ? TableRegistry::get('Auth.Users')->activeById((int)$userId)
            : null;
        if ($user === null) {
            $this->Auth->logout();
            UserSession::forget($session);

            return;
        }

        UserSession::touch($session);
        $this->_authUser = $user;
    }

}
