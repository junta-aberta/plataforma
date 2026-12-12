<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Whistleblowing\Controller;

use App\Controller\App;
use App\Core\Features\Features;
use App\Core\Http\SubmissionLimit;
use MethodNotAllowedException;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use Whistleblowing\Service\Reports;

/**
 * The junta's internal reporting channel (/denuncias, Lei n.º 93/2021): what
 * it is for, how the report is handled and the form, named or anonymous.
 * After sending, the reference and the key are shown once (/denuncias/enviada);
 * with them, /denuncias/acompanhar shows the state, the measures, the result
 * and the messages, and lets whoever reported write to the junta. No account,
 * no cookie beyond the session, nothing about the visitor is kept.
 */
class Whistleblowing extends App {

/**
 * Session key of the codes shown once after sending.
 *
 * @var string
 */
    public const SENT_KEY = 'Whistleblowing.sent';

/**
 * Session key of the report being followed.
 *
 * @var string
 */
    private const FOLLOW_KEY = 'Whistleblowing.report';

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index', 'sent', 'follow']);
        $this->response->header(['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer']);

        return $result;
    }

/**
 * The page and the form.
 *
 * @return mixed
 */
    public function index() {
        $this->_title('Canal de denúncia');
        $form = $this->Form->get('Whistleblowing.Report/Submit');
        $this->set(['settings' => Features::config('whistleblowing'), 'months' => (int)Configure::read('Whistleblowing.measuresMonths')]);
        if ($this->_trapsBot($form, 'whistleblowing.report')) {
            return $this->_redirectTo('/denuncias/enviada');
        }
        if (!$form->isValid()) {
            return null;
        }
        $data = (array)$form->data();
        if ((string)($data['anonymous'] ?? '1') === '0' && trim((string)($data['name'] ?? '')) === '') {
            $form->fieldError('name', 'Escreva o nome, ou escolha a denúncia anónima.');

            return null;
        }
        $limits = (array)Configure::read('Whistleblowing.limitPerIp');
        if (!(new SubmissionLimit())->attempt('whistleblowing.report', $this->request->clientIp(), (int)$limits['count'], (int)$limits['seconds'])) {
            $form->formError('Demasiadas denúncias a partir desta ligação. Tente de novo mais tarde.');

            return null;
        }
        $result = (new Reports())->submit($data);
        $this->request->getSession()->write(self::SENT_KEY, ['reference' => $result['reference'], 'key' => $result['key'], 'email' => $result['report']->email !== null]);

        return $this->_redirectTo('/denuncias/enviada');
    }

/**
 * After sending: the reference and the key, shown once.
 *
 * @return void
 */
    public function sent(): void {
        $this->_title('Denúncia recebida');
        $session = $this->request->getSession();
        $codes = $session->read(self::SENT_KEY);
        $session->delete(self::SENT_KEY);
        $this->set(['codes' => is_array($codes) ? $codes : null, 'months' => (int)Configure::read('Whistleblowing.measuresMonths')]);
    }

/**
 * Following a report: the reference and the key open it for this session;
 * then the state, the measures, the result, the messages and a new message.
 *
 * @return mixed
 * @throws \MethodNotAllowedException A POST without a form.
 */
    public function follow() {
        $this->_title('Acompanhar uma denúncia');
        $this->response->header(['X-Robots-Tag' => 'noindex']);
        $session = $this->request->getSession();
        $reports = new Reports();
        if ($this->request->is('post') && (string)$this->request->data('leave') === '1') {
            $session->delete(self::FOLLOW_KEY);

            return $this->_redirectTo('/denuncias/acompanhar');
        }
        $report = null;
        $id = (int)$session->read(self::FOLLOW_KEY);
        if ($id > 0) {
            $report = TableRegistry::get('Whistleblowing.WhistleblowingReports')->find()->andWhere(['WhistleblowingReports.id' => $id])->first();
        }
        if ($report === null) {
            $session->delete(self::FOLLOW_KEY);
            $form = $this->Form->get('Whistleblowing.Report/Access');
            $this->set(['report' => null]);
            if (!$form->isValid()) {
                return null;
            }
            $limits = (array)Configure::read('Whistleblowing.accessLimitPerIp');
            if (!(new SubmissionLimit())->attempt('whistleblowing.access', $this->request->clientIp(), (int)$limits['count'], (int)$limits['seconds'])) {
                $form->formError('Demasiadas tentativas a partir desta ligação. Tente de novo mais tarde.');

                return null;
            }
            $data = (array)$form->data();
            $report = $reports->access((string)($data['reference'] ?? ''), (string)($data['key'] ?? ''));
            if ($report === null) {
                $form->formError('A referência ou a chave não estão certas.');

                return null;
            }
            $session->renew();
            $session->write(self::FOLLOW_KEY, (int)$report->id);

            return $this->_redirectTo('/denuncias/acompanhar');
        }
        $form = $this->Form->get('Whistleblowing.Report/Message');
        $this->set([
            'report' => $report,
            'messages' => $reports->messages($report),
            'due' => Reports::measuresDue($report),
            'flash' => $this->_takeFlash(),
        ]);
        if (!$this->request->is('post')) {
            return null;
        }
        if (!$form->submitted()) {
            throw new MethodNotAllowedException('Pedido inválido.');
        }
        if (!$form->isValid()) {
            return null;
        }
        $reports->message($report, (string)($form->data()['body'] ?? ''));
        $this->_putFlash('Mensagem enviada à junta.');

        return $this->_redirectTo('/denuncias/acompanhar');
    }

}
