<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Appointments\Controller;

use App\Controller\App;
use App\Core\Hours\OpeningHours;
use App\Core\Http\SubmissionLimit;
use App\View\Helper\Content;
use Appointments\Service\Bookings;
use DateTimeImmutable;
use MethodNotAllowedException;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Appointments at the junta's desk (/marcar): the days with free times (as
 * links: the page works without JavaScript), the free times of the chosen
 * day and the form. Without an account, the appointment waits for the link
 * of the email; that link (/marcar/<token>) shows it, confirms it and
 * cancels it.
 */
class Appointments extends App {

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index', 'sent', 'manage']);

        return $result;
    }

/**
 * The page and the form.
 *
 * @return mixed
 */
    public function index() {
        $this->_title('Marcar atendimento');
        $this->response->header(['Cache-Control' => 'private, no-store']);
        $settings = Bookings::settings();
        $bookings = new Bookings();
        $days = $settings['subjects'] === [] ? [] : $bookings->days();
        $date = (string)$this->request->query('dia');
        if (!isset($days[$date])) {
            $date = (string)(array_key_first($days) ?? '');
        }
        $times = [];
        foreach (array_keys($date === '' ? [] : $bookings->freeTimes($date)) as $time) {
            $times[(string)$time] = str_replace(':', 'h', (string)$time);
        }
        $user = $this->getAuthUser();
        $defaults = $user === null ? [] : ['name' => (string)$user->name];
        $form = $this->Form->get('Appointments.Appointment/Book', [
            'action' => '/marcar?dia=' . $date,
            'mode' => $user === null ? 'public' : 'account',
            'subjects' => $settings['subjects'],
            'times' => $times,
            'date' => $date,
            'data' => $defaults + (count($settings['subjects']) === 1 ? ['subject' => $settings['subjects'][0]] : []),
        ]);
        $dayLinks = [];
        foreach ($days as $day => $count) {
            $dayLinks[(string)$day] = ['label' => $this->_shortDay((string)$day), 'full' => OpeningHours::dateLabel((string)$day), 'count' => $count];
        }
        $this->set([
            'settings' => $settings,
            'days' => $dayLinks,
            'date_label' => $date === '' ? '' : mb_strtoupper(mb_substr(OpeningHours::dateLabel($date), 0, 1)) . mb_substr(OpeningHours::dateLabel($date), 1),
            'mode' => $user === null ? 'public' : 'account',
            'date' => $date,
            'times' => $times,
            'flash' => $this->_takeFlash(),
            'upcoming' => $user === null ? [] : TableRegistry::get('Appointments.Appointments')->find('upcomingOf', ['user_id' => (int)$user->id])->toArray(),
        ]);
        if ($this->_trapsBot($form, 'appointments.book')) {
            return $this->_redirectTo('/marcar/enviada');
        }
        if ($days === [] || !$form->isValid()) {
            return null;
        }
        $limits = (array)Configure::read('Appointments.limitPerIp');
        if ($user === null && !(new SubmissionLimit())->attempt('appointments.book', $this->request->clientIp(), (int)$limits['count'], (int)$limits['seconds'])) {
            $form->formError('Demasiadas marcações a partir desta ligação. Tente de novo mais tarde ou contacte a junta por telefone.');

            return null;
        }
        $data = ['date' => $date] + (array)$form->data();
        if ($user !== null) {
            $data['email'] = (string)$user->email;
        }
        $result = $bookings->book($data, $user === null ? null : (int)$user->id);
        if (is_string($result)) {
            $form->formError($result);

            return null;
        }
        if ($user === null) {
            return $this->_redirectTo('/marcar/enviada');
        }
        $this->_putFlash(sprintf('Atendimento marcado para %s. Enviámos-lhe um email com este link.', $this->_when($result['appointment'])));

        return $this->_redirectTo('/marcar/' . $result['token']);
    }

/**
 * After booking without an account: check the email.
 *
 * @return void
 */
    public function sent(): void {
        $this->_title('Confirme a marcação');
        $this->set('minutes', (int)Configure::read('Appointments.confirmMinutes'));
    }

/**
 * The page of an appointment (the link of the emails): confirm it, see it,
 * cancel it.
 *
 * @param string|null $token Token.
 * @return mixed
 * @throws \NotFoundException Unknown link.
 * @throws \MethodNotAllowedException A POST without an action.
 */
    public function manage($token = null) {
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex', 'Referrer-Policy' => 'no-referrer']);
        $token = (string)$token;
        $appointment = TableRegistry::get('Appointments.Appointments')->byToken($token);
        if ($appointment === null) {
            throw new NotFoundException('Esta marcação não existe ou o link já não é válido (o email mais recente traz um link novo).');
        }
        if ($this->request->is('post')) {
            $bookings = new Bookings();
            if ((string)$this->request->data('confirm') === '1') {
                $this->_putFlash($bookings->confirm($appointment, $token)
                    ? sprintf('Marcação confirmada: %s.', $this->_when($appointment))
                    : 'Já não é possível confirmar esta marcação: a hora foi ocupada entretanto. Faça uma nova marcação.');

                return $this->_redirectTo('/marcar/' . $token);
            }
            if ((string)$this->request->data('cancel') === '1') {
                if ($appointment->canCancel() && $bookings->cancel($appointment, 'person')) {
                    $this->_putFlash('Marcação cancelada. A hora fica livre para outra pessoa.');
                }

                return $this->_redirectTo('/marcar/' . $token);
            }
            throw new MethodNotAllowedException('Pedido inválido.');
        }
        $this->_title('A sua marcação');
        $this->set([
            'appointment' => $appointment,
            'when' => $this->_when($appointment),
            'flash' => $this->_takeFlash(),
            'info' => Bookings::settings()['info'],
        ]);

        return null;
    }

/**
 * A day, short, for the links of the days: «qui. 12 dez.».
 *
 * @param string $date Day (Y-m-d).
 * @return string
 */
    private function _shortDay(string $date): string {
        $day = new DateTimeImmutable($date);
        $weekdays = [1 => 'seg.', 'ter.', 'qua.', 'qui.', 'sex.', 'sáb.', 'dom.'];
        $months = [1 => 'jan.', 'fev.', 'mar.', 'abr.', 'mai.', 'jun.', 'jul.', 'ago.', 'set.', 'out.', 'nov.', 'dez.'];

        return sprintf('%s %d %s', $weekdays[(int)$day->format('N')], (int)$day->format('j'), $months[(int)$day->format('n')]);
    }

/**
 * The day and time of an appointment, written out.
 *
 * @param \Nata\ORM\Entity $appointment Appointment.
 * @return string
 */
    private function _when($appointment): string {
        return Content::format($appointment->starts_at, 'weekday') . ', às ' . Content::toDisplayTimezone($appointment->starts_at)?->format('H\hi');
    }

}
