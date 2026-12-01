<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Audit\RegistoAuditoria;
use App\Core\Auth\Ator;
use App\Core\Auth\DefinicaoPalavraPasse;
use App\Core\Auth\Email;
use App\Core\Auth\Papeis;
use App\Core\Tenancy\TenantContext;
use InvalidArgumentException;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;
use Nata\ORM\TableRegistry;
use RuntimeException;

/**
 * Cria uma conta numa freguesia, sem palavra-passe, e mostra o link de uso único
 * para o titular a definir.
 *
 * Exemplo:
 *   bin/nata utilizador_criar --tenant=vale-exemplo --email=nome@exemplo.pt --nome="Nome" --papel=funcionario
 */
class UtilizadorCriar extends App {

/**
 * Descrição na ajuda.
 *
 * @var string
 */
    protected $_description = 'Cria uma conta numa freguesia e mostra o link para definir a palavra-passe.';

/**
 * Cria a conta.
 *
 * @param \Nata\Console\Arguments $args Argumentos.
 * @param \Nata\Console\Io $io Entrada e saída.
 * @return int|null Código de saída.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $email = Email::normalizar((string)$args->getOption('email'));
        $nome = trim((string)$args->getOption('nome'));
        $papeis = array_values(array_filter(array_map('trim', explode(',', (string)$args->getOption('papel')))));

        try {
            if (!Email::valido($email) || $nome === '' || $papeis === []) {
                throw new InvalidArgumentException('Indique --email válido, --nome e --papel.');
            }
            $resultado = $this->_paraTenant((string)$args->getOption('tenant'), function ($tenant) use ($email, $nome, $papeis) {
                $utilizadores = TableRegistry::get('Auth.Utilizadores');
                if ($utilizadores->exists(['Utilizadores.email' => $email])) {
                    throw new InvalidArgumentException('Já existe uma conta com esse email nesta freguesia.');
                }
                $ator = Ator::consola($this);
                $utilizador = $utilizadores->save(['email' => $email, 'nome' => $nome, 'ativo' => 1]);
                RegistoAuditoria::evento('auth.conta_criada', $ator, TenantContext::id(), 'Conta criada', ['utilizador_id' => (int)$utilizador->id]);
                foreach ($papeis as $papel) {
                    Papeis::atribuir((int)$utilizador->id, $papel, $ator);
                }

                return [$tenant, DefinicaoPalavraPasse::criarToken((int)$utilizador->id, $ator)];
            });
        } catch (InvalidArgumentException|RuntimeException $exception) {
            $io->err($exception->getMessage());

            return Command::CODE_ERROR;
        }

        [$tenant, $token] = $resultado;
        $io->out(sprintf('Conta criada: %s (%s) em %s.', $nome, $email, $tenant->nome));
        $io->out('Link para definir a palavra-passe (uso único, válido 24 horas):');
        $io->out(sprintf('  https://%s/definir-palavra-passe/%s', $tenant->dominio, $token));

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
            'tenant' => ['help' => 'Slug da freguesia.'],
            'email' => ['help' => 'Email da conta.'],
            'nome' => ['help' => 'Nome.'],
            'papel' => ['help' => 'Papéis, separados por vírgulas: ' . implode(', ', Papeis::TODOS) . '.'],
        ]);

        return $optionParser;
    }

}
