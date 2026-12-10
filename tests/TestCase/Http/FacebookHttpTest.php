<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Command\App as ConsoleCommand;
use App\Command\ScheduledRun;
use App\Core\Auth\Actor;
use App\Core\Auth\Roles;
use App\Core\Auth\Secrets;
use App\Core\Social\FacebookPage;
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeImmutable;
use DateTimeZone;
use Nata\Console\Arguments;
use Nata\Console\Io;
use Nata\Console\Output;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\Fixture\FakeFacebookClient;
use TestCase\HttpTestCase;

/**
 * The freguesia's Facebook page through real requests, with the fake client
 * (nothing reaches Facebook): connecting it (the state of the login, one page
 * or the choice among several, the token kept encrypted), the news marked
 * "Publicar também no Facebook" posted once when they are out (at the save,
 * or by scheduled_run when scheduled), a refused token (the page marked, the
 * error on the news item, "Tentar de novo"), and disconnecting it.
 */
class FacebookHttpTest extends HttpTestCase {

/**
 * Password of the test accounts.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'facebook.localhost';

/**
 * Field names of the news form.
 *
 * @var string
 */
    private const FORM = 'news_item__main';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the news, an administrator of the junta, an executivo and a
 * staff account; no request written down.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('facebook', ['name' => 'Freguesia de Teste do Facebook', 'domain' => self::HOST]);
        $this->setFeatures($this->_tenant, ['news' => true, 'activity' => true]);
        $this->_account('admin@exemplo.pt', Roles::JUNTA_ADMIN);
        $this->_account('executivo@exemplo.pt', Roles::EXECUTIVO);
        $this->_account('funcionario@exemplo.pt', Roles::STAFF);
        $this->_resetRequests();
    }

/**
 * Only the administrator of the junta; without a Meta app, 404 and no menu
 * entry.
 *
 * @return void
 */
    public function testAccess(): void {
        $this->_login('funcionario@exemplo.pt');
        $this->get(self::HOST, '/gestao/facebook');
        $this->assertSame(403, $this->statusCode());

        $this->_login('admin@exemplo.pt');
        $this->get(self::HOST, '/gestao/facebook');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Ligar a página do Facebook', $this->body());
        $this->assertStringContainsString('https://' . self::HOST . '/gestao/facebook/retorno', $this->body(), 'The address to put in the Meta app.');
        $this->assertStringContainsString('href="/gestao/facebook"', $this->body(), 'In the menu.');

        $this->configureServer(['Facebook.appId' => '']);
        $this->get(self::HOST, '/gestao/facebook');
        $this->assertSame(404, $this->statusCode());
        $this->get(self::HOST, '/gestao');
        $this->assertStringNotContainsString('href="/gestao/facebook"', $this->body());
    }

