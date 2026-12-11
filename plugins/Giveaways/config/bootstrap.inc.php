<?php
/**
 * Giveaways module ("Dar e receber na freguesia"): bootstrap.
 *
 * The entry of the public menu, the personal page of the account, the path
 * of the management area, the limits, the retention of the old offers, the
 * search and the privacy notice.
 *
 * @license EUPL-1.2
 */

use App\Core\Account\AccountLinks;
use App\Core\Home\HomeLinks;
use App\Core\Navigation\PublicMenu;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Retention\RetentionJobs;
use App\Core\Search\SearchProviders;
use Giveaways\Service\Giveaways;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('freguesia', 'giveaways', 60, 'Dar e receber', '/dar-e-receber');

    // «Encontre também» on the home page.
    HomeLinks::register('giveaways', 'giveaways', 80, HomeLinks::page('Dar e receber', 'Objetos que os vizinhos oferecem, e onde pode oferecer os seus.', '/dar-e-receber'));
    AccountLinks::register('giveaways.mine', 'giveaways', 40, 'Os meus anúncios', 'Os objetos que oferece em «Dar e receber».', '/dar-e-receber/os-meus');
    Configure::write('Features.adminUrls.giveaways', '/gestao/dar-e-receber');
    Configure::write('Features.adminGroups.giveaways', 'services');

    Configure::write('Giveaways', [
        // Days an offer stays on the site (the giver can renew it).
        'days' => 30,
        // Days an offer that left the site (expired or given) is kept before
        // it is deleted with its photo (retention_purge command, daily cron).
        'keepDays' => 90,
        // Offers on the site at the same time, per account.
        'maxActivePerUser' => 10,
        // Messages to givers per account.
        'contactLimit' => ['count' => 20, 'seconds' => 86400],
        'maxPhotoBytes' => 8 * 1024 * 1024,
    ]);

/**
 * Offers out of the site for more than Giveaways.keepDays are deleted.
 */
    RetentionJobs::register('giveaways.old', fn (): int => (new Giveaways())->purgeOld());

/**
 * Search: the offers on the site.
 */
    SearchProviders::register('dar-e-receber', 'Dar e receber', 'giveaways', function (array $words, int $limit): array {
        $results = [];
        $items = TableRegistry::get('Giveaways.GiveawayItems')->find('published')
            ->andWhere(SearchProviders::conditions($words, ['GiveawayItems.title', 'GiveawayItems.description']))
            ->limit($limit)->toArray();
        foreach ($items as $item) {
            $results[] = ['title' => (string)$item->title, 'url' => '/dar-e-receber/' . $item->id, 'excerpt' => SearchProviders::excerpt($item->description), 'date' => $item->created];
        }

        return $results;
    });

/**
 * Privacy policy: what "Dar e receber" keeps.
 */
    PrivacyNotices::register('giveaways', 'giveaways', 60, fn (): array => [
        'title' => 'Dar e receber',
        'data' => 'Os anúncios (o objeto, a descrição, a fotografia e o local aproximado), ligados à conta de quem os põe. As mensagens de quem quer um objeto não ficam guardadas: seguem por email para quem o oferece, com o nome e o email de quem escreve.',
        'purpose' => 'Permitir que os fregueses ofereçam objetos uns aos outros, e que a junta retire os anúncios que não cumprem as regras.',
        'basis' => 'Consentimento de quem publica o anúncio e escreve a mensagem (artigo 6.º, n.º 1, alínea a), do RGPD); pode apagar os seus anúncios a qualquer momento.',
        'retention' => sprintf('Um anúncio sai do site ao fim de %d dias (renováveis) ou quando o objeto é dado, e é apagado, com a fotografia, %d dias depois.', (int)Configure::read('Giveaways.days'), (int)Configure::read('Giveaways.keepDays')),
    ]);
