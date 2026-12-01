<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Tenancy\TenantRunner;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;
use Nata\ORM\TableRegistry;
use RuntimeException;

/**
 * Base of the console commands.
 *
 * Outside the HTTP request there is no tenant: a command that uses domain tables
 * must set it explicitly with _forTenant() (or TenantRunner), which clears the
 * context at the end.
 */
class App extends Command {

/**
 * Command options.
 *
 * @param \Nata\Console\OptionParser $optionParser Parser.
 * @return \Nata\Console\OptionParser
 */
    protected function _buildOptionParser(OptionParser $optionParser): OptionParser {
        return $optionParser;
    }

/**
 * Runs the command.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Input and output.
 * @return int|null Exit code.
 */
    public function execute(Arguments $args, Io $io): ?int {
        return $this->_run($args, $io);
    }

/**
 * Work of the command (subclasses).
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Input and output.
 * @return int|null Exit code.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        return Command::CODE_SUCCESS;
    }

/**
 * Runs $job in the context of the tenant with the given slug.
 *
 * @param string $slug Slug of the tenant.
 * @param callable $job Receives the tenant.
 * @return mixed Whatever $job returns.
 * @throws \RuntimeException Tenant missing or inactive.
 */
    protected function _forTenant(string $slug, callable $job): mixed {
        $tenant = TableRegistry::get('Tenancy.Tenants')->activeBySlug($slug);
        if ($tenant === null) {
            throw new RuntimeException(sprintf('Freguesia inexistente ou inativa: %s', $slug));
        }

        return TenantRunner::run($tenant, $job);
    }

}