/**
 * Connecting: to the dialog of Facebook with the state, back with another
 * state (refused) or cancelled, then with one page (connected at once, the
 * token encrypted, in the audit log) and with several (the choice).
 *
 * @return void
 */
    public function testConnect(): void {
        $this->_login('admin@exemplo.pt');

        $state = $this->_startLogin();
        $this->get(self::HOST, '/gestao/facebook/retorno?code=abc&state=outro');
        $this->assertSame(303, $this->statusCode());
        $this->get(self::HOST, '/gestao/facebook');
        $this->assertStringContainsString('A ligação ao Facebook não foi concluída.', $this->body());
        $this->assertSame([], $this->_requests(), 'With another state, nothing is asked to Facebook.');

        $state = $this->_startLogin();
        $this->get(self::HOST, '/gestao/facebook/retorno?error=access_denied&state=' . $state);
        $this->get(self::HOST, '/gestao/facebook');
        $this->assertStringContainsString('A ligação ao Facebook foi cancelada.', $this->body());

        // One page: connected.
        $state = $this->_startLogin();
        $this->get(self::HOST, '/gestao/facebook/retorno?code=abc&state=' . $state);
        $this->assertSame('/gestao/facebook', parse_url((string)$this->location(), PHP_URL_PATH));
        $this->get(self::HOST, '/gestao/facebook');
        $this->assertStringContainsString('Página «Junta de Freguesia de Vale Exemplo» ligada.', $this->body());
        $this->assertStringContainsString('Desligar a página', $this->body());
        $page = $this->_page();
        $this->assertSame('1001', $page->page_id);
        $this->assertNotSame(FakeFacebookClient::PAGE['access_token'], $page->access_token, 'The token is kept encrypted.');
        $this->assertSame(FakeFacebookClient::PAGE['access_token'], Secrets::decrypt((string)$page->access_token));
        $paths = array_column($this->_requests(), 'path');
        $this->assertSame(['/oauth/access_token', '/oauth/access_token', '/me/accounts'], $paths);
        $this->assertSame('long-user-token', $this->_requests()[2]['token'], 'The pages are read with the long-lived token.');
        $this->assertSame(1, $this->_auditCount('tenant.facebook_connected'));

        // Several pages (one without the right to post): the choice.
        $this->configureServer(['FakeFacebook.pages' => [
            ['id' => '2001', 'name' => 'Página A', 'access_token' => 'token-a', 'tasks' => ['CREATE_CONTENT']],
            ['id' => '2002', 'name' => 'Página B', 'access_token' => 'token-b', 'tasks' => ['CREATE_CONTENT', 'MODERATE']],
            ['id' => '2003', 'name' => 'Página só de análise', 'access_token' => 'token-c', 'tasks' => ['ANALYZE']],
        ]]);
        $state = $this->_startLogin();
        $this->get(self::HOST, '/gestao/facebook/retorno?code=abc&state=' . $state);
        $this->get(self::HOST, '/gestao/facebook');
        $this->assertStringContainsString('Escolha a página da freguesia', $this->body());
        $this->assertStringContainsString('Página B', $this->body());
        $this->assertStringNotContainsString('Página só de análise', $this->body());
        $this->assertStringNotContainsString('token-b', $this->body(), 'The tokens never reach the page.');
        $this->assertSame('1001', $this->_page()->page_id, 'Nothing changes until the choice.');

        $this->post(self::HOST, '/gestao/facebook/escolher', ['page_id' => '2003']);
        $this->assertSame('1001', $this->_page()->page_id, 'Only one of the pages offered.');
        $this->post(self::HOST, '/gestao/facebook/escolher', ['page_id' => '2002']);
        $this->assertSame('2002', $this->_page()->page_id);
        $this->assertSame('token-b', Secrets::decrypt((string)$this->_page()->access_token));
        $this->get(self::HOST, '/gestao/facebook');
        $this->assertStringNotContainsString('Escolha a página da freguesia', $this->body());
    }

/**
 * A news item marked is posted once, when it is published (the summary and
 * the address); not a draft, a private one nor an unmarked one; the box is
 * only for who publishes, with a page connected.
 *
 * @return void
 */
    public function testPublishOnSave(): void {
        $this->_login('executivo@exemplo.pt');
        $this->get(self::HOST, '/gestao/noticias/nova');
        $this->assertStringNotContainsString('Publicar também no Facebook', $this->body(), 'Without a page, no box.');

        $this->_connectPage();
        $this->_login('funcionario@exemplo.pt');
        $this->get(self::HOST, '/gestao/noticias/nova');
        $this->assertStringNotContainsString('Publicar também no Facebook', $this->body(), 'Staff does not publish.');

        $this->_login('executivo@exemplo.pt');
        $this->get(self::HOST, '/gestao/noticias/nova');
        $this->assertStringContainsString('Publicar também no Facebook', $this->body());
        $this->assertStringContainsString('Na página «Junta de Freguesia de Vale Exemplo»', $this->body());

        // A draft: marked, not posted.
        $this->post(self::HOST, '/gestao/noticias/nova?acao=rascunho', [self::FORM => ['title' => 'Feira anual', 'summary' => 'A feira volta ao largo.', 'body' => '<p>Texto.</p>', 'when' => 'now', 'visibility' => 'public', 'facebook_share' => '1']]);
        $item = $this->_news('Feira anual');
        $this->assertSame(1, (int)$item->facebook_share);
        $this->assertSame([], $this->_posts());

        // Published: posted.
        $this->post(self::HOST, '/gestao/noticias/' . $item->id . '/editar?acao=publicar', [self::FORM => ['title' => 'Feira anual', 'summary' => 'A feira volta ao largo.', 'body' => '<p>Texto.</p>', 'when' => 'now', 'visibility' => 'public', 'facebook_share' => '1']]);
        $this->get(self::HOST, '/gestao/noticias/' . $item->id . '/editar');
        $this->assertStringContainsString('Notícia publicada. Também foi publicada no Facebook.', $this->body());
        $this->assertStringContainsString('Publicada no Facebook a ', $this->body());
        $posts = $this->_posts();
        $this->assertCount(1, $posts);
        $this->assertSame('/1001/feed', $posts[0]['path']);
        $this->assertSame('A feira volta ao largo.', $posts[0]['parameters']['message']);
        $this->assertSame('https://' . self::HOST . '/noticias/feira-anual', $posts[0]['parameters']['link']);
        $this->assertSame(FakeFacebookClient::PAGE['access_token'], $posts[0]['token']);
        $this->assertSame(hash_hmac('sha256', FakeFacebookClient::PAGE['access_token'], 'test-app-secret'), $posts[0]['parameters']['appsecret_proof']);
        $item = $this->_news('Feira anual');
        $this->assertNotEmpty($item->facebook_post_id);
        $this->assertNotNull($item->facebook_posted_at);

        // Saved again (and unmarked): never posted twice, the mark stays.
        $this->post(self::HOST, '/gestao/noticias/' . $item->id . '/editar?acao=publicar', [self::FORM => ['title' => 'Feira anual', 'summary' => 'Outro resumo.', 'body' => '<p>Texto.</p>', 'when' => 'now', 'visibility' => 'public']]);
        $this->assertCount(1, $this->_posts());
        $this->assertSame(1, (int)$this->_news('Feira anual')->facebook_share);

        // Private, or not marked: not posted.
        $this->post(self::HOST, '/gestao/noticias/nova?acao=publicar', [self::FORM => ['title' => 'Só com a ligação', 'body' => '<p>Texto.</p>', 'when' => 'now', 'visibility' => 'private', 'facebook_share' => '1']]);
        $this->post(self::HOST, '/gestao/noticias/nova?acao=publicar', [self::FORM => ['title' => 'Sem Facebook', 'body' => '<p>Texto.</p>', 'when' => 'now', 'visibility' => 'public']]);
        $this->assertCount(1, $this->_posts());
    }

