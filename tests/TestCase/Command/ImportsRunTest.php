<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Command;

use App\Command\ImportsRun;
use App\Core\Imports\ImportJobs;
use App\Core\Tenancy\TenantContext;
use Nata\Console\Arguments;
use Nata\Console\Io;
use Nata\Console\Output;
use RuntimeException;
use TestCase\DatabaseTestCase;

/**
 * The imports of the modules: each job runs in every tenant with its feature
 * enabled, in that tenant; a job that fails is reported without stopping the
 * others.
 */
class ImportsRunTest extends DatabaseTestCase {

/**
 * Jobs registered by the test.
 *
 * @var array<int, string>
 */
    private const JOBS = ['test.counts', 'test.fails'];

/**
 * Removes the test's jobs.
 *
 * @return void
 */
    protected function tearDown(): void {
        foreach (self::JOBS as $name) {
            ImportJobs::unregister($name);
        }
        parent::tearDown();
    }

/**
 * Runs per tenant and feature; a failure is reported and the command fails.
 *
 * @return void
 */
    public function testRunsTheJobsOfTheEnabledFeatures(): void {
        $with = $this->createTenant('importa');
        $without = $this->createTenant('importa-nao');
        $this->setFeatures($with, ['outages' => true, 'news' => true]);
        $this->setFeatures($without, ['outages' => false, 'news' => false]);

        $tenants = [];
        ImportJobs::register('test.counts', 'outages', function () use (&$tenants): string {
            $tenants[] = TenantContext::current()->slug;

            return '2 novos';
        });
        ImportJobs::register('test.fails', 'news', function (): ?string {
            throw new RuntimeException('a fonte não respondeu');
        });

        $out = new Output('php://memory');
        $err = new Output('php://memory');
        $this->assertSame(1, (new ImportsRun())->execute(new Arguments([], [], []), new Io($out, $err)));
        $this->assertSame(['importa'], array_values(array_intersect($tenants, ['importa', 'importa-nao'])));
        $this->assertStringContainsString('importa: test.counts, 2 novos', $this->_read($out));
        $this->assertStringContainsString('importa: test.fails falhou (a fonte não respondeu)', $this->_read($err));
        $this->assertStringNotContainsString('importa-nao', $this->_read($out) . $this->_read($err));
    }

/**
 * Text written to an output.
 *
 * @param \Nata\Console\Output $output Output.
 * @return string
 */
    private function _read(Output $output): string {
        $stream = (fn () => $this->_output)->call($output);
        rewind($stream);

        return (string)stream_get_contents($stream);
    }

}
