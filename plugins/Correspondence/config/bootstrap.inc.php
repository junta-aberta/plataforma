<?php
/**
 * Correspondence module (the register of what comes in and goes out of the
 * junta): bootstrap.
 *
 * The entry in the management menu and its shortcut, the limits, who may
 * open the documents, what is overdue on the dashboard and the privacy
 * policy.
 *
 * @license EUPL-1.2
 */

use App\Core\Admin\Attention;
use App\Core\Auth\Roles;
use App\Core\Calendar\BusinessDays;
use App\Core\Files\FilePolicy;
use App\Core\Privacy\PrivacyNotices;
use Correspondence\Model\Table\CorrespondenceEntries;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    Configure::write('Features.adminUrls.correspondence', '/gestao/correspondencia');
    Configure::write('Features.adminGroups.correspondence', 'services');
    Configure::write('Features.adminShortcuts.correspondence', ['label' => 'Registar correspondência', 'url' => '/gestao/correspondencia/nova']);

    Configure::write('Correspondence', [
        'maxFileBytes' => 20 * 1024 * 1024,
        // How many entries of the other direction the «reply to» list offers.
        'replyChoices' => 200,
        // The dashboard shows the incoming entries due within this many days.
        'dueNoticeDays' => 2,
    ]);

/**
 * The documents of the register: only the management accounts.
 */
    FilePolicy::register(CorrespondenceEntries::FILE_CATEGORY, function ($file, $request): bool {
        $userId = FilePolicy::userId($request);

        return $userId !== null && array_intersect(Roles::MANAGEMENT, Roles::forUser($userId)) !== [];
    });

/**
 * The incoming entries overdue or due soon, on the management dashboard.
 */
    Attention::register('correspondence.due', 'correspondence', 8, function (): ?array {
        $until = (new DateTimeImmutable(BusinessDays::today()))->modify(sprintf('+%d days', (int)Configure::read('Correspondence.dueNoticeDays')))->format('Y-m-d');
        $entries = TableRegistry::get('Correspondence.CorrespondenceEntries')->find('pending')
            ->andWhere(['CorrespondenceEntries.due_on IS NOT' => null, 'CorrespondenceEntries.due_on <=' => $until])
            ->toArray();
        if ($entries === []) {
            return null;
        }
        $today = BusinessDays::today();
        $items = [];
        foreach (array_slice($entries, 0, 5) as $entry) {
            $due = CorrespondenceEntries::ymd($entry->due_on);
            $items[] = [
                'title' => sprintf('%s · %s', $entry->code(), (string)$entry->subject),
                'url' => '/gestao/correspondencia/' . (int)$entry->id,
                'meta' => $due < $today ? 'Prazo passou' : ($due === $today ? 'Prazo hoje' : 'Prazo ' . (new DateTimeImmutable($due))->format('d/m')),
            ];
        }

        return [
            'title' => count($entries) === 1 ? '1 entrada de correspondência com prazo a terminar' : sprintf('%d entradas de correspondência com prazo a terminar', count($entries)),
            'icon' => 'document',
            'url' => '/gestao/correspondencia?estado=por-tratar',
            'link' => 'Ver as que estão por tratar',
            'items' => $items,
        ];
    });

    PrivacyNotices::register('correspondence', 'correspondence', 95, fn (): array => [
        'title' => 'Registo de correspondência',
        'data' => 'O nome e a referência de quem escreve à junta ou a quem a junta escreve, o assunto, um resumo e o documento.',
        'purpose' => 'Registar o que entra e sai da junta, encaminhá-lo e responder dentro do prazo.',
        'basis' => 'Exercício de funções de interesse público (artigo 6.º, n.º 1, alínea e), do RGPD).',
        'retention' => 'Segundo as regras de conservação de documentos de arquivo das autarquias locais.',
    ]);
