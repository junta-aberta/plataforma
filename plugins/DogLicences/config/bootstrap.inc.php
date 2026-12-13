<?php
/**
 * DogLicences module (the register of the dog licences): bootstrap.
 *
 * The entry in the management menu, the settings, the licence created when a
 * request of the ready-made service «Licença de canídeo» is concluded, the
 * reminder before a licence expires, the licences to record in SIAC on the
 * dashboard, what is kept and the privacy policy.
 *
 * @license EUPL-1.2
 */

use App\Core\Admin\Attention;
use App\Core\Content\Outcomes;
use App\Core\Notify\Notifications;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Retention\RetentionJobs;
use App\Core\Scheduler\ScheduledJobs;
use DogLicences\Service\Licences;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    Configure::write('Features.adminUrls.dog_licences', '/gestao/licencas-caes');
    Configure::write('Features.adminGroups.dog_licences', 'services');

    Configure::write('DogLicences', [
        // «A caducar» in the list, and the reminder: this many days before the end.
        'expiringDays' => 30,
        'reminderDays' => 30,
        // The reminders go out between these local hours.
        'reminderHours' => [8, 21],
        // The licences are deleted this many years after they ended
        // (to confirm with the junta's archive rules).
        'keepYears' => 2,
    ]);

/**
 * A concluded request of the ready-made service «Licença de canídeo» creates
 * its licence (Services publishes it; this module never reads its tables).
 */
    Outcomes::listen('services.dog_licence.done', 'dog_licences.create', 'dog_licences', function (array $data): void {
        (new Licences())->createFromOutcome($data);
    });

    Notifications::register(Licences::REMINDER);
    ScheduledJobs::register('dog_licences.reminders', 'dog_licences', function (): ?string {
        $sent = (new Licences())->remind();

        return $sent === 0 ? null : sprintf('%d lembretes de licenças de canídeos enviados', $sent);
    });
    RetentionJobs::register('dog_licences.expired', fn (): int => (new Licences())->purge());

/**
 * The licences still to record in SIAC, on the management dashboard.
 */
    Attention::register('dog_licences.siac', 'dog_licences', 9, function (): ?array {
        $licences = TableRegistry::get('DogLicences.DogLicences')->find('toRecord')->toArray();
        if ($licences === []) {
            return null;
        }
        $items = [];
        foreach (array_slice($licences, 0, 5) as $licence) {
            $items[] = [
                'title' => sprintf('%s · %s', $licence->code(), (string)$licence->dog_name),
                'url' => '/gestao/licencas-caes/' . (int)$licence->id,
                'meta' => (string)$licence->name,
            ];
        }

        return [
            'title' => count($licences) === 1 ? '1 licença de canídeo por averbar no SIAC' : sprintf('%d licenças de canídeos por averbar no SIAC', count($licences)),
            'icon' => 'document',
            'url' => '/gestao/licencas-caes?estado=por-averbar',
            'link' => 'Ver as que estão por averbar',
            'items' => $items,
        ];
    });

    PrivacyNotices::register('dog_licences', 'dog_licences', 96, fn (): array => [
        'title' => 'Licenças de canídeos',
        'data' => 'O nome, o email e o telefone do titular, e o nome, o número do transponder, a raça e a categoria do cão, com o seguro de um cão perigoso e a isenção da taxa.',
        'purpose' => 'Emitir e renovar a licença do cão, averbá-la no SIAC e lembrar o titular antes de a licença caducar.',
        'basis' => 'Obrigação legal (Decreto-Lei n.º 82/2019, artigo 27.º; artigo 6.º, n.º 1, alínea c), do RGPD).',
        'retention' => sprintf('Até %d anos depois de a licença caducar.', (int)Configure::read('DogLicences.keepYears')),
    ]);
