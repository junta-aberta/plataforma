<?php
/**
 * Allotments module (community gardens): bootstrap.
 *
 * The entry of the public menu and the path of the management area, the limits
 * and deadlines of the applications, the inbox type, the retention of the
 * unconfirmed applications, the search and the privacy notice.
 *
 * @license EUPL-1.2
 */

use App\Core\Home\HomeLinks;
use App\Core\Inbox\InboxTypes;
use App\Core\Navigation\PublicMenu;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Retention\RetentionJobs;
use App\Core\Search\SearchProviders;
use Allotments\Model\Table\AllotmentApplications;
use Allotments\Service\GardenApplications;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('services', 'allotments', 50, 'Hortas comunitárias', '/hortas');
    Configure::write('Features.adminUrls.allotments', '/gestao/hortas');
    Configure::write('Features.adminGroups.allotments', 'services');

    // «Encontre também» on the home page, only while a garden takes applications.
    HomeLinks::register('allotments', 'allotments', 70, function (): array {
        $open = TableRegistry::get('Allotments.AllotmentGardens')->find('published')
            ->andWhere(['AllotmentGardens.applications_open' => 1])
            ->count();

        return $open === 0 ? [] : [['label' => 'Candidaturas às hortas', 'description' => 'Há talhões nas hortas comunitárias: candidate-se ou entre na lista de espera.', 'url' => '/hortas']];
    });

    Configure::write('Allotments', [
        // Days an application waits for the resident's confirmation before it
        // is deleted (retention_purge command, daily cron).
        'unconfirmedDays' => 7,
        // Business days to look at a new application (deadline in the inbox;
        // the application then waits in the list until a plot is free).
        'responseDays' => 10,
        // Applications per IP.
        'limitPerIp' => ['count' => 10, 'seconds' => 3600],
    ]);

/**
 * The confirmed applications are followed up in the inbox (/gestao/pedidos),
 * each one on its page of the management area.
 */
    InboxTypes::register(AllotmentApplications::INBOX_TYPE, 'Hortas', 'hortas', 'allotments', fn (int $id): string => '/gestao/hortas/candidaturas/' . $id);

/**
 * Applications never confirmed are deleted after Allotments.unconfirmedDays.
 */
    RetentionJobs::register('allotments.unconfirmed', function (): int {
        $before = new DateTimeImmutable(sprintf('-%d days', (int)Configure::read('Allotments.unconfirmedDays')), new DateTimeZone('UTC'));

        return (new GardenApplications())->purgeUnconfirmed($before);
    });

/**
 * Search: the published gardens (name, place, description and rules).
 */
    SearchProviders::register('hortas', 'Hortas comunitárias', 'allotments', function (array $words, int $limit): array {
        $results = [];
        $gardens = TableRegistry::get('Allotments.AllotmentGardens')->find('published')
            ->andWhere(SearchProviders::conditions($words, ['AllotmentGardens.name', 'AllotmentGardens.address', 'AllotmentGardens.description', 'AllotmentGardens.rules']))
            ->limit($limit)->toArray();
        foreach ($gardens as $garden) {
            $results[] = ['title' => (string)$garden->name, 'url' => '/hortas', 'excerpt' => SearchProviders::excerpt($garden->description ?: $garden->address), 'date' => null];
        }

        return $results;
    });

/**
 * Privacy policy: what the applications to the gardens collect.
 */
    PrivacyNotices::register('allotments', 'allotments', 55, fn (): array => [
        'title' => 'Hortas comunitárias',
        'data' => 'Nome, email, telefone (opcional), morada e a mensagem da candidatura; o talhão atribuído e as datas da atribuição e da saída; as mensagens da junta e o histórico do tratamento (estado, quem o tratou e quando).',
        'purpose' => 'Gerir a lista de espera, atribuir os talhões e avisar quem os tem de assuntos da horta.',
        'basis' => 'Exercício de funções de interesse público da junta (artigo 6.º, n.º 1, alínea e), do RGPD).',
        'retention' => sprintf('Uma candidatura que não seja confirmada pelo link enviado por email é apagada ao fim de %d dias. As confirmadas são guardadas enquanto a pessoa estiver na lista ou tiver o talhão, e pelo prazo de arquivo a que a junta está obrigada.', (int)Configure::read('Allotments.unconfirmedDays')),
    ]);
