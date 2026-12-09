<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Site\SiteArea;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;
use Nata\Core\Configure;
use Nata\Core\Plugin;
use Nata\Database\ConnectionManager;
use Throwable;

/**
 * Applies the migrations the database does not have yet.
 *
 * Migrations: config/schema/updates/*.sql (core) and plugins/<X>/config/schema/*.sql
 * (each domain module ships its own). They are applied in file name order
 * (YYYY-MM-DD_NNN_description.sql) and recorded in schema_updates.
 */
class SchemaMigrate extends App {

/**
 * Description shown in the help.
 *
 * @var string
 */
    protected $_description = 'Aplica as migrações (núcleo, domínios e site) que a base de dados ainda não tem.';

/**
 * Applies the missing migrations.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Input and output.
 * @return int|null Exit code.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $db = ConnectionManager::get((string)Configure::read('Database.config'))->getDoctrineConnection();
        $db->executeStatement(
            'CREATE TABLE IF NOT EXISTS `schema_updates` (`name` varchar(190) NOT NULL, `applied_at` datetime NOT NULL, PRIMARY KEY (`name`))'
            . ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        self::renameModuleMigrations($db);
        $applied = array_flip($db->fetchFirstColumn('SELECT name FROM schema_updates'));
        $count = 0;
        foreach (self::files() as $name => $path) {
            if (isset($applied[$name])) {
                continue;
            }
            try {
                foreach (self::statements((string)file_get_contents($path)) as $statement) {
                    $db->executeStatement($statement);
                }
            } catch (Throwable $throwable) {
                $io->err(sprintf('%s falhou: %s', $name, $throwable->getMessage()));

                return Command::CODE_ERROR;
            }
            $db->executeStatement('INSERT INTO schema_updates (name, applied_at) VALUES (?, UTC_TIMESTAMP())', [$name]);
            $io->out('aplicada: ' . $name);
            $count++;
        }
        $io->out($count === 0 ? 'Schema em dia.' : sprintf('Aplicadas: %d', $count));

        return Command::CODE_SUCCESS;
    }

/**
 * The modules lived in Domain/ until 2026-12-09: the migrations applied
 * then are recorded as Domain/<X>/config/schema/<file>.sql. They are renamed
 * to plugins/<X>/... before the pending ones are worked out, so they are not
 * applied again. Idempotent: once renamed, nothing matches.
 *
 * @param \Doctrine\DBAL\Connection $db Connection.
 * @return int Rows renamed.
 */
    public static function renameModuleMigrations($db): int {
        return (int)$db->executeStatement(
            "UPDATE schema_updates SET name = CONCAT('plugins/', SUBSTRING(name, 8)) WHERE name LIKE 'Domain/%'"
        );
    }

/**
 * Existing migrations, in application order: [relative name => path].
 *
 * Those of the product site's plugin (App\Core\Site\SiteArea), wherever its
 * folder is (vendor/ or SITE_PLUGIN_PATH), are named site/<file>.sql.
 *
 * @return array<string, string>
 */
    public static function files(): array {
        $paths = array_merge(
            glob(ROOT . 'config' . DS . 'schema' . DS . 'updates' . DS . '*.sql') ?: [],
            glob(ROOT . 'plugins' . DS . '*' . DS . 'config' . DS . 'schema' . DS . '*.sql') ?: []
        );
        usort($paths, fn ($pathA, $pathB) => [basename($pathA), $pathA] <=> [basename($pathB), $pathB]);

        $files = [];
        foreach ($paths as $path) {
            $name = str_replace(DS, '/', substr($path, strlen(ROOT)));
            $files[$name] = $path;
        }
        if (SiteArea::enabled()) {
            $sitePaths = glob(Plugin::path(SiteArea::PLUGIN) . 'config' . DS . 'schema' . DS . '*.sql') ?: [];
            foreach ($sitePaths as $path) {
                $files['site/' . basename($path)] = $path;
            }
            uksort($files, fn ($nameA, $nameB) => [basename($nameA), $nameA] <=> [basename($nameB), $nameB]);
        }

        return $files;
    }

/**
 * SQL statements of a file (without line comments).
 *
 * @param string $sql File contents.
 * @return array<int, string>
 */
    public static function statements(string $sql): array {
        $lines = array_filter(preg_split('/\R/', $sql), fn ($line) => !preg_match('/^\s*--/', $line));
        $statements = preg_split('/;\s*$/m', implode("\n", $lines));

        return array_values(array_filter(array_map('trim', $statements), fn ($statement) => $statement !== ''));
    }

/**
 * Command options.
 *
 * @param \Nata\Console\OptionParser $optionParser Parser.
 * @return \Nata\Console\OptionParser
 */
    protected function _buildOptionParser(OptionParser $optionParser): OptionParser {
        return $optionParser;
    }

}
