<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Auth\Actor;
use App\Core\Auth\Email;
use App\Core\Auth\Permissions;
use InvalidArgumentException;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;
use Nata\ORM\TableRegistry;
use RuntimeException;

/**
 * Gives (or takes away, with --revoke) a module permission to an account of a
 * tenant, e.g. the one to handle the requests with sensitive data (atestados).
 * Audited by Permissions.
 *
 * Example:
 *   bin/nata user_permission --tenant=vale-exemplo --email=nome@exemplo.pt --module=services --permission=restricted
 */
class UserPermission extends App {

/**
 * Description shown in the help.
 *
 * @var string
 */
    protected $_description = 'Dá (ou retira, com --revoke) uma permissão de um módulo a uma conta de uma freguesia.';

/**
 * Gives or takes away the permission.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Input and output.
 * @return int|null Exit code.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $email = Email::normalize((string)$args->getOption('email'));
        $module = trim((string)$args->getOption('module'));
        $permission = trim((string)$args->getOption('permission'));
        $revoke = (bool)$args->getOption('revoke');

        try {
            if (!Email::isValid($email) || $module === '' || $permission === '') {
                throw new InvalidArgumentException('Indique --email válido, --module e --permission.');
            }
            $this->_forTenant((string)$args->getOption('tenant'), function () use ($email, $module, $permission, $revoke) {
                $user = TableRegistry::get('Auth.Users')->find()->where(['Users.email' => $email])->first();
                if ($user === null) {
                    throw new InvalidArgumentException('Não existe nenhuma conta com esse email nesta freguesia.');
                }
                if ($revoke) {
                    Permissions::revoke((int)$user->id, $module, $permission, Actor::console($this));
                } else {
                    Permissions::grant((int)$user->id, $module, $permission, Actor::console($this));
                }
            });
        } catch (InvalidArgumentException|RuntimeException $exception) {
            $io->err($exception->getMessage());

            return Command::CODE_ERROR;
        }

        $io->out(sprintf('%s: %s/%s %s.', $email, $module, $permission, $revoke ? 'retirada' : 'dada'));

        return Command::CODE_SUCCESS;
    }

/**
 * Command options.
 *
 * @param \Nata\Console\OptionParser $optionParser Parser.
 * @return \Nata\Console\OptionParser
 */
    protected function _buildOptionParser(OptionParser $optionParser): OptionParser {
        $optionParser->addOptions([
            'tenant' => ['help' => 'Slug da freguesia.'],
            'email' => ['help' => 'Email da conta.'],
            'module' => ['help' => 'Módulo (por exemplo: services).'],
            'permission' => ['help' => 'Permissão (por exemplo: restricted).'],
            'revoke' => ['help' => 'Retira a permissão em vez de a dar.', 'boolean' => true],
        ]);

        return $optionParser;
    }

}
