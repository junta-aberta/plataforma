<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Audit\AuditLogger;
use App\Core\Auth\Actor;
use App\Core\Auth\Email;
use App\Core\Auth\PasswordSetup;
use App\Core\Auth\Roles;
use App\Core\Tenancy\TenantContext;
use InvalidArgumentException;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;
use Nata\ORM\TableRegistry;
use RuntimeException;

/**
 * Creates an account in a tenant, without a password, and prints the single-use
 * link for the holder to set it.
 *
 * Example:
 *   bin/nata user_create --tenant=vale-exemplo --email=nome@exemplo.pt --name="Nome" --role=staff
 */
class UserCreate extends App {

/**
 * Description shown in the help.
 *
 * @var string
 */
    protected $_description = 'Cria uma conta numa freguesia e mostra o link para definir a palavra-passe.';

/**
 * Creates the account.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Input and output.
 * @return int|null Exit code.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $email = Email::normalize((string)$args->getOption('email'));
        $name = trim((string)$args->getOption('name'));
        $roles = array_values(array_filter(array_map('trim', explode(',', (string)$args->getOption('role')))));

        try {
            if (!Email::isValid($email) || $name === '' || $roles === []) {
                throw new InvalidArgumentException('Indique --email válido, --name e --role.');
            }
            $result = $this->_forTenant((string)$args->getOption('tenant'), function ($tenant) use ($email, $name, $roles) {
                $users = TableRegistry::get('Auth.Users');
                if ($users->exists(['Users.email' => $email])) {
                    throw new InvalidArgumentException('Já existe uma conta com esse email nesta freguesia.');
                }
                $actor = Actor::console($this);
                $user = $users->save(['email' => $email, 'name' => $name, 'active' => 1]);
                AuditLogger::event('auth.account_created', $actor, TenantContext::id(), 'Account created', ['user_id' => (int)$user->id]);
                foreach ($roles as $role) {
                    Roles::assign((int)$user->id, $role, $actor);
                }

                return [$tenant, PasswordSetup::createToken((int)$user->id, $actor)];
            });
        } catch (InvalidArgumentException|RuntimeException $exception) {
            $io->err($exception->getMessage());

            return Command::CODE_ERROR;
        }

        [$tenant, $token] = $result;
        $io->out(sprintf('Conta criada: %s (%s) em %s.', $name, $email, $tenant->name));
        $io->out('Link para definir a palavra-passe (uso único, válido 24 horas):');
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
            'name' => ['help' => 'Nome.'],
            'role' => ['help' => 'Papéis, separados por vírgulas: ' . implode(', ', Roles::ALL) . '.'],
        ]);

        return $optionParser;
    }

}
