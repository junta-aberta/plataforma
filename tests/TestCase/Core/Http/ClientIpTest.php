<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Http;

use App\Core\Http\ClientIp;
use Nata\Http\Request;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * The visitor's IP: REMOTE_ADDR, or CF-Connecting-IP only when trusting it is
 * switched on and the connection comes from Cloudflare's ranges. Includes the
 * sentinel of CONTORNO-NATAPHP-7.
 */
class ClientIpTest extends TestCase {

/**
 * A few of Cloudflare's ranges (config/bootstrap.inc.php has them all).
 *
 * @var array<int, string>
 */
    private const RANGES = ['173.245.48.0/20', '104.16.0.0/13', '2400:cb00::/32', '2a06:98c0::/29'];

/**
 * Server variables changed by a test, restored in tearDown().
 *
 * @var array<string, mixed>
 */
    private array $_savedServer = [];

/**
 * Restores the server variables changed by the test.
 *
 * @return void
 */
    protected function tearDown(): void {
        foreach ($this->_savedServer as $name => $value) {
            if ($value === null) {
                unset($_SERVER[$name]);
                putenv($name);
            } else {
                $_SERVER[$name] = $value;
            }
        }
        $this->_savedServer = [];
        parent::tearDown();
    }

/**
 * From a Cloudflare address, the header is the visitor (IPv4 and IPv6 edges).
 *
 * @return void
 */
    public function testHeaderIsUsedWhenRemoteAddressIsCloudflare(): void {
        $this->assertSame('198.51.100.7', ClientIp::resolve('173.245.48.10', '198.51.100.7', true, self::RANGES));
        $this->assertSame('198.51.100.7', ClientIp::resolve('104.23.255.255', '198.51.100.7', true, self::RANGES));
        $this->assertSame('2001:db8::5', ClientIp::resolve('2400:cb00:2049:1::a29f:1', '2001:db8::5', true, self::RANGES));
        $this->assertSame('198.51.100.7', ClientIp::resolve('2a06:98c7:ffff::1', '198.51.100.7', true, self::RANGES));
    }

/**
 * From any other address, the header is ignored: REMOTE_ADDR is the visitor.
 *
 * @return void
 */
    public function testHeaderIsIgnoredWhenRemoteAddressIsNotCloudflare(): void {
        $this->assertSame('203.0.113.9', ClientIp::resolve('203.0.113.9', '198.51.100.7', true, self::RANGES));
        $this->assertSame('173.245.64.1', ClientIp::resolve('173.245.64.1', '198.51.100.7', true, self::RANGES));
        $this->assertSame('104.24.0.1', ClientIp::resolve('104.24.0.1', '198.51.100.7', true, self::RANGES));
        $this->assertSame('127.0.0.1', ClientIp::resolve('127.0.0.1', '198.51.100.7', true, self::RANGES));
        $this->assertSame('2a06:98d0::1', ClientIp::resolve('2a06:98d0::1', '198.51.100.7', true, self::RANGES));
    }

/**
 * With trusting switched off, even Cloudflare's header is ignored.
 *
 * @return void
 */
    public function testHeaderIsIgnoredWhenTrustIsOff(): void {
        $this->assertSame('173.245.48.10', ClientIp::resolve('173.245.48.10', '198.51.100.7', false, self::RANGES));
    }

/**
 * A missing or malformed header falls back to REMOTE_ADDR.
 *
 * @return void
 */
    public function testInvalidHeaderFallsBackToRemoteAddress(): void {
        $this->assertSame('173.245.48.10', ClientIp::resolve('173.245.48.10', '', true, self::RANGES));
        $this->assertSame('173.245.48.10', ClientIp::resolve('173.245.48.10', 'not-an-ip', true, self::RANGES));
        $this->assertSame('173.245.48.10', ClientIp::resolve('173.245.48.10', '198.51.100.7, 10.0.0.1', true, self::RANGES));
    }

/**
 * CIDR matching edges: prefix boundaries, mixed families, bad input.
 *
 * @return void
 */
    public function testInRange(): void {
        $this->assertTrue(ClientIp::inRange('173.245.63.255', '173.245.48.0/20'));
        $this->assertFalse(ClientIp::inRange('173.245.64.0', '173.245.48.0/20'));
        $this->assertTrue(ClientIp::inRange('10.1.2.3', '0.0.0.0/0'));
        $this->assertTrue(ClientIp::inRange('10.1.2.3', '10.1.2.3'));
        $this->assertFalse(ClientIp::inRange('2400:cb00::1', '173.245.48.0/20'));
        $this->assertFalse(ClientIp::inRange('garbage', '173.245.48.0/20'));
        $this->assertFalse(ClientIp::inRange('10.1.2.3', '10.0.0.0/33'));
    }

/**
 * current() ignores the Client-IP, ClientAddress and X-Forwarded-For headers.
 *
 * @return void
 */
    public function testCurrentIgnoresClientHeaders(): void {
        $this->_setServer('REMOTE_ADDR', '203.0.113.9');
        $this->_setServer('HTTP_CLIENT_IP', '198.51.100.1');
        $this->_setServer('HTTP_CLIENTADDRESS', '198.51.100.2');
        $this->_setServer('HTTP_X_FORWARDED_FOR', '198.51.100.3');

        $this->assertSame('203.0.113.9', ClientIp::current());
    }

/**
 * Sentinel of CONTORNO-NATAPHP-7: Nata's Request::clientIp() still returns the
 * Client-IP and ClientAddress headers sent by the client. When this test fails,
 * the core is fixed: replace App\Core\Http\ClientIp with $request->clientIp()
 * (checking how the core then handles Cloudflare) and remove this test.
 *
 * @return void
 */
    public function testNataClientIpStillTrustsClientHeaders(): void {
        $this->_setServer('REMOTE_ADDR', '203.0.113.9');
        $this->_setServer('HTTP_CLIENT_IP', '198.51.100.1');
        $request = (new ReflectionClass(Request::class))->newInstanceWithoutConstructor();
        $this->assertSame('198.51.100.1', $request->clientIp(), 'Client-IP no longer trusted: the core is fixed.');

        $this->_setServer('HTTP_CLIENTADDRESS', '198.51.100.2');
        $this->assertSame('198.51.100.2', $request->clientIp(), 'ClientAddress no longer trusted: the core is fixed.');
    }

/**
 * Sets a server variable for this test only.
 *
 * @param string $name Variable.
 * @param string $value Value.
 * @return void
 */
    private function _setServer(string $name, string $value): void {
        if (!array_key_exists($name, $this->_savedServer)) {
            $this->_savedServer[$name] = $_SERVER[$name] ?? null;
        }
        $_SERVER[$name] = $value;
    }

}
