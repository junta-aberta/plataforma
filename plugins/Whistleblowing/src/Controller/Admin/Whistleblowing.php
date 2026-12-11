<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Whistleblowing\Controller\Admin;

use App\Controller\Admin\App;
use App\Core\Auth\Permissions;
use App\Core\Features\Features;
use DateTimeImmutable;
use DateTimeZone;
use ForbiddenException;
use MethodNotAllowedException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;
use Whistleblowing\Controller\Whistleblowing as PublicWhistleblowing;
use Whistleblowing\Service\Reports;

/**
 * The reporting channel: management (/gestao/denuncias), only for the
 * accounts with the permission whistleblowing/handle (being staff, or even
 * the junta's administrator, is not enough: the administrator gives the
 * permission in /gestao/utilizadores). The open reports with the deadlines
 * of article 11, the concluded ones, each report (every opening goes to the
 * audit log) with its messages and follow-up, a report made by phone or in a
 * meeting, and the settings.
 */
class Whistleblowing extends App {

/**
 * Only the handlers.
 *
 * @return mixed
 * @throws \ForbiddenException Without the permission.
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $user = $this->getAuthUser();
        if ($user !== null && !Permissions::has((int)$user->id, Reports::PERMISSION[0], Reports::PERMISSION[1])) {
            throw new ForbiddenException('As denúncias são confidenciais: só as vê quem tem a permissão «Tratar as denúncias», dada pelo administrador da junta.');
        }

        return $result;
    }

/**
 * The open reports, or the concluded ones (?estado=concluidas).
 *
 * @return void
 */
    public function index(): void {
        $closed = (string)$this->request->query('estado') === 'concluidas';
        $this->_title('Canal de denúncia');
        $reports = TableRegistry::get('Whistleblowing.WhistleblowingReports')->find('listed', ['closed' => $closed])->toArray();
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $rows = [];
        foreach ($reports as $report) {
            $due = Reports::measuresDue($report);
            $rows[] = [
                'report' => $report,
                'due' => $due,
                'late' => !$closed && $report->measures_at === null && $due < $now,
                'soon' => !$closed && $report->measures_at === null && $due >= $now && $due < $now->modify('+15 days'),
            ];
        }
        $this->set(['rows' => $rows, 'closed' => $closed, 'flash' => $this->_takeFlash()]);
    }

/**
 * A report: what was reported, who reported it (unless anonymous), the
 * messages and the follow-up.
 *
 * @param string|null $id Id.
 * @return mixed
 * @throws \MethodNotAllowedException A POST without a form.
 */
    public function view($id = null) {
        $report = $this->_report($id);
        $staff = $this->getAuthUser();
        $reports = new Reports();
        $this->_title('Denúncia ' . (string)$report->reference);
        $update = $this->Form->get('Whistleblowing.Report/Update', ['action' => '/gestao/denuncias/' . (int)$report->id, 'data' => [
            'status' => (string)$report->status,
            'measures' => (string)$report->measures,
            'result' => (string)$report->result,
            'legal_hold' => (int)$report->legal_hold === 1 ? [1] : [],
        ]]);
        $message = $this->Form->get('Whistleblowing.Report/Message', ['action' => '/gestao/denuncias/' . (int)$report->id, 'mode' => 'staff']);
        $session = $this->request->getSession();
        $codes = $session->read(PublicWhistleblowing::SENT_KEY);
        $session->delete(PublicWhistleblowing::SENT_KEY);
        $this->set([
            'report' => $report,
            'messages' => $reports->messages($report),
            'due' => Reports::measuresDue($report),
            'codes' => is_array($codes) ? $codes : null,
            'flash' => $this->_takeFlash(),
        ]);
        if (!$this->request->is('post')) {
            $reports->viewed($report, $staff);

            return null;
        }
        if ($message->submitted()) {
            if (!$message->isValid()) {
                return null;
            }
            $reports->message($report, (string)($message->data()['body'] ?? ''), $staff);
            $this->_putFlash('Mensagem enviada.' . ($report->email !== null ? ' Avisámos quem denunciou por email, sem o conteúdo.' : ' Quem denunciou lê-a com a referência e a chave.'));

            return $this->_redirectTo('/gestao/denuncias/' . (int)$report->id);
        }
        if (!$update->submitted()) {
            throw new MethodNotAllowedException('Pedido inválido.');
        }
        if (!$update->isValid()) {
            return null;
        }
        $error = $reports->update($report, (array)$update->data(), $staff);
        if ($error !== null) {
            $update->formError($error);

            return null;
        }
        $this->_putFlash('Denúncia atualizada.');

        return $this->_redirectTo('/gestao/denuncias/' . (int)$report->id);
    }

/**
 * Records a report made by phone, in a meeting, by email or by letter; the
 * reference and the key are shown once, to give to whoever reported.
 *
 * @return mixed
 */
    public function add() {
        $this->_title('Registar uma denúncia');
        $form = $this->Form->get('Whistleblowing.Report/Submit', ['mode' => 'staff', 'data' => ['received_on' => (new DateTimeImmutable('now', new DateTimeZone('Europe/Lisbon')))->format('Y-m-d')]]);
        if (!$form->isValid()) {
            return null;
        }
        $result = (new Reports())->submit((array)$form->data(), (int)$this->getAuthUser()->id);
        $this->request->getSession()->write(PublicWhistleblowing::SENT_KEY, ['reference' => $result['reference'], 'key' => $result['key']]);

        return $this->_redirectTo('/gestao/denuncias/' . (int)$result['report']->id);
    }

/**
 * The settings: the other ways to report and who handles them.
 *
 * @return mixed
 */
    public function settings() {
        $this->_title('Configuração do canal de denúncia');
        $config = Features::config('whistleblowing');
        $form = $this->Form->get('Whistleblowing.WhistleblowingSettings/Main', ['data' => [
            'other_ways' => (string)($config['other_ways'] ?? ''),
            'handled_by' => (string)($config['handled_by'] ?? ''),
        ]]);
        if (!$form->isValid()) {
            return null;
        }
        $data = (array)$form->data();
        Features::set('whistleblowing', Features::enabled('whistleblowing'), [
            'other_ways' => trim((string)($data['other_ways'] ?? '')),
            'handled_by' => trim((string)($data['handled_by'] ?? '')),
        ] + $config);
        $this->_putFlash('Configuração guardada.');

        return $this->_redirectTo('/gestao/denuncias');
    }

/**
 * The report of an id (current tenant).
 *
 * @param mixed $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Unknown (or of another tenant).
 */
    private function _report(mixed $id): Entity {
        $report = TableRegistry::get('Whistleblowing.WhistleblowingReports')->find()->andWhere(['WhistleblowingReports.id' => (int)$id])->first();
        if ($report === null) {
            throw new NotFoundException('Denúncia não encontrada.');
        }

        return $report;
    }

}
