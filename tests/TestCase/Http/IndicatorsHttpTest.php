<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * The public indicators through real requests: the figures of the inbox of
 * the last 12 months and of a year (received, resolved, the average times,
 * within the deadline, by type), the issues by category, only the types of the
 * enabled features, never a name or an email; a freguesia without requests;
 * the other freguesia's requests never counted; 404 with the feature off.
 */
class IndicatorsHttpTest extends HttpTestCase {

/**
 * Host of the freguesia with requests.
 *
 * @var string
 */
    private const HOST = 'indicadores.localhost';

/**
 * Host of the freguesia without requests.
 *
 * @var string
 */
    private const EMPTY_HOST = 'sem-pedidos.localhost';

/**
 * Freguesia with requests.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Freguesia without requests.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_emptyTenant;

/**
 * Ids of the issues: number => id.
 *
 * @var array<int, int>
 */
    private array $_issueIds = [];

/**
 * Two freguesias with the indicators, the contact and the issues; the
 * requests of the first one.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('indicadores', ['name' => 'Freguesia dos Indicadores', 'domain' => self::HOST]);
        $this->_emptyTenant = $this->createTenant('sem-pedidos', ['name' => 'Freguesia Sem Pedidos', 'domain' => self::EMPTY_HOST]);
        foreach ([$this->_tenant, $this->_emptyTenant] as $tenant) {
            $this->setFeatures($tenant, ['indicators' => true, 'requests' => true, 'issues' => true, 'services' => false]);
        }
        $this->withTenant($this->_tenant, function (): void {
            $staff = TableRegistry::get('Auth.Users')->save(['email' => 'funcionario@indicadores.example', 'name' => 'Funcionária', 'active' => 1]);
            // Contact: answered in half a day, done in 2 days, after the deadline.
            $this->_inboxItem('requests', 1, 'done', '-10 days', '-8 days', '-9 days', ['-9 days -12 hours' => ['message', (int)$staff->id]]);
            // Issues: roads done in 4 days within the deadline; roads still new;
            // lighting rejected in 1 day.
            $this->_issue(1, 'roads', '-20 days');
            $this->_inboxItem('issues', 1, 'done', '-20 days', '-16 days', '-15 days', ['-19 days' => ['status', (int)$staff->id]]);
            $this->_issue(2, 'roads', '-5 days');
            $this->_inboxItem('issues', 2, 'new', '-5 days', null, null, ['-5 days' => ['status', null]]);
            $this->_issue(3, 'lighting', '-3 days');
            $this->_inboxItem('issues', 3, 'rejected', '-3 days', '-2 days', null, ['-2 days' => ['status', (int)$staff->id]]);
            // Two years ago (another year), and a service (feature off).
            $this->_inboxItem('requests', 2, 'done', '-2 years', '-2 years +1 day', null, []);
            $this->_inboxItem('services', 1, 'new', '-1 day', null, null, []);
        });
    }

/**
 * The last 12 months: the figures, by type, the issues by category; no
 * personal data; the services (off) do not count.
 *
 * @return void
 */
    public function testLastTwelveMonths(): void {
        $this->get(self::HOST, '/indicadores');
        $this->assertSame(200, $this->statusCode());
        $body = $this->_text();
        $this->assertStringContainsString('Nos últimos 12 meses Pedidos recebidos 4 Resolvidos 2 1 em curso, 1 recusado', $body);
        $this->assertStringContainsString('Tempo médio até à primeira resposta menos de 1 dia', $body, '0,5, 1 and 1 days; the platform\'s change does not count.');
        $this->assertStringContainsString('Tempo médio até à conclusão 2,3 dias', $body, '2, 4 and 1 days.');
        $this->assertStringContainsString('Resolvidos dentro do prazo 50% 1 de 2 com prazo', $body);
        $this->assertStringContainsString('Contacto 1 1 0 0 2 dias', $body);
        $this->assertStringContainsString('Ocorrências 3 1 1 1 2,5 dias', $body);
        $this->assertStringNotContainsString('Serviços', $body, 'The feature is off.');
        $this->assertStringContainsString('Ocorrências por categoria Categoria Reportadas Resolvidas Pavimento, passeios e buracos 2 1 Iluminação pública 1 0', $body);
        $this->assertStringNotContainsString('Pessoa', $this->body(), 'Never who asked.');
        $this->assertStringNotContainsString('pessoa@exemplo.pt', $this->body());
        $this->assertStringContainsString('href="/indicadores"', $this->body(), 'In the menu.');
    }

/**
 * A year: only its requests; a year without requests is not offered and
 * falls back to the last 12 months.
 *
 * @return void
 */
    public function testYear(): void {
        $oldYear = (int)gmdate('Y', strtotime('-2 years'));
        $this->get(self::HOST, '/indicadores');
        $this->assertStringContainsString('href="/indicadores?ano=' . $oldYear . '"', $this->body());

        $this->get(self::HOST, '/indicadores?ano=' . $oldYear);
        $this->assertStringContainsString('Em ' . $oldYear . ' Pedidos recebidos 1 Resolvidos 1', $this->_text());
        $this->assertStringNotContainsString('Ocorrências por categoria', $this->_text());

        $this->get(self::HOST, '/indicadores?ano=1990');
        $this->assertStringContainsString('Nos últimos 12 meses Pedidos recebidos 4', $this->_text());
    }

/**
 * A freguesia without requests: says so, never the other freguesia's; with
 * the feature off, 404.
 *
 * @return void
 */
    public function testWithoutRequestsAndFeatureOff(): void {
        $this->get(self::EMPTY_HOST, '/indicadores');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Neste período não chegou nenhum pedido à junta pelo site.', $this->body());
        $this->assertStringNotContainsString('Pedidos recebidos', $this->body());
        $this->assertStringNotContainsString('Ocorrências por categoria', $this->body());
        $this->assertStringNotContainsString('?ano=', $this->body());

        $this->setFeatures($this->_emptyTenant, ['indicators' => false]);
        $this->get(self::EMPTY_HOST, '/indicadores');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * Text of the page's main content, without the tags and with the spaces
 * collapsed.
 *
 * @return string
 */
    private function _text(): string {
        $body = $this->body();
        $start = strpos($body, '<main');
        $main = $start === false ? $body : substr($body, $start);

        return trim((string)preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string)preg_replace('/<(\/?)(td|th|dd|dt|h2|caption|li|p|a)\b/', ' <$1$2', $main)))));
    }

