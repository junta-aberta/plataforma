<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Appointments\Controller\Admin;

use App\Controller\Admin\App;
use App\Core\Features\Features;
use App\Core\Hours\OpeningHours;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Tenancy\TenantContext;
use App\View\Helper\Content;
use Appointments\Service\Bookings;
use DateTimeImmutable;
use MethodNotAllowedException;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Appointments: management (/gestao/marcacoes). The agenda of a day (today
 * by default, ?dia=AAAA-MM-DD), with what to do with each appointment
 * (attended, missed, cancel: the person gets an email), booking at the desk
 * or by phone, and the settings (subjects, length, desks, notice, days
 * ahead, the note for whoever books).
 */
class Appointments extends App {

/**
 * The agenda of a day.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Marcações de atendimento');
        $date = $this->_date((string)$this->request->query('dia'));
        $day = new DateTimeImmutable($date);
        $settings = Bookings::settings();
        $this->set([
            'flash' => $this->_takeFlash(),
            'date' => $date,
            'date_label' => OpeningHours::dateLabel($date, true),
            'is_today' => $date === (new DateTimeImmutable('now', OpeningHours::zone()))->format('Y-m-d'),
            'previous' => $day->modify('-1 day')->format('Y-m-d'),
            'next' => $day->modify('+1 day')->format('Y-m-d'),
            'appointments' => TableRegistry::get('Appointments.Appointments')->find('day', ['date' => $date])->toArray(),
            'ranges' => OpeningHours::formatRanges($this->_tenant()->openingHours()->day($date)['ranges']),
            'settings' => $settings,
            'free_count' => count((new Bookings())->freeTimes($date, true)),
            'subjects_text' => implode(', ', $settings['subjects']),
        ]);
    }

/**
 * Books an appointment at the desk or by phone (no confirmation).
 *
 * @return mixed
 */
    public function add() {
        $this->_title('Nova marcação');
        $settings = Bookings::settings();
        $date = $this->_date((string)$this->request->query('dia'));
        $times = [];
        foreach (array_keys((new Bookings())->freeTimes($date, true)) as $time) {
            $times[(string)$time] = str_replace(':', 'h', (string)$time);
        }
        $form = $this->Form->get('Appointments.Appointment/Book', [
            'action' => '/gestao/marcacoes/nova?dia=' . $date,
            'mode' => 'staff',
            'subjects' => $settings['subjects'],
            'times' => $times,
            'date' => $date,
            'data' => count($settings['subjects']) === 1 ? ['subject' => $settings['subjects'][0]] : [],
        ]);
        $this->set([
            'date' => $date,
            'date_label' => OpeningHours::dateLabel($date, true),
            'times' => $times,
            'settings' => $settings,
        ]);
        if ($times === [] || $settings['subjects'] === [] || !$form->isValid()) {
            return null;
        }
        $result = (new Bookings())->book(['date' => $date] + (array)$form->data(), null, (int)$this->getAuthUser()->id);
        if (is_string($result)) {
            $form->formError($result);

            return null;
        }
        $this->_putFlash(sprintf('Marcação guardada: %s às %s, %s.', OpeningHours::dateLabel($date), str_replace(':', 'h', (string)($form->data()['time'] ?? '')), (string)$result['appointment']->name));

        return $this->_redirectTo('/gestao/marcacoes?dia=' . $date);
    }

/**
 * Changes the state of an appointment (POST): attended, missed, booked again
 * or cancelled by the junta.
 *
 * @param string|null $id Id.
 * @return mixed
 * @throws \MethodNotAllowedException Not a POST.
 * @throws \NotFoundException Unknown (or of another tenant).
 */
    public function status($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use os botões da agenda.');
        }
        $appointment = TableRegistry::get('Appointments.Appointments')->find()->andWhere(['Appointments.id' => (int)$id])->first();
        if ($appointment === null) {
            throw new NotFoundException('Marcação não encontrada.');
        }
        $status = (string)$this->request->data('status');
        $bookings = new Bookings();
        $done = $status === Bookings::CANCELLED ? $bookings->cancel($appointment, 'junta') : $bookings->mark($appointment, $status);
        if ($done) {
            $this->_putFlash(sprintf('%s: %s.', (string)$appointment->name, mb_strtolower(Bookings::STATUSES[$status] ?? $status)) . ($status === Bookings::CANCELLED && $appointment->email !== null ? ' Enviámos um email à pessoa.' : ''));
        }
        $date = Content::toDisplayTimezone($appointment->starts_at)?->format('Y-m-d') ?? '';

        return $this->_redirectTo('/gestao/marcacoes?dia=' . $date);
    }

/**
 * The settings.
 *
 * @return mixed
 */
    public function settings() {
        $this->_title('Configuração das marcações');
        $settings = Bookings::settings();
        $form = $this->Form->get('Appointments.AppointmentSettings/Main', ['data' => [
            'subjects' => implode("\n", $settings['subjects']),
            'minutes' => (string)$settings['minutes'],
            'desks' => (string)$settings['desks'],
            'notice_hours' => (string)$settings['notice_hours'],
            'days_ahead' => (string)$settings['days_ahead'],
            'info' => $settings['info'],
        ]]);
        if (!$form->isValid()) {
            return null;
        }
        $data = (array)$form->data();
        $subjects = array_values(array_unique(array_filter(array_map(fn (string $line): string => mb_substr(trim($line), 0, 150), preg_split('/\R/u', (string)($data['subjects'] ?? '')) ?: []), fn (string $line): bool => $line !== '')));
        if ($subjects === []) {
            $form->fieldError('subjects', 'Escreva pelo menos um assunto.');

            return null;
        }
        Features::set('appointments', Features::enabled('appointments'), [
            'subjects' => $subjects,
            'minutes' => (int)($data['minutes'] ?? 15),
            'desks' => (int)($data['desks'] ?? 1),
            'notice_hours' => (int)($data['notice_hours'] ?? 2),
            'days_ahead' => (int)($data['days_ahead'] ?? 30),
            'info' => trim((string)($data['info'] ?? '')),
        ] + Features::config('appointments'));
        $this->_putFlash('Configuração guardada.');

        return $this->_redirectTo('/gestao/marcacoes');
    }

/**
 * A day of the address (Y-m-d), or today.
 *
 * @param string $value Value.
 * @return string
 */
    private function _date(string $value): string {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && checkdate((int)substr($value, 5, 2), (int)substr($value, 8, 2), (int)substr($value, 0, 4))) {
            return $value;
        }

        return (new DateTimeImmutable('now', OpeningHours::zone()))->format('Y-m-d');
    }

/**
 * The current freguesia.
 *
 * @return \App\Core\Tenancy\Model\Entity\Tenant
 */
    private function _tenant(): Tenant {
        return TenantContext::current();
    }

}
