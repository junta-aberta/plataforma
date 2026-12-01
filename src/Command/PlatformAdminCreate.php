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
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

/**
 * Creates a platform administrator with a random password, shown only once.
 * 2FA must be set up on the first login.
 *
 * Example:
 *   bin/nata platform_admin_create --email=nome@exemplo.pt --name="Nome"
 */
class PlatformAdminCreate extends App {

/**
 * Description shown in the help.
 *
 * @var string
 */
    protected $_description = 'Cria um administrador da plataforma (palavra-passe inicial mostrada uma vez; 2FA no primeiro login).';

/**
 * Creates the administrator.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Input and output.
 * @return int|null Exit code.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $email = Email::normalize((string)$args->getOption('email'));
        $name = trim((string)$args->getOption('name'));
        if (!Email::isValid($email) || $name === '') {
            $io->err('Indique --email válido e --name.');

            return Command::CODE_ERROR;
        }

        $platformAdmins = TableRegistry::get('Auth.PlatformAdmins');
        if ($platformAdmins->exists(['PlatformAdmins.email' => $email])) {
            $io->err('Já existe um administrador com esse email.');

            return Command::CODE_ERROR;
        }

        $password = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
        $platformAdmin = $platformAdmins->save([
            'email' => $email,
            'name' => $name,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'active' => 1,
        ]);
        AuditLogger::event('auth.platform_admin_created', Actor::console($this), null, 'Platform administrator created', [
            'platform_admin_id' => (int)$platformAdmin->id,
        ]);

        $io->out(sprintf('Administrador criado: %s (%s).', $name, $email));
        $io->out('Palavra-passe inicial (mostrada só agora): ' . $password);
        $io->out(sprintf('Entrar em https://%s/plataforma/entrar e configurar o 2FA.', Configure::read('Tenancy.platformHost')));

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
            'email' => ['help' => 'Email do administrador.'],
            'name' => ['help' => 'Nome.'],
        ]);

        return $optionParser;
    }

}
