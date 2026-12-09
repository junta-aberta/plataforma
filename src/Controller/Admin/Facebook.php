<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin;

use App\Core\Audit\AuditLogger;
use App\Core\Auth\Actor;
use App\Core\Auth\Secrets;
use App\Core\Social\FacebookClient;
use App\Core\Social\FacebookException;
use App\Core\Social\FacebookPage;
use App\Core\Tenancy\TenantContext;
use Nata\Log\Log;
use NotFoundException;
use Throwable;

/**
 * The freguesia's Facebook page (/gestao/facebook), for its junta admin: the
 * login of Facebook (a redirect to Meta's dialog and back to /retorno, checked
 * by a state kept in the session), the choice of the page when the person
 * manages several, and disconnecting it. Only with a Meta app in the
 * installation (Facebook.appId); the news are then posted on the page from the
 * server (FacebookPage::publish()).
 */
class Facebook extends App {

/**
 * Session key of the state of the login.
 *
 * @var string
 */
    public const STATE_KEY = 'Facebook.state';

/**
 * Session key of the pages to choose from (encrypted: they carry the tokens).
 *
 * @var string
 */
    public const PAGES_KEY = 'Facebook.pages';

/**
 * Only the junta admin, and only with a Meta app.
 *
 * @return mixed
 * @throws \NotFoundException Without a Meta app.
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        if ($this->getAuthUser() !== null) {
            $this->_requireJuntaAdmin();
            if (!FacebookClient::isConfigured()) {
                throw new NotFoundException('Página não encontrada.');
            }
        }

        return $result;
    }

/**
 * The connected page, or the button to connect one; the pages to choose from.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Facebook');
        $this->set([
            'flash' => $this->_takeFlash(),
            'page' => FacebookPage::current(),
            'choices' => array_map(fn (array $page): array => ['id' => $page['id'], 'name' => $page['name']], $this->_pendingPages()),
            'redirect_uri' => $this->_redirectUri(),
        ]);
    }

/**
 * To the login dialog of Facebook.
 *
 * @return \Nata\Http\Response
 */
    public function connect() {
        $state = bin2hex(random_bytes(16));
        $this->request->getSession()->write(self::STATE_KEY, $state);
        $this->request->getSession()->delete(self::PAGES_KEY);
        $this->redirect(FacebookClient::create()->dialogUrl($this->_redirectUri(), $state), 302, false);

        return $this->response;
    }

/**
 * Back from Facebook: the pages of the person; one is connected at once,
 * several are offered to choose from.
 *
 * @return \Nata\Http\Response
 */
    public function callback() {
        $session = $this->request->getSession();
        $expected = (string)$session->read(self::STATE_KEY);
        $session->delete(self::STATE_KEY);
        $state = (string)$this->request->query('state');
        if ($expected === '' || !hash_equals($expected, $state)) {
            $this->_putFlash('A ligação ao Facebook não foi concluída. Tente de novo.');

            return $this->_redirectTo('/gestao/facebook');
        }
        $code = (string)$this->request->query('code');
        if ($code === '') {
            $this->_putFlash('A ligação ao Facebook foi cancelada.');

            return $this->_redirectTo('/gestao/facebook');
        }

        try {
            $client = FacebookClient::create();
            $pages = $client->pages($client->userToken($code, $this->_redirectUri()));
        } catch (FacebookException $exception) {
            Log::write('warning', 'Facebook: login refused: ' . $exception->getMessage());
            $this->_putFlash('O Facebook recusou a ligação: ' . $exception->getMessage());

            return $this->_redirectTo('/gestao/facebook');
        }
        if ($pages === []) {
            $this->_putFlash('A sua conta do Facebook não gere nenhuma página onde possa publicar. Entre com a conta que administra a página da freguesia.');

            return $this->_redirectTo('/gestao/facebook');
        }
        if (count($pages) === 1) {
            $this->_connect($pages[0]);

            return $this->_redirectTo('/gestao/facebook');
        }
        $session->write(self::PAGES_KEY, Secrets::encrypt((string)json_encode($pages)));
        $this->_putFlash('Escolha a página da freguesia.');

        return $this->_redirectTo('/gestao/facebook');
    }

/**
 * The page chosen among those of the person (POST).
 *
 * @return \Nata\Http\Response
 */
    public function choose() {
        $this->request->allowMethod(['post']);
        $chosen = (string)$this->request->data('page_id');
        foreach ($this->_pendingPages() as $page) {
            if ($page['id'] === $chosen) {
                $this->request->getSession()->delete(self::PAGES_KEY);
                $this->_connect($page);

                return $this->_redirectTo('/gestao/facebook');
            }
        }
        $this->_putFlash('Escolha uma das páginas.');

        return $this->_redirectTo('/gestao/facebook');
    }

/**
 * Disconnects the page (POST).
 *
 * @return \Nata\Http\Response
 */
    public function disconnect() {
        $this->request->allowMethod(['post']);
        $page = FacebookPage::current();
        if ($page !== null && FacebookPage::disconnect()) {
            AuditLogger::event('tenant.facebook_disconnected', Actor::user($this->getAuthUser()), TenantContext::id(), 'Facebook page disconnected', [
                'page_id' => (string)$page->page_id,
            ]);
            $this->_putFlash('A página do Facebook foi desligada. As notícias deixam de ser publicadas lá.');
        }

        return $this->_redirectTo('/gestao/facebook');
    }

/**
 * Connects a page and records it.
 *
 * @param array{id: string, name: string, access_token: string} $page Page.
 * @return void
 */
    private function _connect(array $page): void {
        $user = $this->getAuthUser();
        FacebookPage::connect($page, $user !== null ? (int)$user->id : null);
        AuditLogger::event('tenant.facebook_connected', Actor::user($user), TenantContext::id(), 'Facebook page connected', [
            'page_id' => $page['id'],
            'page_name' => $page['name'],
        ]);
        $this->_putFlash('Página «' . $page['name'] . '» ligada. Ao publicar uma notícia, pode escolher «Publicar também no Facebook».');
    }

/**
 * The pages waiting to be chosen (from the session).
 *
 * @return array<int, array{id: string, name: string, access_token: string}>
 */
    private function _pendingPages(): array {
        $stored = $this->request->getSession()->read(self::PAGES_KEY);
        if (!is_string($stored) || $stored === '') {
            return [];
        }
        try {
            $pages = json_decode(Secrets::decrypt($stored), true);
        } catch (Throwable) {
            return [];
        }

        return is_array($pages) ? $pages : [];
    }

/**
 * Where Facebook sends the person back: this freguesia's address (it must be
 * in the Meta app's "Valid OAuth Redirect URIs"): always https and the
 * freguesia's domain, never the Host header of the request.
 *
 * @return string
 */
    private function _redirectUri(): string {
        return 'https://' . TenantContext::current()->domain . '/gestao/facebook/retorno';
    }

}