/**
 * A scheduled news item is posted by scheduled_run when its time comes; an
 * old one (the page was disconnected) waits for the editor.
 *
 * @return void
 */
    public function testScheduledNewsPostedByTheJob(): void {
        $this->_connectPage();
        $this->withTenant($this->_tenant, function (): void {
            $table = TableRegistry::get('News.NewsItems');
            $table->save(['title' => 'Agendada', 'slug' => 'agendada', 'status' => 'published', 'published_at' => gmdate('Y-m-d H:i:s', time() + 3600), 'facebook_share' => 1]);
            $table->save(['title' => 'Chegou a hora', 'slug' => 'chegou-a-hora', 'status' => 'published', 'published_at' => gmdate('Y-m-d H:i:s', time() - 60), 'facebook_share' => 1]);
            $table->save(['title' => 'Antiga', 'slug' => 'antiga', 'status' => 'published', 'published_at' => gmdate('Y-m-d H:i:s', time() - 3 * 86400), 'facebook_share' => 1]);
        });

        $output = $this->_runScheduled();
        $this->assertStringContainsString('facebook: news.facebook, 1 de 1 publicadas no Facebook', $output);
        $posts = $this->_posts();
        $this->assertCount(1, $posts);
        $this->assertSame('https://' . self::HOST . '/noticias/chegou-a-hora', $posts[0]['parameters']['link']);
        $this->assertSame('Chegou a hora', $posts[0]['parameters']['message'], 'Without a summary, the title.');

        $this->assertSame('', trim($this->_runScheduled()), 'Nothing more to do: nothing said.');
        $this->assertCount(1, $this->_posts());

        // The old one, from the editor.
        $this->_login('executivo@exemplo.pt');
        $old = $this->_news('Antiga');
        $this->get(self::HOST, '/gestao/noticias/' . $old->id . '/editar');
        $this->assertStringContainsString('Publicar agora no Facebook', $this->body());
        $this->post(self::HOST, '/gestao/noticias/' . $old->id . '/facebook', ['news_item__action' => ['confirm' => 1]]);
        $this->assertCount(2, $this->_posts());
        $this->assertNotEmpty($this->_news('Antiga')->facebook_post_id);
    }

