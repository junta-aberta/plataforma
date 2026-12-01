<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Audit\RegistoAuditoria;
use App\Core\Auth\Ator;
use App\Core\Auth\Email;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

/**
 * Cria um administrador da plataforma com uma palavra-passe aleatória, mostrada
 * uma única vez. O 2FA é configurado obrigatoriamente no primeiro login.
 *
 * Exemplo:
 *   bin/nata admin_plataforma_criar --email=nome@exemplo.pt --nome="Nome"
 */
class AdminPlataformaCriar extends App {

/**
 * Descrição na ajuda.
 *
 * @var string
 */
    protected $_description = 'Cria um administrador da plataforma (palavra-passe inicial mostrada uma vez; 2FA no primeiro login).';

/**
 * Cria o administrador.
 *
 * @param \Nata\Console\Arguments $args Argumentos.
 * @param \Nata\Console\Io $io Entrada e saída.
 * @return int|null Código de saída.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $email = Email::normalizar((string)$args->getOption('email'));
        $nome = trim((string)$args->getOption('nome'));
        if (!Email::valido($email) || $nome === '') {
            $io->err('Indique --email válido e --nome.');

            return Command::CODE_ERROR;
        }

        $administradores = TableRegistry::get('Auth.AdministradoresPlataforma');
        if ($administradores->exists(['AdministradoresPlataforma.email' => $email])) {
            $io->err('Já existe um administrador com esse email.');

            return Command::CODE_ERROR;
        }

        $palavraPasse = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
        $administrador = $administradores->save([
            'email' => $email,
            'nome' => $nome,
            'password_hash' => password_hash($palavraPasse, PASSWORD_DEFAULT),
            'ativo' => 1,
        ]);
        RegistoAuditoria::evento('auth.administrador_criado', Ator::consola($this), null, 'Administrador da plataforma criado', [
            'administrador_id' => (int)$administrador->id,
        ]);

        $io->out(sprintf('Administrador criado: %s (%s).', $nome, $email));
        $io->out('Palavra-passe inicial (mostrada só agora): ' . $palavraPasse);
        $io->out(sprintf('Entrar em https://%s/plataforma/entrar e configurar o 2FA.', Configure::read('Tenancy.hostPlataforma')));

        return Command::CODE_SUCCESS;
    }

/**
 * Opções do comando.
 *
 * @param \Nata\Console\OptionParser $optionParser Parser.
 * @return \Nata\Console\OptionParser
 */
    protected function _buildOptionParser(OptionParser $optionParser): OptionParser {
        $optionParser->addOptions([
            'email' => ['help' => 'Email do administrador.'],
            'nome' => ['help' => 'Nome.'],
        ]);

        return $optionParser;
    }

}
