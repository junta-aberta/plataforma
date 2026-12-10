<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Issues\Controller;

use App\Controller\App;
use App\Core\Files\Uploads;
use App\Core\Http\FormSteps;
use App\Core\Http\SubmissionLimit;
use App\Core\Streets\StreetList;
use App\Core\Inbox\Inbox;
use App\Core\Inbox\Model\Table\InboxItems;
use Issues\Model\Table\Issues as IssuesTable;
use Issues\Service\IssueReports;
use Issues\Service\ReportSteps;
use MethodNotAllowedException;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Issues (reported problems): public pages. Anyone can report, without an
 * account; the issue reaches the junta when the reporter confirms the email
 * (the follow-up link of the email).
 */
class Issues extends App {

/**
 * Public actions (the Auth component denies every other one); CSRF for the forms.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index', 'report', 'sent', 'follow']);

        return $result;
    }

/**
 * Landing page: how it works and what was solved lately.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Ocorrências');
        $since = gmdate('Y-m-d H:i:s', time() - 90 * 86400);
        $this->set('counts', [
            'open' => Inbox::count(IssuesTable::INBOX_TYPE, InboxItems::OPEN),
            'resolved' => Inbox::count(IssuesTable::INBOX_TYPE, [InboxItems::DONE], $since),
        ]);
    }

/**
 * Reporting an issue, one step per page (ReportSteps, App\Core\Http\FormSteps):
 * where it is, what is wrong, the contact (not for a logged-in account) and
 * "review and send" with the photos. Each step saves its answers in the
 * session and goes to the next (or back to the review, `?rever=1`); a step
 * whose earlier steps are not done sends the person back to the first one
 * missing. Nothing is saved until the review sends the issue.
 *
 * @param string|null $step Step (none: the first, /ocorrencias/nova).
 * @return \Nata\Http\Response|null
 * @throws \NotFoundException An unknown step.
 */
    public function report($step = null) {
        $step = $step === null ? ReportSteps::PLACE : (string)$step;
        $this->response->header(['Cache-Control' => 'private, no-store']);
        $user = $this->getAuthUser();
        $steps = ReportSteps::steps($user === null);
        if (!isset($steps[$step])) {
            throw new NotFoundException('Este passo não existe.');
        }
        $session = $this->request->getSession();
        $userId = $user === null ? null : (int)$user->id;
        $draft = FormSteps::draft($session, ReportSteps::DRAFT, $userId);
        // A category the junta took away meanwhile: choose again.
        if ($step === ReportSteps::REVIEW && in_array(ReportSteps::PROBLEM, $draft['done'], true) && !$this->_isCategory((string)($draft['data']['category'] ?? ''))) {
            FormSteps::reopen($session, ReportSteps::DRAFT, $draft, ReportSteps::PROBLEM);
            $draft = FormSteps::draft($session, ReportSteps::DRAFT, $userId);
        }
        $missing = FormSteps::firstMissing($steps, $draft, $step);
        if ($missing !== null) {
            return $this->_redirectTo(ReportSteps::url($missing));
        }

        $keys = array_keys($steps);
        $position = (int)array_search($step, $keys, true);
        $toReview = $step !== ReportSteps::REVIEW && (string)$this->request->query('rever') === '1';
        $this->_title(sprintf('Passo %d de %d: %s – Reportar uma ocorrência', $position + 1, count($steps), $steps[$step]));
        $form = $this->Form->get('Issues.Issue/Report', [
            'action' => ReportSteps::url($step, $toReview),
            'step' => $step,
            'data' => $draft['data'],
        ]);
        if ($step === ReportSteps::REVIEW && $this->_trapsBot($form, 'issues.report')) {
            return $this->_redirectTo('/ocorrencias/enviada');
        }
        $this->set([
            'steps' => $steps,
            'step' => $step,
            'step_number' => $position + 1,
            'step_items' => FormSteps::items($steps, $step, $draft['done']),
            'back_url' => $toReview ? ReportSteps::url(ReportSteps::REVIEW) : ($position === 0 ? '/ocorrencias' : ReportSteps::url($keys[$position - 1])),
            'back_label' => $toReview ? 'Voltar a rever' : ($position === 0 ? 'Ocorrências' : 'Voltar'),
            'to_review' => $toReview,
            'summary' => $step === ReportSteps::REVIEW ? $this->_summary($steps, $draft['data'], $user) : [],
            'street_suggestions' => StreetList::suggestions(),
        ]);
        if ($step === ReportSteps::PLACE) {
            $this->_streetMap();
        } else {
            $this->set('street_map', null);
        }
        if (!$form->isValid()) {
            return null;
        }
        $data = (array)$form->data();

        if ($step !== ReportSteps::REVIEW) {
            if ($step === ReportSteps::PROBLEM && !$this->_isCategory((string)($data['category'] ?? ''))) {
                $form->fieldError('category', 'Escolha o tipo de problema.');

                return null;
            }
            FormSteps::saveStep($session, ReportSteps::DRAFT, $draft, $step, ReportSteps::answers($step, $data));

            return $this->_redirectTo(ReportSteps::url($toReview ? ReportSteps::REVIEW : $keys[$position + 1]));
        }

        $photos = Uploads::fromForm($form, 'photos', Uploads::IMAGES, (int)Configure::read('Issues.maxPhotos'), (int)Configure::read('Issues.maxPhotoBytes'));
        if ($photos->error() !== null) {
            $form->fieldError('photos', (string)$photos->error());

            return null;
        }
        $limits = (array)Configure::read('Issues.limitPerIp');
        if (!(new SubmissionLimit())->attempt('issues.report', $this->request->clientIp(), (int)$limits['count'], (int)$limits['seconds'])) {
            $form->formError('Demasiadas ocorrências enviadas a partir desta ligação. Tente de novo mais tarde ou contacte a junta.');

            return null;
        }

        $answers = $draft['data'];
        if ($user !== null) {
            $answers['reporter_name'] = (string)$user->name;
            $answers['reporter_email'] = (string)$user->email;
        }
        $result = (new IssueReports())->report($answers, $photos, $user?->email);
        FormSteps::clear($session, ReportSteps::DRAFT);
        if ($result['confirmed']) {
            $this->_putFlash(sprintf('Ocorrência n.º %d enviada à junta. Enviámos-lhe um email com este link.', $result['issue']->number));

            return $this->_redirectTo('/ocorrencias/acompanhar/' . $result['token']);
        }

        return $this->_redirectTo('/ocorrencias/enviada');
    }

/**
 * Page after reporting without a confirmed email: "check your email".
 *
 * @return void
 */
    public function sent(): void {
        $this->_title('Confirme a ocorrência');
    }

/**
 * Follow-up page of an issue (link of the email); a POST confirms it.
 *
 * @param string|null $token Token of the link.
 * @return \Nata\Http\Response|null
 * @throws \NotFoundException Unknown token.
 * @throws \MethodNotAllowedException A POST without the confirmation.
 */
    public function follow($token = null) {
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex', 'Referrer-Policy' => 'no-referrer']);
        $token = (string)$token;
        $issue = TableRegistry::get('Issues.Issues')->byToken($token);
        if ($issue === null) {
            throw new NotFoundException('Esta ocorrência não existe ou o link está incompleto.');
        }

        if ($this->request->is('post')) {
            if ((string)$this->request->data('confirm') !== '1') {
                throw new MethodNotAllowedException('Pedido inválido.');
            }
            if ((new IssueReports())->confirm($issue)) {
                $this->_putFlash(sprintf('Ocorrência n.º %d confirmada: já chegou à junta.', $issue->number));
            }

            return $this->_redirectTo('/ocorrencias/acompanhar/' . $token);
        }

        $this->_title(sprintf('Ocorrência n.º %d', $issue->number));
        $this->set([
            'issue' => $issue,
            'inbox_item' => Inbox::forSource(IssuesTable::INBOX_TYPE, (int)$issue->id),
            'token' => $token,
            'photo_count' => TableRegistry::get('Issues.IssuePhotos')->find()->where(['IssuePhotos.issue_id' => (int)$issue->id])->count(),
            'flash' => $this->_takeFlash(),
        ]);

        return null;
    }

/**
 * Whether a category is one of the freguesia's.
 *
 * @param string $category Category.
 * @return bool
 */
    private function _isCategory(string $category): bool {
        return $category !== '' && array_key_exists($category, (array)Configure::read('Issues.categories'));
    }

/**
 * What the review shows: each step done with its answers and its "Alterar".
 *
 * @param array<string, string> $steps Steps.
 * @param array<string, string> $data Answers of the draft.
 * @param \Nata\ORM\Entity|null $user Logged-in account.
 * @return array<int, array{step: string, title: string, url: string, rows: array<int, array{label: string, value: string}>}>
 */
    private function _summary(array $steps, array $data, ?Entity $user): array {
        $value = fn (string $name): string => trim((string)($data[$name] ?? ''));
        $place = [['label' => 'Local', 'value' => $value('address')]];
        if ($value('landmark') !== '') {
            $place[] = ['label' => 'Ponto de referência', 'value' => $value('landmark')];
        }
        $place[] = ['label' => 'No mapa', 'value' => $value('latitude') !== '' && $value('longitude') !== '' ? 'Local marcado' : 'Não marcado'];
        $parts = [
            ['step' => ReportSteps::PLACE, 'rows' => $place],
            ['step' => ReportSteps::PROBLEM, 'rows' => [
                ['label' => 'Tipo de problema', 'value' => (string)(((array)Configure::read('Issues.categories'))[$value('category')] ?? '')],
                ['label' => 'Descrição', 'value' => $value('description')],
            ]],
        ];
        if (isset($steps[ReportSteps::CONTACT])) {
            $parts[] = ['step' => ReportSteps::CONTACT, 'rows' => [
                ['label' => 'Nome', 'value' => $value('reporter_name')],
                ['label' => 'Email', 'value' => $value('reporter_email')],
            ]];
        } elseif ($user !== null) {
            $parts[] = ['step' => '', 'rows' => [
                ['label' => 'Nome', 'value' => (string)$user->name],
                ['label' => 'Email', 'value' => (string)$user->email],
            ]];
        }
        foreach ($parts as &$part) {
            $part['title'] = $part['step'] === '' ? 'Os seus contactos' : $steps[$part['step']];
            $part['url'] = $part['step'] === '' ? '' : ReportSteps::url($part['step'], true);
        }
        unset($part);

        return $parts;
    }

}