/**
 * A refused token: the news item keeps the error, the page is marked (the
 * notice on the management home and on the page), nothing more is posted
 * until it is connected again; then "Tentar de novo" posts it.
 *
 * @return void
 */
    public function testInvalidTokenAndRetry(): void {
        $this->_connectPage();
        $this->configureServer(['FakeFacebook.error' => ['Error validating access token: The session has been invalidated.', 190]]);
        $this->_login('executivo@exemplo.pt');
        $this->post(self::HOST, '/gestao/noticias/nova?acao=publicar', [self::FORM => ['title' => 'Obras na rua', 'body' => '<p>Texto.</p>', 'when' => 'now', 'visibility' => 'public', 'facebook_share' => '1']]);
        $this->assertSame(303, $this->statusCode(), 'A failure never stops the save.');
        $item = $this->_news('Obras na rua');
        $this->assertNull($item->facebook_post_id);
        $this->assertStringContainsString('session has been invalidated', (string)$item->facebook_error);
        $this->assertNotNull($this->_page()->invalid_at);

        $this->get(self::HOST, '/gestao/noticias/' . $item->id . '/editar');
        $this->assertStringContainsString('Não foi publicada no Facebook: veja o motivo em «Publicar».', $this->body());
        $this->assertStringContainsString('Não foi publicada no Facebook: Error validating access token', $this->body());
        $this->assertStringNotContainsString('Tentar de novo', $this->body(), 'Not before the page is connected again.');
        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('A ligação ao Facebook deixou de funcionar', $this->body());

        // Connected again: "Tentar de novo".
        $this->configureServer(['FakeFacebook.error' => null]);
        $this->_connectPage();
        $this->assertNull($this->_page()->invalid_at);
        $this->_login('executivo@exemplo.pt');
        $this->get(self::HOST, '/gestao/noticias/' . $item->id . '/editar');
        $this->assertStringContainsString('Tentar de novo', $this->body());
        $this->post(self::HOST, '/gestao/noticias/' . $item->id . '/facebook', ['news_item__action' => ['confirm' => 1]]);
        $item = $this->_news('Obras na rua');
        $this->assertNotEmpty($item->facebook_post_id);
        $this->assertNull($item->facebook_error);
        $this->get(self::HOST, '/gestao');
        $this->assertStringNotContainsString('A ligação ao Facebook deixou de funcionar', $this->body());
    }

