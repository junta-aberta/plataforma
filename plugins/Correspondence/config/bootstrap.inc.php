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
use App\Core\Inbox\Inbox;
use App\Core\Privacy\PrivacyNotices;
use Correspondence\Model\Table\CorrespondenceEntries;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    Configure::write('Features.adminUrls.correspondence', '/gestao/correspondencia');
    Configure::write('Features.adminGroups.correspondence', 'services');
    Configure::write('Features.adminShortcuts.correspondence', ['label' => 'Registar correspondência', 'url' => '/gestao/correspondencia/nova', 'group' => 'records']);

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
 * The incoming entries overdue or due soon, on the management dashboard: one
 * row each (late or due by tomorrow; within dueNoticeDays, can wait), with
 * who has it and the actions that follow (Attention::ownerActions()).
 */
    Attention::register('correspondence.due', 'correspondence', 8, function (int $userId): array {
        $until = (new DateTimeImmutable(BusinessDays::today()))->modify(sprintf('+%d days', (int)Configure::read('Correspondence.dueNoticeDays')))->format('Y-m-d');
        $entries = TableRegistry::get('Correspondence.CorrespondenceEntries')->find('pending')
            ->andWhere(['CorrespondenceEntries.due_on IS NOT' => null, 'CorrespondenceEntries.due_on <=' => $until])
            ->toArray();
        $names = Inbox::assignees();
        $rows = [];
        $left = [];
        $shown = [];
        foreach ($entries as $entry) {
            [$group, $when] = Attention::deadline(CorrespondenceEntries::ymd($entry->due_on));
            if (($shown[$group] ?? 0) >= 5) {
                $left[$group] = ($left[$group] ?? 0) + 1;
                continue;
            }
            $shown[$group] = ($shown[$group] ?? 0) + 1;
            $path = '/gestao/correspondencia/' . (int)$entry->id;
            [$who, $actions] = Attention::ownerActions(
                $entry->assignee_id === null ? null : (int)$entry->assignee_id,
                $userId,
                $names,
                (string)$entry->subject,
                ['label' => 'Responder', 'url' => '/gestao/correspondencia/nova?tipo=saida&resposta=' . (int)$entry->id],
                $path . '/lembrar',
                $path,
            );
            $rows[] = Attention::row($group, 'mail', 'Correspondência · ' . $entry->code(), (string)$entry->subject, $path, $when, $who, $actions);
        }
        foreach ($left as $group => $count) {
            $rows[] = Attention::more($group, $count, $count === 1 ? 'e mais 1 entrada de correspondência' : sprintf('e mais %d entradas de correspondência', $count), '/gestao/correspondencia?estado=por-tratar');
        }

        return $rows;
    });

    PrivacyNotices::register('correspondence', 'correspondence', 95, fn (): array => [
        'title' => 'Registo de correspondência',
        'data' => 'O nome e a referência de quem escreve à junta ou a quem a junta escreve, o assunto, um resumo e o documento.',
        'purpose' => 'Registar o que entra e sai da junta, encaminhá-lo e responder dentro do prazo.',
        'basis' => 'Exercício de funções de interesse público (artigo 6.º, n.º 1, alínea e), do RGPD).',
        'retention' => 'Segundo as regras de conservação de documentos de arquivo das autarquias locais.',
    ]);
