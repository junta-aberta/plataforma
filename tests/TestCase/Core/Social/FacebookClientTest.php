<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Social;

use App\Core\Social\FacebookClient;
use App\Core\Social\FacebookException;
use Nata\Core\Configure;
use PHPUnit\Framework\TestCase;
use TestCase\Fixture\FakeFacebookClient;

/**
 * The client of the Graph API without the network (the fake client of
 * tests/bootstrap.php): the address of the login dialog, the configuration,
 * the token exchange, the pages where the person can post and the errors.
 */
class FacebookClientTest extends TestCase {

/**
 * Configuration before the test.
 *
 * @var array
 */
    private array $_facebook = [];

/**
 * No request written down; the configuration kept.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_facebook = (array)Configure::read('Facebook');
        Configure::write('FakeFacebook', ['log' => TMP . 'facebook-client-test.log']);
        FakeFacebookClient::reset();
    }

/**
 * The configuration back.
 *
 * @return void
 */
    protected function tearDown(): void {
        FakeFacebookClient::reset();
        Configure::write('Facebook', $this->_facebook);
        Configure::delete('FakeFacebook');
        parent::tearDown();
    }

/**
 * Without an id or a secret, no Facebook; the fake client is the one of the
 * tests.
 *
 * @return void
 */
    public function testConfiguration(): void {
        $this->assertTrue(FacebookClient::isConfigured());
        $this->assertInstanceOf(FakeFacebookClient::class, FacebookClient::create());
        Configure::write('Facebook.appSecret', '');
        $this->assertFalse(FacebookClient::isConfigured());
    }

/**
 * The dialog asks only for what posting needs, with the state and the
 * address back.
 *
 * @return void
 */
    public function testDialogUrl(): void {
        $url = FacebookClient::create()->dialogUrl('https://vale.example/gestao/facebook/retorno', 'abc123');
        $this->assertStringStartsWith('https://www.facebook.com/' . Configure::read('Facebook.graphVersion') . '/dialog/oauth?', $url);
        parse_str((string)parse_url($url, PHP_URL_QUERY), $query);
        $this->assertSame(['client_id' => 'test-app', 'redirect_uri' => 'https://vale.example/gestao/facebook/retorno', 'state' => 'abc123', 'scope' => 'pages_show_list,pages_manage_posts,pages_read_engagement', 'response_type' => 'code'], $query);
    }

/**
 * The code becomes a long-lived token (two exchanges, with the secret of the
 * app); the pages are only those where the person creates content.
 *
 * @return void
 */
    public function testTokenAndPages(): void {
        $client = FacebookClient::create();
        $this->assertSame('long-user-token', $client->userToken('code-1', 'https://vale.example/gestao/facebook/retorno'));
        $requests = FakeFacebookClient::requests();
        $this->assertSame('code-1', $requests[0]['parameters']['code']);
        $this->assertSame('test-app-secret', $requests[0]['parameters']['client_secret']);
        $this->assertSame('fb_exchange_token', $requests[1]['parameters']['grant_type']);
        $this->assertSame('short-user-token', $requests[1]['parameters']['fb_exchange_token']);

        Configure::write('FakeFacebook.pages', [
            ['id' => '1', 'name' => 'Publica', 'access_token' => 't1', 'tasks' => ['CREATE_CONTENT']],
            ['id' => '2', 'name' => 'Só modera', 'access_token' => 't2', 'tasks' => ['MODERATE']],
            ['id' => '3', 'name' => 'Sem token', 'tasks' => ['CREATE_CONTENT']],
        ]);
        $this->assertSame([['id' => '1', 'name' => 'Publica', 'access_token' => 't1']], $client->pages('long-user-token'));
    }

/**
 * An error of the Graph API keeps its code: 190 is an invalid token.
 *
 * @return void
 */
    public function testErrors(): void {
        Configure::write('FakeFacebook.error', ['Error validating access token', 190]);
        try {
            FacebookClient::create()->publish('1', 'token', 'Texto', 'https://vale.example/noticias/x');
            $this->fail('No exception.');
        } catch (FacebookException $exception) {
            $this->assertTrue($exception->isInvalidToken());
            $this->assertSame('Error validating access token', $exception->getMessage());
        }

        Configure::write('FakeFacebook.error', ['(#200) Permissions error', 200]);
        try {
            FacebookClient::create()->publish('1', 'token', 'Texto', 'https://vale.example/noticias/x');
            $this->fail('No exception.');
        } catch (FacebookException $exception) {
            $this->assertFalse($exception->isInvalidToken());
        }
    }

}
