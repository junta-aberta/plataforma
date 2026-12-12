<?php
/**
 * Markets module (fairs and markets): bootstrap.
 *
 * The entry of the public menu and the path of the management area, the limits
 * and deadlines of the vendors' applications, the inbox type, the retention of
 * the unconfirmed applications, the days of the markets in "Próximos dias na
 * freguesia", the search and the privacy notice.
 *
 * @license EUPL-1.2
 */

use App\Core\Calendar\BusinessDays;
use App\Core\Home\HomeLinks;
use App\Core\Home\UpcomingDays;
use App\Core\Inbox\InboxTypes;
use App\Core\Navigation\PublicMenu;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Retention\RetentionJobs;
use App\Core\Search\SearchProviders;
use Markets\Model\Table\MarketApplications;
use Markets\Service\VendorApplications;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('news', 'markets', 40, 'Feiras e mercados', '/feiras');
    Configure::write('Features.adminUrls.markets', '/gestao/feiras');
    Configure::write('Features.adminGroups.markets', 'services');

    // «Encontre também» on the home page, only while a market takes applications.
    HomeLinks::register('markets', 'markets', 72, function (): array {
        $today = BusinessDays::today();
        foreach (TableRegistry::get('Markets.Markets')->find('published')->toArray() as $market) {
            if ($market->acceptsApplications($today)) {
                return [['label' => 'Candidaturas às feiras', 'description' => 'As feiras e mercados da junta aceitam candidaturas de feirantes.', 'url' => '/feiras']];
            }
        }

        return [];
    });

    Configure::write('Markets', [
        // Days an application waits for the vendor's confirmation before it
        // is deleted (retention_purge command, daily cron).
        'unconfirmedDays' => 7,
        // Business days to decide an application (deadline in the inbox).
        'responseDays' => 15,
        // Applications per IP.
        'limitPerIp' => ['count' => 10, 'seconds' => 3600],
    ]);

/**
 * The confirmed applications are followed up in the inbox (/gestao/pedidos),
 * each one on its page of the management area.
 */
    InboxTypes::register(MarketApplications::INBOX_TYPE, 'Feiras', 'feiras', 'markets', fn (int $id): string => '/gestao/feiras/candidaturas/' . $id);

/**
 * Applications never confirmed are deleted after Markets.unconfirmedDays.
 */
    RetentionJobs::register('markets.unconfirmed', function (): int {
        $before = new DateTimeImmutable(sprintf('-%d days', (int)Configure::read('Markets.unconfirmedDays')), new DateTimeZone('UTC'));

        return (new VendorApplications())->purgeUnconfirmed($before);
    });

/**
 * The next days of the published markets.
 */
    UpcomingDays::register('markets', 'markets', function (int $limit): array {
        $markets = [];
        foreach (TableRegistry::get('Markets.Markets')->find('published')->toArray() as $market) {
            $markets[(int)$market->id] = $market;
        }
        if ($markets === []) {
            return [];
        }
        $items = [];
        foreach (TableRegistry::get('Markets.MarketDates')->find('upcoming', ['market_ids' => array_keys($markets)])->limit($limit)->toArray() as $date) {
            $market = $markets[(int)$date->market_id];
            $items[] = ['starts_at' => $date->starts_at, 'ends_at' => $date->ends_at, 'title' => (string)$market->name, 'url' => '/feiras/' . $market->slug, 'place' => $market->place, 'kind' => 'event'];
        }

        return $items;
    });

/**
 * Search: the published markets (name, summary, description and place).
 */
    SearchProviders::register('feiras', 'Feiras e mercados', 'markets', function (array $words, int $limit): array {
        $results = [];
        $markets = TableRegistry::get('Markets.Markets')->find('published')
            ->andWhere(SearchProviders::conditions($words, ['Markets.name', 'Markets.summary', 'Markets.description', 'Markets.place']))
            ->limit($limit)->toArray();
        foreach ($markets as $market) {
            $results[] = ['title' => (string)$market->name, 'url' => '/feiras/' . $market->slug, 'excerpt' => (string)$market->summary, 'date' => null];
        }

        return $results;
    });

/**
 * Privacy policy: what the vendors' applications collect.
 */
    PrivacyNotices::register('markets', 'markets', 50, fn (): array => [
        'title' => 'Candidaturas às feiras e mercados',
        'data' => 'Nome, nome comercial (opcional), email, telefone e NIF (opcionais), o que vende e a descrição; a banca atribuída, as mensagens da junta e o histórico do tratamento (estado, quem o tratou e quando).',
        'purpose' => 'Decidir a candidatura, atribuir a banca e avisar os feirantes de mudanças na feira.',
        'basis' => 'Exercício de funções de interesse público da junta (artigo 6.º, n.º 1, alínea e), do RGPD).',
        'retention' => sprintf('Uma candidatura que não seja confirmada pelo link enviado por email é apagada ao fim de %d dias. As confirmadas são guardadas enquanto a feira se realizar e pelo prazo de arquivo a que a junta está obrigada.', (int)Configure::read('Markets.unconfirmedDays')),
    ]);
