<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use App\Core\Audit\AuditLogger;
use App\Core\Tenancy\TenantContext;
use Nata\Core\Configure;
use Nata\I18n\Time;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * Setting the password through a single-use link.
 *
 * Accounts are created without a password; the account holder sets it through a
 * link with a limited validity (Login.tokenValiditySeconds). Only the SHA-256
 * hash of the token is stored. Setting the password invalidates the account's
 * other links.
 */
class PasswordSetup {

/**
 * Token type.
 *
 * @var string
 */
    public const TYPE = 'set_password';

/**
 * Creates a link for the user to set the password (current tenant).
 *
 * @param int $userId User.
 * @param \App\Core\Auth\Actor $actor Who requests the link.
 * @return string Plain token (it only exists here: it goes in the link).
 */
    public static function createToken(int $userId, Actor $actor): string {
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        TableRegistry::get('Auth.AccountTokens')->save([
            'user_id' => $userId,
            'type' => self::TYPE,
            'token_hash' => hash('sha256', $token),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + (int)Configure::read('Login.tokenValiditySeconds')),
        ]);
        AuditLogger::event('auth.password_link_created', $actor, TenantContext::id(), 'Link to set the password', [
            'user_id' => $userId,
        ]);

        return $token;
    }

/**
 * Account of the token, if the token is valid (exists, belongs to this tenant,
 * unused, not expired).
 *
 * @param string $token Link token.
 * @return \Nata\ORM\Entity|null User.
 */
    public static function userForToken(string $token): ?Entity {
        $tokenRecord = self::_validToken($token);

        return $tokenRecord === null ? null : TableRegistry::get('Auth.Users')->activeById((int)$tokenRecord->user_id);
    }

/**
 * Sets the password with the token.
 *
 * @param string $token Link token.
 * @param string $password New password.
 * @param string $ip Request IP.
 * @return string|null Error message (shown to the user), or null if the password was set.
 */
    public static function setPassword(string $token, string $password, string $ip): ?string {
        $tokenRecord = self::_validToken($token);
        $user = $tokenRecord === null ? null : TableRegistry::get('Auth.Users')->activeById((int)$tokenRecord->user_id);
        if ($user === null) {
            return 'Este link já não é válido. Peça um novo em «Criar conta ou recuperar o acesso».';
        }

        $error = PasswordPolicy::error($password, (string)$user->email);
        if ($error !== null) {
            return $error;
        }

        $now = (new Time())->timezone('UTC')->format('Y-m-d H:i:s');
        TableRegistry::get('Auth.Users')->updateAll([
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'password_changed_at' => $now,
        ], ['id' => $user->id]);
        TableRegistry::get('Auth.AccountTokens')->updateAll(['used_at' => $now], [
            'user_id' => $user->id,
            'type' => self::TYPE,
            'used_at IS' => null,
        ]);
        AuditLogger::event('auth.password_set', Actor::user($user), TenantContext::id(), 'Password set', [], $ip);

        return null;
    }

/**
 * Token record, if the token is valid.
 *
 * @param string $token Link token.
 * @return \Nata\ORM\Entity|null
 */
    private static function _validToken(string $token): ?Entity {
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $token)) {
            return null;
        }

        return TableRegistry::get('Auth.AccountTokens')->find()->where([
            'AccountTokens.token_hash' => hash('sha256', $token),
            'AccountTokens.type' => self::TYPE,
            'AccountTokens.used_at IS' => null,
            'AccountTokens.expires_at >' => gmdate('Y-m-d H:i:s'),
        ])->first() ?: null;
    }

}
