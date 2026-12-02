<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use App\Core\Audit\AuditLogger;
use App\Core\Http\SubmissionLimit;
use App\Core\Mail\TenantMail;
use App\Core\Tenancy\TenantContext;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

/**
 * Self-service accounts of the fregueses: "Criar conta ou recuperar o acesso".
 *
 * Whoever types a name and an email gets an email with a link to set the
 * password (PasswordSetup): a new email becomes a fregues account without a
 * password (it only enters after the link, which proves the email); an email
 * with an active account gets a new link (password recovery, also for staff);
 * an inactive account gets nothing. The page says the same in every case, so
 * it never reveals whether an email has an account.
 */
class Registration {

/**
 * Requests per IP in an hour.
 *
 * @var int
 */
    public const PER_IP = 10;

/**
 * Emails sent to the same address in an hour.
 *
 * @var int
 */
    public const PER_EMAIL = 3;

/**
 * Limits of submissions.
 *
 * @var \App\Core\Http\SubmissionLimit
 */
    private SubmissionLimit $_limit;

/**
 * Constructor.
 *
 * @param \App\Core\Http\SubmissionLimit|null $limit Limits (tests), or the default.
 */
    public function __construct(?SubmissionLimit $limit = null) {
        $this->_limit = $limit ?? new SubmissionLimit();
    }

/**
 * Handles a request. Returns false only when the IP has gone over its limit
 * (the page says so); over the limit of the email, nothing is sent and the
 * answer is the usual one.
 *
 * @param string $name Name as typed.
 * @param string $email Email as typed (valid).
 * @param string $ip Visitor IP.
 * @return bool False when the IP is over its limit.
 */
    public function request(string $name, string $email, string $ip): bool {
        if (!$this->_limit->attempt('auth.register_ip', $ip, self::PER_IP, 3600)) {
            return false;
        }
        $email = Email::normalize($email);
        if (!$this->_limit->attempt('auth.register_email', Secrets::hmac($email), self::PER_EMAIL, 3600)) {
            return true;
        }

        $users = TableRegistry::get('Auth.Users');
        $user = $users->find()->where(['Users.email' => $email])->first();
        if ($user !== null && !$user->active) {
            return true;
        }

        $isNew = $user === null;
        if ($isNew) {
            try {
                $user = $users->save(['email' => $email, 'name' => trim($name), 'active' => 1]);
            } catch (DuplicateAccountException) {
                // Created in the meantime by another request: the other request sent the email.
                return true;
            }
            Roles::assign((int)$user->id, Roles::FREGUES, Actor::anonymous());
            AuditLogger::event('auth.registered', Actor::anonymous(), TenantContext::id(), 'Account created by the fregues', ['user_id' => (int)$user->id], $ip);
        }

        $token = PasswordSetup::createToken((int)$user->id, Actor::anonymous());
        $tenant = TenantContext::current();
        $hours = intdiv((int)Configure::read('Login.tokenValiditySeconds'), 3600);
        $paragraphs = $isNew
            ? [
                sprintf('Olá %s,', trim($name)),
                sprintf('Recebemos um pedido para criar uma conta no site da %s com este email. Para a ativar, escolha a sua palavra-passe:', $tenant->name),
            ]
            : [
                sprintf('Olá %s,', $user->name),
                sprintf('Recebemos um pedido para recuperar o acesso à sua conta no site da %s. Escolha uma nova palavra-passe:', $tenant->name),
            ];
        $paragraphs[] = sprintf('O link pode ser usado uma vez e é válido durante %d horas. Se não fez este pedido, ignore este email.', $hours);
        TenantMail::send($email, $isNew ? 'Ative a sua conta' : 'Recuperar o acesso à sua conta', $paragraphs, [
            'label' => 'Escolher a palavra-passe',
            'url' => TenantMail::url('/definir-palavra-passe/' . $token),
        ]);

        return true;
    }

}
