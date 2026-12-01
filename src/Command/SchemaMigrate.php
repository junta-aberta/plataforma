<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;
use Nata\Core\Configure;
use Nata\Database\ConnectionManager;
use Throwable;

/**
 * Aplica as migrações que a base de dados ainda não tem.
 *
 * Migrações: config/schema/updates/*.sql (núcleo) e Domain/<X>/config/schema/*.sql
 * (cada domínio traz as suas). São aplicadas por ordem do nome do ficheiro
 * (AAAA-MM-DD_NNN_descricao.sql) e registadas em schema_updates.
 */
class SchemaMigrate extends App {

/**
 * Descrição na ajuda.
 *
 * @var string
 */
    protected $_description = 'Aplica as migrações (núcleo e domínios) que a base de dados ainda não tem.';

/**
 * Aplica as migrações em falta.
 *
 * @param \Nata\Console\Arguments $args Argumentos.
 * @param \Nata\Console\Io $io Entrada e saída.
 * @return int|null Código de saída.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $db = ConnectionManager::get((string)Configure::read('Database.config'))->getDoctrineConnection();
        $db->executeStatement(
            'CREATE TABLE IF NOT EXISTS `schema_updates` (`name` varchar(190) NOT NULL, `applied_at` datetime NOT NULL, PRIMARY KEY (`name`))'
            . ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $aplicadas = array_flip($db->fetchFirstColumn('SELECT name FROM schema_updates'));
        $contagem = 0;
        foreach (self::ficheiros() as $nome => $caminho) {
            if (isset($aplicadas[$nome])) {
                continue;
            }
            try {
                foreach (self::instrucoes((string)file_get_contents($caminho)) as $instrucao) {
                    $db->executeStatement($instrucao);
                }
            } catch (Throwable $throwable) {
                $io->err(sprintf('%s falhou: %s', $nome, $throwable->getMessage()));

                return Command::CODE_ERROR;
            }
            $db->executeStatement('INSERT INTO schema_updates (name, applied_at) VALUES (?, UTC_TIMESTAMP())', [$nome]);
            $io->out('aplicada: ' . $nome);
            $contagem++;
        }
        $io->out($contagem === 0 ? 'Schema em dia.' : sprintf('Aplicadas: %d', $contagem));

        return Command::CODE_SUCCESS;
    }

/**
 * Migrações existentes, por ordem de aplicação: [nome relativo => caminho].
 *
 * @return array<string, string>
 */
    public static function ficheiros(): array {
        $caminhos = array_merge(
            glob(ROOT . 'config' . DS . 'schema' . DS . 'updates' . DS . '*.sql') ?: [],
            glob(ROOT . 'Domain' . DS . '*' . DS . 'config' . DS . 'schema' . DS . '*.sql') ?: []
        );
        usort($caminhos, fn ($caminhoA, $caminhoB) => [basename($caminhoA), $caminhoA] <=> [basename($caminhoB), $caminhoB]);

        $ficheiros = [];
        foreach ($caminhos as $caminho) {
            $nome = str_replace(DS, '/', substr($caminho, strlen(ROOT)));
            $ficheiros[$nome] = $caminho;
        }

        return $ficheiros;
    }

/**
 * Instruções SQL de um ficheiro (sem comentários de linha).
 *
 * @param string $sql Conteúdo do ficheiro.
 * @return array<int, string>
 */
    public static function instrucoes(string $sql): array {
        $linhas = array_filter(preg_split('/\R/', $sql), fn ($linha) => !preg_match('/^\s*--/', $linha));
        $instrucoes = preg_split('/;\s*$/m', implode("\n", $linhas));

        return array_values(array_filter(array_map('trim', $instrucoes), fn ($instrucao) => $instrucao !== ''));
    }

/**
 * Opções do comando.
 *
 * @param \Nata\Console\OptionParser $optionParser Parser.
 * @return \Nata\Console\OptionParser
 */
    protected function _buildOptionParser(OptionParser $optionParser): OptionParser {
        return $optionParser;
    }

}
