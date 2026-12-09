<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Social;

use Nata\Core\Configure;

/**
 * The calls to the Graph API of Meta (Facebook.*), from the server: the
 * address of the login dialog, the exchange of its code for a token of the
 * person, the pages that person manages (each with its own token) and a post
 * on a page. Every call with a token carries the appsecret_proof. A refusal
 * throws FacebookException with Meta's code (190: the token is no longer
 * valid).
 */
class FacebookClient {

/**
 * Permissions asked in the login dialog: list the pages, post on them.
 *
 * @var array<int, string>
 */
    public const SCOPES = ['pages_show_list', 'pages_manage_posts', 'pages_read_engagement'];

/**
 * The client of the installation (Facebook.clientClass: the tests use a fake one).
 *
 * @return static
 */
    public static function create(): self {
        $class = (string)(Configure::read('Facebook.clientClass') ?: self::class);

        return new $class();
    }

/**
 * Whether the installation has a Meta app.
 *
 * @return bool
 */
    public static function isConfigured(): bool {
        return (string)Configure::read('Facebook.appId') !== '' && (string)Configure::read('Facebook.appSecret') !== '';
    }

/**
 * Address of the login dialog of Facebook.
 *
 * @param string $redirectUri Where Facebook sends the person back (/gestao/facebook/retorno).
 * @param string $state Value checked on the way back.
 * @return string
 */
    public function dialogUrl(string $redirectUri, string $state): string {
        return Configure::read('Facebook.dialogUrl') . '/' . Configure::read('Facebook.graphVersion') . '/dialog/oauth?' . http_build_query([
            'client_id' => Configure::read('Facebook.appId'),
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'scope' => implode(',', self::SCOPES),
            'response_type' => 'code',
        ]);
    }

/**
 * The long-lived token of the person, from the code of the dialog.
 *
 * @param string $code Code.
 * @param string $redirectUri The same address given to the dialog.
 * @return string
 * @throws \App\Core\Social\FacebookException
 */
    public function userToken(string $code, string $redirectUri): string {
        $short = $this->_request('GET', '/oauth/access_token', [
            'client_id' => Configure::read('Facebook.appId'),
            'client_secret' => Configure::read('Facebook.appSecret'),
            'redirect_uri' => $redirectUri,
            'code' => $code,
        ]);
        $long = $this->_request('GET', '/oauth/access_token', [
            'grant_type' => 'fb_exchange_token',
            'client_id' => Configure::read('Facebook.appId'),
            'client_secret' => Configure::read('Facebook.appSecret'),
            'fb_exchange_token' => (string)($short['access_token'] ?? ''),
        ]);
        if (!is_string($long['access_token'] ?? null) || $long['access_token'] === '') {
            throw new FacebookException('O Facebook não devolveu o acesso.');
        }

        return $long['access_token'];
    }

/**
 * The pages the person manages and can post on, each with its token (a page
 * token from a long-lived token of the person does not expire).
 *
 * @param string $userToken Token of the person.
 * @return array<int, array{id: string, name: string, access_token: string}>
 * @throws \App\Core\Social\FacebookException
 */
    public function pages(string $userToken): array {
        $answer = $this->_request('GET', '/me/accounts', ['fields' => 'id,name,access_token,tasks', 'limit' => 100], $userToken);
        $pages = [];
        foreach ((array)($answer['data'] ?? []) as $page) {
            $tasks = (array)($page['tasks'] ?? ['CREATE_CONTENT']);
            if (!isset($page['id'], $page['name'], $page['access_token']) || !in_array('CREATE_CONTENT', $tasks, true)) {
                continue;
            }
            $pages[] = ['id' => (string)$page['id'], 'name' => (string)$page['name'], 'access_token' => (string)$page['access_token']];
        }

        return $pages;
    }

/**
 * A post on a page: the text and the link (Facebook builds the card from the
 * page's Open Graph tags).
 *
 * @param string $pageId Page.
 * @param string $pageToken Token of the page.
 * @param string $message Text.
 * @param string $link Address.
 * @return string Id of the post.
 * @throws \App\Core\Social\FacebookException
 */
    public function publish(string $pageId, string $pageToken, string $message, string $link): string {
        $answer = $this->_request('POST', '/' . rawurlencode($pageId) . '/feed', ['message' => $message, 'link' => $link], $pageToken);
        if (!is_string($answer['id'] ?? null) || $answer['id'] === '') {
            throw new FacebookException('O Facebook não devolveu a publicação.');
        }

        return $answer['id'];
    }

/**
 * A call to the Graph API.
 *
 * @param string $method GET or POST.
 * @param string $path Path after the version (/me/accounts).
 * @param array $parameters Parameters.
 * @param string|null $token Access token (with its appsecret_proof).
 * @return array The answer.
 * @throws \App\Core\Social\FacebookException
 */
    protected function _request(string $method, string $path, array $parameters, ?string $token = null): array {
        if ($token !== null) {
            $parameters['access_token'] = $token;
            $parameters['appsecret_proof'] = hash_hmac('sha256', $token, (string)Configure::read('Facebook.appSecret'));
        }

        return $this->_send($method, $path, $parameters);
    }

/**
 * Sends a call to the Graph API (the tests replace it).
 *
 * @param string $method GET or POST.
 * @param string $path Path after the version.
 * @param array $parameters Parameters, with the token.
 * @return array The answer.
 * @throws \App\Core\Social\FacebookException
 */
    protected function _send(string $method, string $path, array $parameters): array {
        $url = Configure::read('Facebook.graphUrl') . '/' . Configure::read('Facebook.graphVersion') . $path;
        $timeout = (int)Configure::read('Facebook.timeout');
        $curl = curl_init($method === 'GET' ? $url . '?' . http_build_query($parameters) : $url);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_USERAGENT => 'JuntaAberta',
        ];
        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = http_build_query($parameters);
        }
        curl_setopt_array($curl, $options);
        $body = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if (!is_string($body)) {
            throw new FacebookException('O Facebook não respondeu (' . $curlError . ').');
        }
        $answer = json_decode($body, true);
        if (!is_array($answer)) {
            throw new FacebookException('Resposta inesperada do Facebook (HTTP ' . $status . ').');
        }
        if (isset($answer['error']) || $status < 200 || $status >= 300) {
            $error = (array)($answer['error'] ?? []);
            throw new FacebookException((string)($error['message'] ?? 'HTTP ' . $status), (int)($error['code'] ?? 0));
        }

        return $answer;
    }

}
