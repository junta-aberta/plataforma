<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Auth\GlobalAuthorization;
use App\Core\Features\Features;
use App\Core\Tenancy\TenantCreator;
use App\Core\Tenancy\TenantRunner;
use InvalidArgumentException;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;
use Nata\ORM\TableRegistry;
use Throwable;

/**
 * Creates a demo tenant from a seed.json file.
 *
 * By default, seeds/vale-exemplo/seed.json (fictional freguesia, versioned).
 * Private demo tenants live in seeds/private/<name>/seed.json, outside git:
 * no real names, coats of arms or data in the repository.
 */
class Seed extends App {

/**
 * Description shown in the help.
 *
 * @var string
 */
    protected $_description = 'Cria uma freguesia de demonstração a partir de um seed.json (por omissão, Vale Exemplo).';

/**
 * Table of each content type of the seed.
 *
 * @var array<string, string>
 */
    private const CONTENT_TABLES = [
        'news_items' => 'News.NewsItems',
        'notices' => 'Notices.Notices',
        'events' => 'Events.Events',
        'pages' => 'Pages.Pages',
    ];

/**
 * Creates the tenant, the coat of arms, the features and the sample content.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Input and output.
 * @return int|null Exit code.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $file = (string)($args->getArgument('file') ?: ROOT . 'seeds' . DS . 'vale-exemplo' . DS . 'seed.json');
        if (!is_file($file)) {
            $io->err('Ficheiro inexistente: ' . $file);

            return Command::CODE_ERROR;
        }
        $seed = json_decode((string)file_get_contents($file), true);
        if (!is_array($seed) || !isset($seed['tenant']['slug'])) {
            $io->err('seed.json inválido: falta tenant.slug.');

            return Command::CODE_ERROR;
        }

        if (TableRegistry::get('Tenancy.Tenants')->exists(['Tenants.slug' => $seed['tenant']['slug']])) {
            $io->out(sprintf('A freguesia "%s" já existe: nada a fazer.', $seed['tenant']['slug']));

            return Command::CODE_SUCCESS;
        }

        $features = ($seed['features'] ?? 'all') === 'all' ? array_keys(Features::available()) : (array)$seed['features'];
        try {
            $created = TenantCreator::create($seed['tenant'], $features, GlobalAuthorization::forConsole($this));
            $tenant = $created['tenant'];
            if (!empty($seed['coat_of_arms'])) {
                TenantCreator::setCoatOfArms($tenant, dirname($file) . DS . basename((string)$seed['coat_of_arms']));
            }
            $counts = TenantRunner::run($tenant, fn () => $this->_createContent((array)($seed['content'] ?? [])));
        } catch (InvalidArgumentException $exception) {
            $io->err($exception->getMessage());

            return Command::CODE_ERROR;
        } catch (Throwable $throwable) {
            $io->err('Falhou: ' . $throwable->getMessage());

            return Command::CODE_ERROR;
        }

        $io->out(sprintf('Criada: %s (%s), id %d.', $tenant->name, $tenant->domain, $tenant->id));
        foreach ($counts as $type => $count) {
            $io->out(sprintf('  %s: %d', $type, $count));
        }
        foreach ($created['warnings'] as $warning) {
            $io->warning('Cores: ' . $warning);
        }

        return Command::CODE_SUCCESS;
    }

/**
 * Creates the sample content in the current tenant.
 *
 * @param array $content Type => list of records.
 * @return array<string, int> Records created per type.
 * @throws \InvalidArgumentException Unknown content type.
 */
    private function _createContent(array $content): array {
        $counts = [];
        foreach ($content as $type => $records) {
            if (!isset(self::CONTENT_TABLES[$type])) {
                throw new InvalidArgumentException(sprintf('Unknown content type in the seed: %s', $type));
            }
            $table = TableRegistry::get(self::CONTENT_TABLES[$type]);
            $counts[$type] = 0;
            foreach ((array)$records as $record) {
                $table->save((array)$record);
                $counts[$type]++;
            }
        }

        return $counts;
    }

/**
 * Command arguments.
 *
 * @param \Nata\Console\OptionParser $optionParser Parser.
 * @return \Nata\Console\OptionParser
 */
    protected function _buildOptionParser(OptionParser $optionParser): OptionParser {
        $optionParser->addArgument('file', [
            'help' => 'Caminho do seed.json (por omissão seeds/vale-exemplo/seed.json).',
            'required' => false,
        ]);

        return $optionParser;
    }

}
