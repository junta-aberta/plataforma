<?php
/**
 * Whistleblowing module (the junta's internal reporting channel, Lei n.º
 * 93/2021): bootstrap.
 *
 * The permission that opens the reports, the entries in the menus, the
 * deadlines and the conservation period, the limits, the emails and the
 * privacy policy. Nothing on the management dashboard: it is shown to every
 * account, and the reports are only for the handlers.
 *
 * @license EUPL-1.2
 */

use App\Core\Navigation\PublicMenu;
use App\Core\Portability\ExportRestrictions;
use App\Core\Notify\Notifications;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Retention\RetentionJobs;
use Nata\Core\Configure;
use Whistleblowing\Service\Reports;

    Configure::write('Permissions.available.whistleblowing/handle', 'Tratar as denúncias (canal de denúncia: confidencial)');

/**
 * Confidential (Lei n.º 93/2021, artigo 18.º): the export of the freguesia's
 * data takes the reports only when who asked for it handles them.
 */
    ExportRestrictions::register('whistleblowing', ['handle'], ['whistleblowing_reports', 'whistleblowing_messages'], 'As denúncias do canal de denúncia e as suas mensagens');
    PublicMenu::add('freguesia', 'whistleblowing', 90, 'Canal de denúncia', '/denuncias');
    Configure::write('Features.adminUrls.whistleblowing', '/gestao/denuncias');
    Configure::write('Features.adminGroups.whistleblowing', 'freguesia');

    Configure::write('Whistleblowing', [
        // The measures are told within this many months of the receipt
        // (article 11, n.º 3).
        'measuresMonths' => 3,
        // The concluded reports are kept this many years (article 20: at
        // least five), unless on legal hold.
        'keepYears' => 5,
        'limitPerIp' => ['count' => 5, 'seconds' => 3600],
        'accessLimitPerIp' => ['count' => 10, 'seconds' => 900],
    ]);

    foreach (Reports::NOTIFICATIONS as $whistleblowingNotification) {
        Notifications::register($whistleblowingNotification);
    }
    unset($whistleblowingNotification);

    RetentionJobs::register('whistleblowing.old', fn (): int => (new Reports())->purge());
    PrivacyNotices::register('whistleblowing', 'whistleblowing', 90, fn (): array => [
        'title' => 'Canal de denúncia',
        'data' => 'O que é denunciado e, se a denúncia não for anónima, o nome, o email e o telefone de quem denuncia; as mensagens trocadas. Não guardamos o endereço IP nem outro dado do visitante.',
        'purpose' => 'Receber e dar seguimento às denúncias de infrações (Lei n.º 93/2021). A identidade de quem denuncia é confidencial e só a veem as pessoas que tratam as denúncias.',
        'basis' => 'Obrigação jurídica (artigo 6.º, n.º 1, alínea c), do RGPD, e Lei n.º 93/2021).',
        'retention' => sprintf('%d anos depois da conclusão, ou enquanto houver um processo judicial ou administrativo sobre a denúncia (artigo 20.º da Lei n.º 93/2021). Os dados que não sejam relevantes para a denúncia são apagados logo.', (int)Configure::read('Whistleblowing.keepYears')),
    ]);
