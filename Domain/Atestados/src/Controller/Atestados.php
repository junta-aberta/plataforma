<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Atestados\Controller;

use App\Controller\App;
use App\Core\Files\Uploads;
use App\Core\Http\ClientIp;
use App\Core\Http\SubmissionLimit;
use App\Core\Streets\StreetList;
use Domain\Atestados\Service\AtestadoService;
use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\ORM\TableRegistry;

/**
 * Atestados: public pages. The explanation and the verification of a code are
 * public; asking for an atestado needs an account (the Auth component sends
 * whoever has none to the login, and back here afterwards).
 */
class Atestados extends App {

/**
 * Public actions (the Auth component denies every other one); CSRF for the forms.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->loadComponent('Csrf');
        $this->Auth->allow(['index', 'verify']);

        return $result;
    }

/**
 * The types of atestados and, with a session, the user's requests.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Atestados');
        $user = $this->getAuthUser();
        $requests = [];
        $files = [];
        if ($user !== null) {
            $this->response->header(['Cache-Control' => 'private, no-store']);
            $requests = TableRegistry::get('Atestados.AtestadoRequests')->find('ofUser', ['user_id' => (int)$user->id])->toArray();
            $fileIds = array_values(array_filter(array_map(fn ($request) => (int)$request->file_id, $requests)));
            if ($fileIds !== []) {
                foreach (TableRegistry::get('Files.Files')->find()->where(['Files.id IN' => $fileIds])->toArray() as $file) {
                    $files[(int)$file->id] = (string)$file->uuid;
                }
            }
        }
        $this->set([
            'types' => (array)Configure::read('Atestados.types'),
            'requests' => $requests,
            'file_uuids' => $files,
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * Form to ask for an atestado (logged in; plain multipart POST, with documents).
 *
 * @return \Nata\Http\Response|null
 */
    public function request() {
        $this->_title('Pedir um atestado');
        $this->response->header(['Cache-Control' => 'private, no-store']);
        $user = $this->getAuthUser();
        $type = (string)$this->request->query('tipo');
        $types = (array)Configure::read('Atestados.types');
        $form = $this->Form->get('Atestados.AtestadoRequest/Main', ['action' => '/atestados/pedir', 'data' => [
            'type' => isset($types[$type]) ? $type : '',
            'full_name' => (string)$user->name,
        ]]);
        $this->set([
            'max_attachments' => (int)Configure::read('Atestados.maxAttachments'),
            'max_attachment_megabytes' => intdiv((int)Configure::read('Atestados.maxAttachmentBytes'), 1024 * 1024),
            'attachment_accept' => Uploads::acceptAttribute(Uploads::DOCUMENTS),
            'attachment_types' => Uploads::typeList(Uploads::DOCUMENTS),
            'attachment_error' => null,
            'street_suggestions' => StreetList::suggestions(),
        ]);
        if (!$form->isValid()) {
            return null;
        }

        $data = (array)$form->data();
        if (!$this->_checkRequest($form, $data, $types)) {
            return null;
        }
        $attachments = new Uploads('attachments', Uploads::DOCUMENTS, (int)Configure::read('Atestados.maxAttachments'), (int)Configure::read('Atestados.maxAttachmentBytes'));
        if ($attachments->error() !== null) {
            $this->set('attachment_error', $attachments->error());
            $form->formError('Veja o problema nos documentos.');

            return null;
        }
        $limits = (array)Configure::read('Atestados.limitPerUser');
        if (!(new SubmissionLimit())->attempt('atestados.request', 'user:' . $user->id, (int)$limits['count'], (int)$limits['seconds'])) {
            $form->formError('Já fez muitos pedidos hoje. Tente amanhã ou contacte a junta.');

            return null;
        }

        (new AtestadoService())->submit($user, $data, $attachments);
        $this->_putFlash('Pedido enviado. Vai receber um email quando a junta o tratar.');

        return $this->_redirectTo('/atestados');
    }

/**
 * Verification of an atestado by its code (public): /atestados/verificar,
 * /atestados/verificar?codigo=… or /atestados/verificar/<code> (QR code of the PDF).
 *
 * @param string|null $code Code from the path.
 * @return void
 */
    public function verify($code = null): void {
        $this->_title('Verificar um atestado');
        $this->response->header(['X-Robots-Tag' => 'noindex', 'Referrer-Policy' => 'no-referrer']);
        $code = trim((string)($code ?? $this->request->query('codigo')));
        $atestado = null;
        if ($code !== '' && (new SubmissionLimit())->attempt('atestados.verify', $this->request->clientIp(), 60, 3600)) {
            $atestado = TableRegistry::get('Atestados.AtestadoRequests')->byVerificationCode($code);
        }
        $this->set(['code' => $code, 'atestado' => $atestado]);
    }

/**
 * What each type needs on top of the form's own validation.
 *
 * @param \Nata\Form\Form $form Form (gets the errors).
 * @param array $data Fields.
 * @param array $types Atestados.types.
 * @return bool True if valid.
 */
    private function _checkRequest(Form $form, array $data, array $types): bool {
        $type = (string)$data['type'];
        if (!isset($types[$type])) {
            $form->fieldError('type', 'Escolha o atestado.');

            return false;
        }
        $residentSince = trim((string)($data['resident_since'] ?? ''));
        if ($residentSince !== '' && (!ctype_digit($residentSince) || (int)$residentSince < 1900 || (int)$residentSince > (int)gmdate('Y'))) {
            $form->fieldError('resident_since', 'Escreva o ano com quatro algarismos, por exemplo 2015.');

            return false;
        }
        if (!empty($types[$type]['detailsRequired']) && trim((string)($data['details'] ?? '')) === '') {
            $form->fieldError('details', (string)$types[$type]['detailsRequired']);

            return false;
        }

        return true;
    }

}
