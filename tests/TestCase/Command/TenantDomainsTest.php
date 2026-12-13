<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Command;

use App\Command\TenantDomains;
use Nata\Console\Arguments;
use Nata\Console\Io;
use Nata\Console\Output;
use TestCase\DatabaseTestCase;

/**
 * tenant_domains lists only the own domains of the active freguesias, the ones
 * deploy/freguesia-domains.sh writes into the Apache configuration.
 */
class TenantDomainsTest extends DatabaseTestCase {

/**
 * Own domains of active tenants are listed once, sorted and in lowercase; the
 * subdomains of the base domain, local domains and inactive tenants are not.
 *
 * @return void
 */
    public function testListsOnlyTheOwnDomainsOfActiveTenants(): void {
        $this->createTenant('beta', ['domain' => 'WWW.Freguesia-Beta.pt']);
        $this->createTenant('alfa', ['domain' => 'freguesia-alfa.pt']);
        $this->createTenant('gama', ['domain' => 'gama.junta-aberta.test']);
        $this->createTenant('delta', ['domain' => 'delta.localhost']);
        $this->createTenant('epsilon', ['domain' => 'freguesia-epsilon.pt', 'active' => 0]);

        [$code, $output] = $this->_run();

        $this->assertSame(0, $code);
        $this->assertSame(['freguesia-alfa.pt', 'www.freguesia-beta.pt'], preg_split('/\R/', trim($output)));
    }

/**
 * Only plain host names outside the base domain and the local top-level
 * domains count as own domains.
 *
 * @return void
 */
    public function testRecognisesOwnDomains(): void {
        foreach (['freguesia-exemplo.pt', 'www.freguesia-exemplo.pt', 'jf-exemplo.com.pt'] as $domain) {
            $this->assertTrue(TenantDomains::isOwnDomain($domain), $domain);
        }
        $refused = [
            '',
            'localhost',
            'junta-aberta.test',
            'vale.junta-aberta.test',
            'vale.localhost',
            'vale.test',
            'vale.example',
            'exemplo.pt;rm',
            'exemplo.pt evil.pt',
            '-exemplo.pt',
            'exemplo-.pt',
            '*.exemplo.pt',
            'exemplo..pt',
            'Exemplo.pt',
            str_repeat('a', 64) . '.pt',
        ];
        foreach ($refused as $domain) {
            $this->assertFalse(TenantDomains::isOwnDomain($domain), $domain);
        }
    }

/**
 * Runs the command.
 *
 * @return array{0: int|null, 1: string} Exit code and standard output.
 */
    private function _run(): array {
        $file = tempnam(sys_get_temp_dir(), 'out');
        $code = (new TenantDomains())->execute(new Arguments([], [], []), new Io(new Output($file), new Output('php://memory')));
        $output = (string)file_get_contents($file);
        unlink($file);

        return [$code, $output];
    }

}
