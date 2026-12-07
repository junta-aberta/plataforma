<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Auth\Actor;
use App\Core\Auth\Email;
use App\Core\Auth\PasswordSetup;
use InvalidArgumentException;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;
use Nata\ORM\TableRegistry;
use RuntimeException;

/**
 * Prints a new single-use link for an active account of a tenant to set its
 * password (for an account that never received or lost its link, or whose
 * holder forgot the password). Audited by PasswordSetup; the current password
 * keeps working until the link is used.
 *
 * Example:
 *   bin/nata user_password_link --tenant=vale-exemplo --email=nome@exemplo.pt
 */
class UserPasswordLink extends App {

/**
 * Description shown in the help.
 *
 * @var string
 */
    protected $_description = 'Mostra um link novo para uma conta de uma freguesia definir a palavra-passe.';

/**
 * Creates the link.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Input and output.
 * @return int|null Exit code.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $email = Email::normalize((string)$args->getOption('email'));

        try {
            if (!Email::isValid($email)) {
                throw new InvalidArgumentException('Indique --email válido.');
            }
            $result = $this->_forTenant((string)$args->getOption('tenant'), function ($tenant) use ($email) {
                $user = TableRegistry::get('Auth.Users')->find()->where(['Users.email' => $email])->first();
                if ($user === null) {
                    throw new InvalidArgumentException('Não existe nenhuma conta com esse email nesta freguesia.');
                }
                if (!$user->active) {
                    throw new InvalidArgumentException('A conta está inativa: ative-a primeiro na gestão.');
                }

                return [$tenant, $user, PasswordSetup::createToken((int)$user->id, Actor::console($this))];
            });
        } catch (InvalidArgumentException|RuntimeException $exception) {
            $io->err($exception->getMessage());

            return Command::CODE_ERROR;
        }

        [$tenant, $user, $token] = $result;
        $io->out(sprintf('Link para %s (%s) em %s (uso único, válido 24 horas):', $user->name, $email, $tenant->name));
        $io->out(sprintf('  https://%s/definir-palavra-passe/%s', $tenant->domain, $token));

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
        ]);

        return $optionParser;
    }

}
