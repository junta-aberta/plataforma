<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Http;

use Nata\Core\Configure;
use Nata\Http\Request;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * The visitor's IP with the installation's configuration (config/bootstrap.inc.php)
 * and NataPHP's Request::clientIp(): REMOTE_ADDR, or CF-Connecting-IP only for a
 * connection from Cloudflare's ranges when HTTP_TRUST_CF_CONNECTING_IP is on.
 */
class ClientIpTest extends TestCase {

/**
 * $_SERVER before the test.
 *
 * @var array
 */
    private array $_server = [];

/**
 * Http configuration before the test.
 *
 * @var mixed
 */
    private mixed $_http = null;

/**
 * Keeps $_SERVER and the Http configuration.
 *
 * @return void
 */
    protected function setUp(): void {
        $this->_server = $_SERVER;
        $this->_http = Configure::read('Http');
    }

/**
 * Restores them.
 *
 * @return void
 */
    protected function tearDown(): void {
        $_SERVER = $this->_server;
        Configure::write('Http', $this->_http);
    }

/**
 * Without Cloudflare: the headers a client sends never count.
 *
 * @return void
 */
    public function testWithoutCloudflareOnlyRemoteAddress(): void {
        Configure::write('Http.trustedProxies', []);
        $request = $this->_request('173.245.48.10', ['HTTP_CF_CONNECTING_IP' => '198.51.100.7', 'HTTP_CLIENT_IP' => '198.51.100.8', 'HTTP_X_FORWARDED_FOR' => '198.51.100.9']);

        $this->assertSame('173.245.48.10', $request->clientIp());
    }

/**
 * Behind Cloudflare: CF-Connecting-IP from Cloudflare's ranges (IPv4 and IPv6),
 * never from elsewhere.
 *
 * @return void
 */
    public function testBehindCloudflare(): void {
        $this->assertSame('CF-Connecting-IP', Configure::read('Http.clientIpHeader'));
        Configure::write('Http.trustedProxies', Configure::read('Http.cloudflareRanges'));

        $this->assertSame('198.51.100.7', $this->_request('173.245.48.10', ['HTTP_CF_CONNECTING_IP' => '198.51.100.7'])->clientIp());
        $this->assertSame('2001:db8::5', $this->_request('2400:cb00:2049:1::a29f:1', ['HTTP_CF_CONNECTING_IP' => '2001:db8::5'])->clientIp());
        $this->assertSame('203.0.113.9', $this->_request('203.0.113.9', ['HTTP_CF_CONNECTING_IP' => '198.51.100.7'])->clientIp());
        $this->assertSame('173.245.48.10', $this->_request('173.245.48.10', ['HTTP_CF_CONNECTING_IP' => 'não é um IP'])->clientIp());
    }

/**
 * A request with REMOTE_ADDR and some headers.
 *
 * @param string $remoteAddress REMOTE_ADDR.
 * @param array<string, string> $headers $_SERVER headers.
 * @return \Nata\Http\Request
 */
    private function _request(string $remoteAddress, array $headers): Request {
        foreach (['HTTP_CLIENT_IP', 'HTTP_CLIENTADDRESS', 'HTTP_X_FORWARDED_FOR', 'HTTP_CF_CONNECTING_IP'] as $name) {
            unset($_SERVER[$name]);
        }
        $_SERVER = ['REMOTE_ADDR' => $remoteAddress] + $headers + $_SERVER;

        return (new ReflectionClass(Request::class))->newInstanceWithoutConstructor();
    }

}