/**
 * The work of the junta: posted once at the save when it is on the site (the
 * title and the first paragraph, the address of the entry); not a hidden one;
 * one of a later day by scheduled_run when its day comes; a failure stays on
 * the entry, with "Tentar de novo". Only for who publishes.
 *
 * @return void
 */
    public function testActivityPosted(): void {
        $this->_connectPage();
        $this->_login('funcionario@exemplo.pt');
        $this->get(self::HOST, '/gestao/atividade/novo');
        $this->assertStringNotContainsString('Publicar também no Facebook', $this->body(), 'Staff does not publish.');
        $this->post(self::HOST, '/gestao/atividade/novo', ['activity_entry__main' => $this->_activityFields('Pelo funcionário', '-1 day')]);
        $this->assertSame(0, (int)$this->_activity('Pelo funcionário')->facebook_share, 'Staff cannot mark it.');

        $this->_login('executivo@exemplo.pt');
        $this->get(self::HOST, '/gestao/atividade/novo');
        $this->assertStringContainsString('Publicar também no Facebook', $this->body());
        $this->assertStringContainsString('Na página «Junta de Freguesia de Vale Exemplo», quando o trabalho estiver no site.', $this->body());

        // On the site: posted at the save.
        $this->post(self::HOST, '/gestao/atividade/novo', ['activity_entry__main' => $this->_activityFields('Limpeza do ribeiro', '-1 day')]);
        $this->assertSame(303, $this->statusCode());
        $entry = $this->_activity('Limpeza do ribeiro');
        $posts = $this->_posts();
        $this->assertCount(1, $posts);
        $this->assertSame("Limpeza do ribeiro\n\nO que foi feito.", $posts[0]['parameters']['message']);
        $this->assertSame('https://' . self::HOST . '/atividade/' . $entry->id, $posts[0]['parameters']['link']);
        $this->assertNotEmpty($entry->facebook_post_id);
        $this->get(self::HOST, '/gestao/atividade');
        $this->assertStringContainsString('Trabalho guardado. Também foi publicado no Facebook.', $this->body());
        $this->get(self::HOST, '/gestao/atividade/' . $entry->id . '/editar');
        $this->assertStringContainsString('Publicado no Facebook a ', $this->body());

        // Saved again: never twice.
        $this->post(self::HOST, '/gestao/atividade/' . $entry->id . '/editar', ['activity_entry__main' => $this->_activityFields('Limpeza do ribeiro', '-1 day', ['facebook_share' => '0'])]);
        $this->assertCount(1, $this->_posts());
        $this->assertSame(1, (int)$this->_activity('Limpeza do ribeiro')->facebook_share);

        // Hidden, or of a later day: not yet.
        $hidden = $this->_activityFields('Rascunho', '-1 day');
        unset($hidden['published']);
        $this->post(self::HOST, '/gestao/atividade/novo', ['activity_entry__main' => $hidden]);
        $this->post(self::HOST, '/gestao/atividade/novo', ['activity_entry__main' => $this->_activityFields('Amanhã', '+1 day')]);
        $this->assertCount(1, $this->_posts());
        $this->assertSame('', trim($this->_runScheduled()), 'Its day has not come.');

        // Its day came: the job posts it.
        $this->withTenant($this->_tenant, function (): void {
            TableRegistry::get('Activity.ActivityEntries')->updateAll(['done_on' => gmdate('Y-m-d', time() - 86400)], ['title' => 'Amanhã']);
        });
        $this->assertStringContainsString('activity.facebook, 1 de 1 trabalhos publicados no Facebook', $this->_runScheduled());
        $this->assertCount(2, $this->_posts());

        // A failure stays on the entry; "Tentar de novo" posts it.
        $this->configureServer(['FakeFacebook.error' => ['Temporary failure.', 2]]);
        $this->post(self::HOST, '/gestao/atividade/novo', ['activity_entry__main' => $this->_activityFields('Poda das árvores', '-2 days')]);
        $this->assertSame(303, $this->statusCode(), 'A failure never stops the save.');
        $failed = $this->_activity('Poda das árvores');
        $this->assertStringContainsString('Temporary failure.', (string)$failed->facebook_error);
        $this->get(self::HOST, '/gestao/atividade/' . $failed->id . '/editar');
        $this->assertStringContainsString('Não foi publicado no Facebook: Temporary failure.', $this->body());
        $this->assertStringContainsString('Tentar de novo', $this->body());
        $this->configureServer(['FakeFacebook.error' => null]);
        $this->post(self::HOST, '/gestao/atividade/' . $failed->id . '/facebook', []);
        $this->assertSame(303, $this->statusCode());
        $failed = $this->_activity('Poda das árvores');
        $this->assertNotEmpty($failed->facebook_post_id);
        $this->assertNull($failed->facebook_error);
        $this->assertCount(4, $this->_posts(), 'The failed attempt and the retry.');
        $this->get(self::HOST, '/gestao/atividade/' . $failed->id . '/editar');
        $this->assertStringContainsString('Trabalho publicado no Facebook.', $this->body());

        // Staff cannot use the button.
        $this->_login('funcionario@exemplo.pt');
        $draft = $this->_activity('Rascunho');
        $this->post(self::HOST, '/gestao/atividade/' . $draft->id . '/facebook', []);
        $this->assertNull($this->_activity('Rascunho')->facebook_post_id);
    }

/**
 * Disconnecting: the page goes (audited), the box goes from the editor.
 *
 * @return void
 */
    public function testDisconnect(): void {
        $this->_connectPage();
        $this->_login('admin@exemplo.pt');
        $this->post(self::HOST, '/gestao/facebook/desligar', []);
        $this->assertSame(303, $this->statusCode());
        $this->assertNull($this->withTenant($this->_tenant, fn () => FacebookPage::current()));
        $this->assertSame(1, $this->_auditCount('tenant.facebook_disconnected'));
        $this->get(self::HOST, '/gestao/noticias/nova');
        $this->assertStringNotContainsString('Publicar também no Facebook', $this->body());
    }

