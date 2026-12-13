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
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

/**
 * Lists the own domains of the active freguesias, one per line, for
 * deploy/freguesia-domains.sh (run as root), which configures Apache and the
 * certificate of each one. The subdomains of the base domain are left out (the
 * wildcard virtual host and certificate already serve them), and so are the
 * development and test domains and anything that is not a plain host name: the
 * script writes these names into the Apache configuration.
 *
 * Example:
 *   bin/nata tenant_domains
 */
class TenantDomains extends App {

/**
 * Description shown in the help.
 *
 * @var string
 */
    protected $_description = 'Lista os domínios próprios das freguesias ativas (para o deploy/freguesia-domains.sh).';

/**
 * Top-level domains that never reach the server.
 *
 * @var array<int, string>
 */
    private const LOCAL_SUFFIXES = ['.localhost', '.test', '.example', '.invalid', '.local'];

/**
 * Prints the domains.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Input and output.
 * @return int|null Exit code.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        foreach (self::ownDomains() as $domain) {
            $io->out($domain);
        }

        return Command::CODE_SUCCESS;
    }

/**
 * The own domains of the active freguesias, sorted, without repetitions.
 *
 * @return array<int, string>
 */
    public static function ownDomains(): array {
        $domains = [];
        foreach (TableRegistry::get('Tenancy.Tenants')->allActive() as $tenant) {
            $domain = strtolower(trim((string)$tenant->domain));
            if (self::isOwnDomain($domain)) {
                $domains[$domain] = true;
            }
        }
        $domains = array_keys($domains);
        sort($domains);

        return $domains;
    }

/**
 * Whether a domain needs its own virtual host and certificate: a valid host
 * name with at least two labels, outside the base domain (and the platform's
 * host) and outside the local top-level domains.
 *
 * @param string $domain Lowercase domain.
 * @return bool
 */
    public static function isOwnDomain(string $domain): bool {
        $label = '[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?';
        if (strlen($domain) > 253 || preg_match('/^' . $label . '(?:\.' . $label . ')+$/', $domain) !== 1) {
            return false;
        }
        $baseDomain = strtolower(trim((string)Configure::read('Tenancy.baseDomain'), '.'));
        if ($baseDomain !== '' && ($domain === $baseDomain || str_ends_with($domain, '.' . $baseDomain))) {
            return false;
        }
        foreach (self::LOCAL_SUFFIXES as $suffix) {
            if (str_ends_with($domain, $suffix)) {
                return false;
            }
        }

        return true;
    }

}
