<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Issues\Controller;

use App\Controller\App;
use App\Core\Files\Uploads;
use App\Core\Http\ClientIp;
use App\Core\Http\SubmissionLimit;
use App\Core\Streets\StreetList;
use Domain\Issues\Model\Table\Issues as IssuesTable;
use Domain\Issues\Service\IssueReports;
use MethodNotAllowedException;
use Nata\Core\Configure;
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
        $this->loadComponent('Csrf');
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
        $table = TableRegistry::get('Issues.Issues');
        $since = gmdate('Y-m-d H:i:s', time() - 90 * 86400);
        $this->set('counts', [
            'open' => $table->find('confirmed', ['status' => [IssuesTable::OPEN, IssuesTable::IN_PROGRESS]])->count(),
            'resolved' => $table->find('confirmed', ['status' => IssuesTable::RESOLVED])->andWhere(['Issues.resolved_at >=' => $since])->count(),
        ]);
    }

/**
 * Form to report an issue (plain multipart POST, with photos).
 *
 * @return \Nata\Http\Response|null
 */
    public function report() {
        $this->_title('Reportar uma ocorrência');
        $this->response->header(['Cache-Control' => 'private, no-store']);
        $user = $this->getAuthUser();
        $defaults = $user === null ? [] : ['reporter_name' => (string)$user->name, 'reporter_email' => (string)$user->email];
        $form = $this->Form->get('Issues.Issue/Report', ['action' => '/ocorrencias/nova', 'data' => $defaults]);
        $this->set([
            'max_photos' => (int)Configure::read('Issues.maxPhotos'),
            'max_photo_megabytes' => intdiv((int)Configure::read('Issues.maxPhotoBytes'), 1024 * 1024),
            'photo_accept' => Uploads::acceptAttribute(Uploads::IMAGES),
            'photo_types' => Uploads::typeList(Uploads::IMAGES),
            'photo_error' => null,
            'street_suggestions' => StreetList::suggestions(),
        ]);
        if (!$form->isValid()) {
            return null;
        }

        $data = (array)$form->data();
        if (!array_key_exists((string)$data['category'], (array)Configure::read('Issues.categories'))) {
            $form->fieldError('category', 'Escolha o tipo de problema.');

            return null;
        }
        $photos = new Uploads('photos', Uploads::IMAGES, (int)Configure::read('Issues.maxPhotos'), (int)Configure::read('Issues.maxPhotoBytes'));
        if ($photos->error() !== null) {
            $this->set('photo_error', $photos->error());
            $form->formError('Veja o problema nas fotografias.');

            return null;
        }
        $limits = (array)Configure::read('Issues.limitPerIp');
        if (!(new SubmissionLimit())->attempt('issues.report', $this->request->clientIp(), (int)$limits['count'], (int)$limits['seconds'])) {
            $form->formError('Demasiadas ocorrências enviadas a partir desta ligação. Tente de novo mais tarde ou contacte a junta.');

            return null;
        }

        $result = (new IssueReports())->report($data, $photos, $user?->email);
        if ($result['issue']->status === IssuesTable::OPEN) {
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
            'token' => $token,
            'photo_count' => TableRegistry::get('Issues.IssuePhotos')->find()->where(['IssuePhotos.issue_id' => (int)$issue->id])->count(),
            'flash' => $this->_takeFlash(),
        ]);

        return null;
    }

}