/**
 * Starts the login of Facebook and returns its state.
 *
 * @return string
 */
    private function _startLogin(): string {
        $this->get(self::HOST, '/gestao/facebook/ligar');
        $this->assertSame(302, $this->statusCode());
        $location = (string)$this->location();
        $this->assertStringStartsWith('https://www.facebook.com/', $location);
        parse_str((string)parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('https://' . self::HOST . '/gestao/facebook/retorno', $query['redirect_uri']);
        $this->assertSame('test-app', $query['client_id']);

        return (string)$query['state'];
    }

/**
 * Connects the page of the fake client (as the administrator of the junta).
 *
 * @return void
 */
    private function _connectPage(): void {
        $this->_login('admin@exemplo.pt');
        $state = $this->_startLogin();
        $this->get(self::HOST, '/gestao/facebook/retorno?code=abc&state=' . $state);
        $this->assertNotNull($this->_page());
    }

/**
 * The connected page.
 *
 * @return \Nata\ORM\Entity|null
 */
    private function _page(): ?Entity {
        return $this->withTenant($this->_tenant, fn () => FacebookPage::current());
    }

/**
 * A news item of the test tenant by title.
 *
 * @param string $title Title.
 * @return \Nata\ORM\Entity
 */
    private function _news(string $title): Entity {
        $item = $this->withTenant($this->_tenant, fn () => TableRegistry::get('News.NewsItems')->find()->andWhere(['NewsItems.title' => $title])->first());
        $this->assertNotNull($item, $title);

        return $item;
    }

/**
 * A piece of work of the test tenant by title.
 *
 * @param string $title Title.
 * @return \Nata\ORM\Entity
 */
    private function _activity(string $title): Entity {
        $entry = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Activity.ActivityEntries')->find()->andWhere(['ActivityEntries.title' => $title])->first());
        $this->assertNotNull($entry, $title);

        return $entry;
    }

/**
 * Fields of the activity form, marked "Publicar também no Facebook".
 *
 * @param string $title Title.
 * @param string $day Relative day (Lisbon time).
 * @param array $overrides Other values.
 * @return array
 */
    private function _activityFields(string $title, string $day, array $overrides = []): array {
        return $overrides + [
            'title' => $title,
            'category' => 'works',
            'done_on' => (new DateTimeImmutable($day, new DateTimeZone('Europe/Lisbon')))->format('Y-m-d'),
            'place' => 'Rua Nova',
            'body' => "O que foi feito.\n\nE para quê.",
            'published' => ['1'],
            'facebook_share' => '1',
            'image_alt' => '',
            'image_decorative' => '0',
            'image_focus' => '50-50',
        ];
    }

/**
 * Runs scheduled_run (in this process, with the fake client).
 *
 * @return string Its output.
 */
    private function _runScheduled(): string {
        $out = new Output('php://memory');
        $err = new Output('php://memory');
        $exitCode = (new ScheduledRun())->execute(new Arguments([], [], []), new Io($out, $err));
        $this->assertSame(0, $exitCode, $this->_read($err));

        return $this->_read($out);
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

/**
 * File of the requests of the fake client (the server's and this process's).
 *
 * @return string
 */
    private static function _requestsFile(): string {
        return self::serverTmp() . 'facebook-requests.log';
    }

/**
 * Forgets the requests.
 *
 * @return void
 */
    private function _resetRequests(): void {
        if (is_file(self::_requestsFile())) {
            unlink(self::_requestsFile());
        }
        $this->configureServer(['FakeFacebook.log' => self::_requestsFile()]);
        Configure::write('FakeFacebook.log', self::_requestsFile());
    }

/**
 * The requests made to the fake client.
 *
 * @return array<int, array{method: string, path: string, parameters: array, token: string|null}>
 */
    private function _requests(): array {
        return FakeFacebookClient::requests();
    }

/**
 * The posts made.
 *
 * @return array<int, array{method: string, path: string, parameters: array, token: string|null}>
 */
    private function _posts(): array {
        return array_values(array_filter($this->_requests(), fn (array $request): bool => $request['method'] === 'POST'));
    }

/**
 * Entries of an action in the audit log of the test tenant.
 *
 * @param string $action Action.
 * @return int
 */
    private function _auditCount(string $action): int {
        return TableRegistry::get('Audit.AuditLog')->find()->where(['AuditLog.action' => $action, 'AuditLog.tenant_id' => (int)$this->_tenant->id])->count();
    }

/**
 * Logs in with an account of the test tenant.
 *
 * @param string $email Email.
 * @return void
 */
    private function _login(string $email): void {
        $this->_cookies = [];
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => $email, 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode(), 'Login of ' . $email);
    }

/**
 * Creates an account with a role.
 *
 * @param string $email Email.
 * @param string $role Role.
 * @return \Nata\ORM\Entity
 */
    private function _account(string $email, string $role): Entity {
        return $this->withTenant($this->_tenant, function () use ($email, $role) {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => $email,
                'name' => 'Conta ' . $email,
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, $role, Actor::console(new ConsoleCommand()));

            return $account;
        });
    }

}