/**
 * A confirmed issue.
 *
 * @param int $number Number.
 * @param string $category Category.
 * @param string $confirmed When it was confirmed (relative).
 * @return void
 */
    private function _issue(int $number, string $category, string $confirmed): void {
        $table = TableRegistry::get('Issues.Issues');
        $issue = $table->save([
            'number' => $number,
            'category' => $category,
            'description' => 'Descrição da ocorrência.',
            'address' => 'Rua Nova',
            'reporter_name' => 'Pessoa ' . $number,
            'reporter_email' => 'pessoa@exemplo.pt',
            'token_hash' => hash('sha256', 'token-' . $number),
            'confirmed_at' => gmdate('Y-m-d H:i:s', strtotime($confirmed)),
        ]);
        $this->_issueIds[$number] = (int)$issue->id;
    }

/**
 * A request of the inbox, with its history.
 *
 * @param string $type Type.
 * @param int $source Source id (for the issues, the number).
 * @param string $status Status.
 * @param string $created Received (relative).
 * @param string|null $closed Closed (relative).
 * @param string|null $due Deadline (relative day).
 * @param array<string, array{0: string, 1: int|null}> $events When (relative) => [kind, user id].
 * @return void
 */
    private function _inboxItem(string $type, int $source, string $status, string $created, ?string $closed, ?string $due, array $events): void {
        $items = TableRegistry::get('Inbox.InboxItems');
        $item = $items->save([
            'type' => $type,
            'source_id' => $type === 'issues' ? $this->_issueIds[$source] : $source,
            'reference' => 'Pedido n.º ' . $source,
            'title' => 'Pedido ' . $source,
            'status' => $status,
            'name' => 'Pessoa ' . $source,
            'email' => 'pessoa@exemplo.pt',
            'due_on' => $due === null ? null : gmdate('Y-m-d', strtotime($due)),
        ]);
        $items->updateAll([
            'created' => gmdate('Y-m-d H:i:s', strtotime($created)),
            'closed_at' => $closed === null ? null : gmdate('Y-m-d H:i:s', strtotime($closed)),
        ], ['id' => (int)$item->id]);
        $history = TableRegistry::get('Inbox.InboxEvents');
        foreach ($events as $when => [$kind, $userId]) {
            $event = $history->save(['inbox_item_id' => (int)$item->id, 'kind' => $kind, 'status' => $kind === 'status' ? $status : null, 'body' => $kind === 'message' ? 'Resposta.' : null, 'user_id' => $userId]);
            $history->updateAll(['created' => gmdate('Y-m-d H:i:s', strtotime($when))], ['id' => (int)$event->id]);
        }
    }

}
