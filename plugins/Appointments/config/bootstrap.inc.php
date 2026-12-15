<?php
/**
 * Appointments module (appointments at the junta's desk): bootstrap.
 *
 * The defaults of the settings, the limits, the entries in the menus, the
 * task on the home page, the appointments of today in the management area,
 * the emails (confirmation, booked, reminder, cancelled), the reminders of
 * the day before, what is kept and the privacy policy.
 *
 * @license EUPL-1.2
 */

use App\Core\Admin\DayAgenda;
use App\Core\Content\ActionLinks;
use App\Core\Home\HomeTasks;
use App\Core\Navigation\PublicMenu;
use App\Core\Notify\Notifications;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Retention\RetentionJobs;
use App\Core\Scheduler\ScheduledJobs;
use App\View\Helper\Content;
use Appointments\Service\Bookings;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('services', 'appointments', 15, 'Marcar atendimento', '/marcar');
    HomeTasks::register('appointments.book', 'appointments', 15, 'Marcar atendimento', 'Escolha a hora e evite esperar no balcão.', '/marcar', 'calendar');
    Configure::write('Features.adminUrls.appointments', '/gestao/marcacoes');
    Configure::write('Features.adminGroups.appointments', 'services');
    Configure::write('Features.adminShortcuts.appointments', ['label' => 'Nova marcação', 'url' => '/gestao/marcacoes/nova', 'group' => 'records']);
    // Booking at the desk, for the pages of other modules (the Espaço Cidadão).
    ActionLinks::register('appointments.book', 'appointments', fn (): array => ['label' => 'Marcar atendimento', 'url' => '/marcar']);

    Configure::write('Appointments', [
        // The settings until the junta changes them (/gestao/marcacoes/configuracao).
        'defaults' => [
            'subjects' => ['Atestados e declarações', 'Recenseamento eleitoral', 'Outros assuntos'],
            'minutes' => 15,
            'desks' => 1,
            'notice_hours' => 2,
            'days_ahead' => 30,
            'info' => '',
        ],
        // A booking without an account holds its time this long, waiting for
        // the link of the email; never confirmed, it is deleted then.
        'confirmMinutes' => 60,
        // The appointments are deleted this many days after their day.
        'keepDays' => 90,
        // The reminders of the day before go out between these local hours.
        'reminderHours' => [8, 21],
        'limitPerIp' => ['count' => 10, 'seconds' => 3600],
    ]);

    foreach (Bookings::NOTIFICATIONS as $appointmentNotification) {
        Notifications::register($appointmentNotification);
    }
    unset($appointmentNotification);

    ScheduledJobs::register('appointments.reminders', 'appointments', function (): ?string {
        $sent = (new Bookings())->remind();

        return $sent === 0 ? null : sprintf('%d lembretes de marcações enviados', $sent);
    });
    RetentionJobs::register('appointments.old', fn (): int => (new Bookings())->purge());
    PrivacyNotices::register('appointments', 'appointments', 45, fn (): array => [
        'title' => 'Marcação de atendimento',
        'data' => 'O nome, o email, o telefone (opcional), o assunto, o que escreve sobre ele e o dia e a hora marcados.',
        'purpose' => 'Marcar o atendimento no balcão da junta, confirmá-lo, lembrá-lo na véspera e avisar se tiver de ser cancelado.',
        'basis' => 'Pedido do próprio, para o atendimento (artigo 6.º, n.º 1, alínea b), do RGPD).',
        'retention' => sprintf('Uma marcação não confirmada é apagada ao fim de %d minutos; as outras, %d dias depois do dia marcado.', (int)Configure::read('Appointments.confirmMinutes'), (int)Configure::read('Appointments.keepDays')),
    ]);

/**
 * «Na junta» on the dashboard: the appointments at the desk of a day.
 */
    DayAgenda::register('appointments', 'appointments', function (string $date): array {
        $entries = [];
        foreach (TableRegistry::get('Appointments.Appointments')->find('day', ['date' => $date])->andWhere(['Appointments.status IN' => [Bookings::BOOKED, Bookings::ATTENDED]])->toArray() as $appointment) {
            $entries[] = [
                'time' => Content::toDisplayTimezone($appointment->starts_at)?->format('H:i'),
                'title' => 'Marcação · ' . $appointment->subject,
                'url' => '/gestao/marcacoes?dia=' . $date,
                'note' => (string)$appointment->name,
            ];
        }

        return $entries;
    });
