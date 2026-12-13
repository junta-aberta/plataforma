<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Command\App as ConsoleCommand;
use App\Core\Auth\Actor;
use App\Core\Auth\Roles;
use App\Core\Calendar\BusinessDays;
use App\Core\Hours\OpeningHours;
use App\Core\Inbox\Inbox;
use App\Core\Inbox\Model\Table\InboxEvents;
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * The home of the management area through real requests: «Criar» in the top
 * bar with what the account uses most first; «Precisa da sua atenção» in
 * groups, with the actions that depend on who has each thing (the user's own:
 * «Responder»; someone else's: «Lembrar {nome}», once a day, and
 * «Reatribuir»; nobody's: «Atribuir a mim», back to the dashboard); «Na
 * junta», «No site agora» and «Esta semana».
 */
class DashboardHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'painel.localhost';

/**
 * Password of every test account.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Accounts of the test: email => entity.
 *
 * @var array<string, \Nata\ORM\Entity>
 */
    private array $_accounts = [];

/**
 * Tenant with contact, news, notices, events, documents, the gallery and the
 * pharmacies; a staff member (Rui) and a junta admin (Maria).
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('painel', ['email' => 'geral@painel.example']);
        $this->setFeatures($this->_tenant, ['requests' => true, 'news' => true, 'notices' => true, 'events' => true, 'documents' => true, 'gallery' => true, 'pharmacies' => true]);
        $this->withTenant($this->_tenant, function () {
            $actor = Actor::console(new ConsoleCommand());
            foreach ([
                'rui@painel.example' => ['Rui Fictício', Roles::STAFF],
                'maria@painel.example' => ['Maria Exemplo', Roles::JUNTA_ADMIN],
            ] as $email => [$name, $role]) {
                $account = TableRegistry::get('Auth.Users')->save([
                    'email' => $email,
                    'name' => $name,
                    'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                    'active' => 1,
                ]);
                Roles::assign((int)$account->id, $role, $actor);
                $this->_accounts[$email] = $account;
            }
        });
    }

/**
 * «Criar» is in the top bar of every page, in groups; the page the account
 * opened most in the last days comes first, alone, «a que mais usa».
 *
 * @return void
 */
    public function testCreateMenuPutsTheMostUsedFirst(): void {
        $this->_login('maria@painel.example');
        $this->get(self::HOST, '/gestao/documentos');
        $body = $this->body();
        $this->assertStringContainsString('data-admin-create', $body, 'In the top bar of every page.');
        $this->assertMatchesRegularExpression('#>Conteúdos</p>.*?href="/gestao/noticias/nova".*?href="/gestao/avisos/novo".*?href="/gestao/agenda/novo".*?href="/gestao/documentos/novo".*?href="/gestao/galeria/novo"#s', $body);
        $this->assertStringNotContainsString('a que mais usa', $body, 'Nothing used yet.');
        $this->assertStringNotContainsString('href="/gestao/paginas/nova"', $body, 'A page is created once, not every week.');

        $this->get(self::HOST, '/gestao/agenda/novo');
        $this->get(self::HOST, '/gestao/agenda/novo');
        $this->get(self::HOST, '/gestao/noticias/nova');
        $this->get(self::HOST, '/gestao');
        $this->assertMatchesRegularExpression('#<a href="/gestao/agenda/novo" class="admin-create-item is-top">Novo evento <span class="admin-create-note">a que mais usa</span></a>#', $this->body());
        $this->assertSame(1, substr_count($this->body(), 'class="admin-create-item is-top"') / 2, 'Once in the top bar and once for the phone.');

        // Each account has its own.
        $this->_login('rui@painel.example');
        $this->get(self::HOST, '/gestao');
        $this->assertStringNotContainsString('a que mais usa', $this->body());
    }

/**
 * The requests late or due by tomorrow, with the actions of whoever looks:
 * nobody's, «Atribuir a mim» (back to the dashboard); someone else's,
 * «Lembrar Rui» (an email, noted in the history, once a day) and
 * «Reatribuir»; the user's own, «Responder» as the main button.
 *
 * @return void
 */
    public function testRequestsWithTheActionsOfWhoeverLooks(): void {
        $late = $this->_inboxRequest(9001, 'Buraco na Rua Principal', '-3 days');
        $due = $this->_inboxRequest(9002, 'Iluminação da Travessa do Moinho', '+0 days');
        $this->_inboxRequest(9003, 'Pedido sem pressa', '+10 days');

        $this->_login('maria@painel.example');
        $this->get(self::HOST, '/gestao');
        $body = $this->body();
        $this->assertStringContainsString('1 atrasado e 1 vence até amanhã.', $body);
        $this->assertMatchesRegularExpression('#is-late">.*?Atrasado.*?Buraco na Rua Principal.*?Atrasado 3 dias#s', $body);
        $this->assertMatchesRegularExpression('#is-due">.*?Vence hoje ou amanhã.*?Iluminação da Travessa do Moinho.*?Vence hoje#s', $body);
        $this->assertStringNotContainsString('Pedido sem pressa', $body);
        $this->assertStringContainsString('O outro pedido está dentro do prazo.', $body);
        $this->assertStringContainsString('action="/gestao/pedidos/' . $late->id . '/atribuir-a-mim"', $body);

        // Taken by Maria: back to the dashboard, now «Responder».
        $this->post(self::HOST, '/gestao/pedidos/' . $late->id . '/atribuir-a-mim', ['voltar' => 'painel']);
        $this->assertSame(303, $this->statusCode());
        $this->assertStringEndsWith('/gestao', (string)$this->location());
        $this->get(self::HOST, '/gestao');
        $this->assertMatchesRegularExpression('#Buraco na Rua Principal.*?Você.*?<a href="[^"]+" class="button button-small">Responder#s', $this->body());

        // Rui's: «Lembrar Rui» and «Reatribuir».
        $this->withTenant($this->_tenant, fn () => TableRegistry::get('Inbox.InboxItems')->updateAll(['assignee_id' => (int)$this->_accounts['rui@painel.example']->id], ['id' => (int)$due->id]));
        $this->get(self::HOST, '/gestao');
        $this->assertMatchesRegularExpression('#Iluminação da Travessa do Moinho.*?Rui Fictício.*?action="/gestao/pedidos/' . $due->id . '/lembrar".*?Lembrar Rui.*?Reatribuir#s', $this->body());

        $this->post(self::HOST, '/gestao/pedidos/' . $due->id . '/lembrar', ['voltar' => 'painel']);
        $this->assertSame(303, $this->statusCode());
        $emails = array_values(array_filter($this->sentEmails(), fn (array $email): bool => $email['to'] === 'rui@painel.example'));
        $this->assertCount(1, $emails);
        $this->assertStringStartsWith('Lembrete: o pedido «Iluminação da Travessa do Moinho»', $emails[0]['subject']);
        $this->assertStringContainsString('Maria Exemplo pede-lhe que veja', $emails[0]['body']);
        $history = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Inbox.InboxEvents')->find()->where(['InboxEvents.inbox_item_id' => (int)$due->id, 'InboxEvents.kind' => InboxEvents::ACTION])->toArray());
        $this->assertSame(['Lembrete enviado a Rui Fictício.'], array_map(fn ($event) => (string)$event->body, $history));
        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('Lembrete enviado a Rui Fictício.', $this->body());

        // Once a day.
        $this->post(self::HOST, '/gestao/pedidos/' . $due->id . '/lembrar', ['voltar' => 'painel']);
        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('Rui já recebeu um lembrete hoje.', $this->body());
        $this->assertCount(1, array_filter($this->sentEmails(), fn (array $email): bool => $email['to'] === 'rui@painel.example'));

        // Only by POST.
        $this->get(self::HOST, '/gestao/pedidos/' . $due->id . '/lembrar');
        $this->assertSame(405, $this->statusCode());
    }

/**
 * The rows of the modules in their groups, with the counts; nothing to do:
 * «Está tudo em dia.».
 *
 * @return void
 */
    public function testModulesInTheirGroups(): void {
        $this->_login('maria@painel.example');
        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('Está tudo em dia.', $this->body());
        $this->assertStringContainsString('Nada atrasado nem a vencer, e nada por aprovar.', $this->body());

        $this->withTenant($this->_tenant, function () {
            TableRegistry::get('News.NewsItems')->save(['title' => 'Novo horário do cemitério', 'slug' => 'novo-horario', 'body' => '<p>Texto.</p>', 'status' => 'pending', 'author_id' => (int)$this->_accounts['rui@painel.example']->id]);
            TableRegistry::get('Notices.Notices')->save(['title' => 'Corte de água na Rua Principal', 'body' => 'Texto.', 'ends_at' => gmdate('Y-m-d H:i:s', strtotime('+2 days'))]);
        });
        $this->get(self::HOST, '/gestao');
        $body = $this->body();
        $this->assertStringContainsString('2 para aprovar ou rever.', $body);
        $this->assertMatchesRegularExpression('#is-review">.*?Para aprovar ou rever.*?>2<.*?Notícia para rever.*?Novo horário do cemitério.*?Rui Fictício.*?class="button button-small">Rever#s', $body, 'Maria publishes: «Rever» is hers.');
        $this->assertMatchesRegularExpression('#Aviso a sair do site.*?Corte de água na Rua Principal.*?Prolongar#s', $body);

        // Rui does not publish: «Ver», not a main button.
        $this->_login('rui@painel.example');
        $this->get(self::HOST, '/gestao');
        $this->assertMatchesRegularExpression('#Novo horário do cemitério.*?class="button button-small button-secondary">Ver#s', $this->body());
    }

/**
 * The side column: today and the next business day with the hours and the
 * events; the notices in force; the pharmacy rota without shifts; the week
 * compared with the one before, in words.
 *
 * @return void
 */
    public function testSideColumn(): void {
        $zone = OpeningHours::zone();
        $this->withTenant($this->_tenant, function () use ($zone) {
            $today = new DateTimeImmutable(BusinessDays::today() . ' 18:00', $zone);
            TableRegistry::get('Events.Events')->save(['title' => 'Concerto de Natal', 'starts_at' => $today->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'), 'location' => 'Igreja matriz']);
            TableRegistry::get('Notices.Notices')->save(['title' => 'Feira de Natal', 'body' => 'Texto.']);
        });
        $this->_inboxRequest(9004, 'Recebido esta semana', '+10 days');

        $this->_login('maria@painel.example');
        $this->get(self::HOST, '/gestao');
        $body = $this->body();
        $this->assertMatchesRegularExpression('#Na junta</h2>.*?Hoje.*?18h00.*?Evento · Concerto de Natal.*?Igreja matriz#s', $body);
        $this->assertMatchesRegularExpression('#No site agora</h2>.*?Avisos ativos.*?1 aviso#s', $body);
        $this->assertMatchesRegularExpression('#Escala das farmácias.*?Sem turnos.*?acrescentar a escala#s', $body);
        $this->assertMatchesRegularExpression('#<dt>Pedidos recebidos</dt>\s*<dd><strong class="admin-week-value">1</strong><span class="text-s-regular admin-muted">mais 1</span>#', $body);
        $this->assertMatchesRegularExpression('#<dt>Pedidos fechados</dt>\s*<dd><strong class="admin-week-value">0</strong><span class="text-s-regular admin-muted">o mesmo que na semana anterior</span>#', $body);
    }

/**
 * An open contact request in the inbox, with a deadline.
 *
 * @param int $sourceId Id of the (absent) row of the module.
 * @param string $title Title.
 * @param string $due Deadline relative to today («-3 days»).
 * @return \Nata\ORM\Entity
 */
    private function _inboxRequest(int $sourceId, string $title, string $due): Entity {
        return $this->withTenant($this->_tenant, function () use ($sourceId, $title, $due) {
            $item = Inbox::open('requests', $sourceId, ['reference' => 'C-' . $sourceId, 'title' => $title, 'name' => 'Ana Fictícia', 'email' => 'ana@exemplo.test']);
            TableRegistry::get('Inbox.InboxItems')->updateAll(['due_on' => (new DateTimeImmutable(BusinessDays::today()))->modify($due)->format('Y-m-d')], ['id' => (int)$item->id]);

            return TableRegistry::get('Inbox.InboxItems')->find()->where(['InboxItems.id' => (int)$item->id])->first();
        });
    }

/**
 * Logs in.
 *
 * @param string $email Email.
 * @return void
 */
    private function _login(string $email): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => $email, 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode());
    }

}
