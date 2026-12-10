<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Auth\Platform\Clock;
use App\Core\Auth\Platform\Totp;
use App\Core\Auth\Secrets;
use App\Core\Campaigns\CampaignVisits;
use DateTimeInterface;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Visits that come from a campaign (?utm_source=…, a flyer's QR code): the
 * freguesia records the source and the time and redirects to the address
 * without the utm_* parameters; the platform administration shows them.
 */
class CampaignVisitsHttpTest extends HttpTestCase {

/**
 * User agent of a browser.
 *
 * @var string
 */
    private const BROWSER = 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36';

/**
 * Password of the test administrator.
 *
 * @var string
 */
    private const PASSWORD = 'administrador de teste longo';

/**
 * TOTP secret of the test administrator.
 *
 * @var string
 */
    private const SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

/**
 * A visit with a valid source is recorded with its time and redirected to the
 * clean address; the other parameters stay.
 *
 * @return void
 */
    public function testRecordsAndRedirects(): void {
        $tenant = $this->createTenant('campanha');
        $before = time();

        $this->get('campanha.localhost', '/?utm_source=flyer-v1', ['User-Agent' => self::BROWSER]);
        $this->assertSame(302, $this->statusCode());
        $this->assertSame('/', $this->location());
        $this->assertSame('no-store', $this->header('Cache-Control'));

        $visits = $this->_visits($tenant);
        $this->assertCount(1, $visits);
        $this->assertSame('flyer-v1', $visits[0]['source']);
        $visitedAt = strtotime($this->_utc($visits[0]['visited_at']) . ' UTC');
        $this->assertGreaterThanOrEqual($before - 1, $visitedAt);
        $this->assertLessThanOrEqual(time() + 1, $visitedAt);

        $this->get('campanha.localhost', '/noticias?page=2&utm_source=Flyer-V1&utm_medium=qr', ['User-Agent' => self::BROWSER]);
        $this->assertSame(302, $this->statusCode());
        $this->assertSame('/noticias?page=2', $this->location());
        $this->assertCount(2, $this->_visits($tenant));
        $this->assertSame('flyer-v1', $this->_visits($tenant)[1]['source'], 'The source is kept in lower case.');
    }

/**
 * An invalid source and a robot are redirected without a record; an address
 * without utm_* parameters is not touched.
 *
 * @return void
 */
    public function testInvalidSourceAndRobotsAreNotRecorded(): void {
        $tenant = $this->createTenant('campanha');

        $this->get('campanha.localhost', '/?utm_source=' . rawurlencode('<script>'), ['User-Agent' => self::BROWSER]);
        $this->assertSame(302, $this->statusCode());
        $this->assertSame('/', $this->location());

        $this->get('campanha.localhost', '/?utm_source=' . str_repeat('a', 41), ['User-Agent' => self::BROWSER]);
        $this->assertSame(302, $this->statusCode());

        $this->get('campanha.localhost', '/?utm_source=flyer-v1', ['User-Agent' => 'facebookexternalhit/1.1']);
        $this->assertSame(302, $this->statusCode());

        $this->get('campanha.localhost', '/?utm_source=flyer-v1');
        $this->assertSame(302, $this->statusCode(), 'Without a user agent: a robot.');

        $this->assertCount(0, $this->_visits($tenant));

        $this->get('campanha.localhost', '/?page=2', ['User-Agent' => self::BROWSER]);
        $this->assertSame(200, $this->statusCode());
    }

/**
 * The platform page lists the visits per source, per day and the latest
 * ones, with the time; the campaign never reaches the platform host.
 *
 * @return void
 */
    public function testPlatformPage(): void {
        $tenant = $this->createTenant('campanha');
        $this->createTenant('outra');
        $this->withTenant($tenant, function () {
            CampaignVisits::record('flyer-v1', time() - 3600);
            CampaignVisits::record('flyer-v1', time() - 10 * 86400);
            CampaignVisits::record('cartaz', time() - 40 * 86400);
        });

        $this->get(self::PLATFORM_HOST, '/campanhas');
        $this->assertSame(302, $this->statusCode());
        $this->assertStringEndsWith('/entrar', (string)$this->location());

        $this->_login();
        $this->get(self::PLATFORM_HOST, '/campanhas');
        $this->assertSame(200, $this->statusCode());
        $body = $this->body();
        $this->assertMatchesRegularExpression('#href="/campanhas" class="text-m-semibold" aria-current="page"#', $body);
        $this->assertStringContainsString('<h1 class="text-2xl-bold">Campanhas</h1>', $body);
        $this->assertMatchesRegularExpression('#<td><code>flyer-v1</code></td>\s*<td>2</td>\s*<td>1</td>\s*<td>2</td>#', $body, 'Total, last 7 days, last 30 days.');
        $this->assertMatchesRegularExpression('#<td><code>cartaz</code></td>\s*<td>1</td>\s*<td>0</td>\s*<td>0</td>#', $body);
        $this->assertStringContainsString('Freguesia de Campanha · flyer-v1', $body);
        $this->assertStringNotContainsString('Freguesia de Campanha · cartaz', $body, 'Older than the days of the table.');
        $this->assertStringContainsString(', às ', $body, 'The time of the visits.');
        $this->assertStringNotContainsString('Freguesia de Outra', $body);
        $this->assertTrue(TableRegistry::get('Audit.AuditLog')->exists(['AuditLog.action' => 'tenancy.without_scoping', 'AuditLog.reason LIKE' => '%Visitas por campanha%']));

        $this->get(self::PLATFORM_HOST, '/?utm_source=flyer-v1', ['User-Agent' => self::BROWSER]);
        $this->assertNotSame(302, $this->statusCode(), 'Only the freguesias record campaigns.');
    }

/**
 * Without visits, the page says so.
 *
 * @return void
 */
    public function testPlatformPageWithoutVisits(): void {
        $this->_login();
        $this->get(self::PLATFORM_HOST, '/campanhas');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Ainda não há visitas de campanhas.', $this->body());
    }

/**
 * The visits of a freguesia, oldest first.
 *
 * @param \App\Model\Entity\Tenant|object $tenant Freguesia.
 * @return array<int, array<string, mixed>>
 */
    private function _visits(object $tenant): array {
        return $this->withTenant($tenant, fn () => TableRegistry::get('Campaigns.CampaignVisits')->find()
            ->order(['CampaignVisits.id' => 'ASC'])
            ->hydrate(false)
            ->toArray());
    }

/**
 * A datetime column as "Y-m-d H:i:s".
 *
 * @param mixed $value Value read from the table.
 * @return string
 */
    private function _utc(mixed $value): string {
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d H:i:s') : (string)$value;
    }

/**
 * Logs in the test platform administrator (password and TOTP code).
 *
 * @return void
 */
    private function _login(): void {
        TableRegistry::get('Auth.PlatformAdmins')->save([
            'email' => 'admin@exemplo.pt',
            'name' => 'Administrador de teste',
            'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
            'active' => 1,
            'totp_secret' => Secrets::encrypt(self::SECRET),
            'totp_confirmed_at' => '2026-11-01 00:00:00',
            'recovery_codes' => [],
        ]);
        $this->get(self::PLATFORM_HOST, '/entrar');
        $this->post(self::PLATFORM_HOST, '/entrar', ['platform__login' => ['email' => 'admin@exemplo.pt', 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode());
        $this->post(self::PLATFORM_HOST, '/verificar', ['platform__code' => ['code' => (new Totp(new Clock(time())))->currentCode(self::SECRET)]]);
        $this->assertSame(303, $this->statusCode());
    }

}
