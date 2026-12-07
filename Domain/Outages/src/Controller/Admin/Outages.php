<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Outages\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Core\Tenancy\TenantContext;
use Domain\Outages\Model\Table\Outages as OutagesTable;
use Domain\Outages\Service\EredesClient;
use Domain\Outages\Service\EredesImport;
use Domain\Outages\Service\OutageNotices;
use MethodNotAllowedException;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

/**
 * Planned outages: management (/gestao/cortes). Saving a published outage
 * with "Aviso por email" emails it to the confirmed subscriptions, once.
 *
 * The outages imported from E-REDES (EredesImport) arrive hidden, waiting for
 * approval: "Aprovar" publishes and emails one, "Recusar" keeps it hidden
 * (deleting an imported outage dismisses it, or the next import would bring
 * it back). Where to import from is set in /gestao/cortes/e-redes.
 */
class Outages extends App {

    use ManagesContent;

/**
 * Whether the saved outage is to be emailed.
 *
 * @var bool
 */
    private bool $_notify = false;

/**
 * Message after saving, when the outage was emailed.
 *
 * @var string|null
 */
    private ?string $_savedMessage = null;

/**
 * List of the outages (or only those waiting for approval, ?estado=por-aprovar),
 * with the number of subscriptions.
 *
 * @return void
 */
    public function index(): void {
        $config = $this->_contentConfig();
        $table = TableRegistry::get($config['table']);
        $this->_title($config['titles']['index']);
        $pendingOnly = $this->request->query('estado') === 'por-aprovar';
        $query = $table->find()->order($config['order']);
        if ($pendingOnly) {
            $query->andWhere(['Outages.review' => 'pending']);
        }
        $this->paginate = ['limit' => 20, 'maxLimit' => 20, 'whitelist' => ['page']];
        $rows = $this->paginate($query)->toArray();
        $pagination = $this->_pagination($table->alias());
        $notListed = [];
        foreach ($rows as $row) {
            $notListed[(int)$row->id] = EredesImport::noLongerListed($row);
        }
        $pagination['query'] = $pendingOnly ? 'estado=por-aprovar' : '';
        $this->set([
            'rows' => $rows,
            'pagination' => $pagination,
            'content_url' => $config['url'],
            'flash' => $this->_takeFlash(),
            'pending_only' => $pendingOnly,
            'pending' => $table->find()->where(['Outages.review' => 'pending'])->count(),
            'not_listed' => $notListed,
            'eredes' => EredesImport::settings() + ['configured' => EredesImport::configured()],
            'reviews' => EredesImport::REVIEWS,
            'subscribers' => TableRegistry::get('Outages.OutageSubscriptions')->find()->where(['OutageSubscriptions.confirmed_at IS NOT' => null])->count(),
        ]);
    }

/**
 * New outage.
 *
 * @return mixed
 */
    public function add() {
        return $this->_contentEdit(null);
    }

/**
 * Edit an outage.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete an outage. An imported one is dismissed instead (hidden and kept, so
 * that the next import does not bring it back).
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        $table = TableRegistry::get('Outages.Outages');
        $outage = $this->_contentRow($table, (int)$id);
        if ($outage->source === null) {
            return $this->_contentDelete((int)$id);
        }
        if (!$this->request->is('post')) {
            $this->_title('Recusar corte');
            $this->set(['entity' => $outage, 'content_url' => '/gestao/cortes', 'imported' => true]);

            return null;
        }

        return $this->dismiss($id);
    }

/**
 * Approves an imported outage: published and emailed to the subscriptions
 * (once). POST only.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 */
    public function approve($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão «Aprovar».');
        }
        $table = TableRegistry::get('Outages.Outages');
        $outage = $this->_contentRow($table, (int)$id);
        if ($outage->source === null) {
            throw new MethodNotAllowedException('Só os cortes importados se aprovam: este publica-se ao editar.');
        }
        $table->updateAll(['published' => 1, 'review' => 'approved'], ['id' => (int)$outage->id]);
        $sent = (new OutageNotices())->notify($this->_contentRow($table, (int)$id));
        $this->_putFlash($sent === 0 ? 'Corte aprovado e publicado.' : ($sent === 1 ? 'Corte aprovado, publicado e enviado por email a 1 pessoa.' : sprintf('Corte aprovado, publicado e enviado por email a %d pessoas.', $sent)));

        return $this->_redirectTo('/gestao/cortes');
    }

/**
 * Dismisses an imported outage: hidden, and kept so that the next import
 * does not bring it back. POST only.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 */
    public function dismiss($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão «Recusar».');
        }
        $table = TableRegistry::get('Outages.Outages');
        $outage = $this->_contentRow($table, (int)$id);
        if ($outage->source === null) {
            throw new MethodNotAllowedException('Só os cortes importados se recusam: este apaga-se.');
        }
        $table->updateAll(['published' => 0, 'review' => 'dismissed'], ['id' => (int)$outage->id]);
        $this->_putFlash('Corte recusado: não aparece no site nem volta a ser importado.');

        return $this->_redirectTo('/gestao/cortes');
    }

/**
 * Where the outages of E-REDES come from: the concelho and the freguesia as
 * E-REDES writes them (empty: no import). The freguesias of the concelho with
 * interruptions now are suggested.
 *
 * @return mixed
 */
    public function eredes() {
        $this->_title('Cortes da E-REDES');
        $settings = EredesImport::settings();
        $municipality = $settings['municipality'] !== '' ? $settings['municipality'] : trim((string)TenantContext::current()->concelho);
        $this->set([
            'parishes' => $municipality !== '' ? ((new EredesClient())->parishes($municipality) ?? []) : [],
            'imported_at' => $settings['imported_at'],
            'attribution' => EredesImport::ATTRIBUTION,
        ]);
        $form = $this->Form->get('Outages.EredesSettings/Main', ['data' => ['municipality' => $municipality, 'parish' => $settings['parish']]]);
        if (!$form->isValid()) {
            return null;
        }
        $data = (array)$form->data();
        $newMunicipality = trim((string)($data['municipality'] ?? ''));
        $parish = trim((string)($data['parish'] ?? ''));
        if ($parish !== '' && $newMunicipality === '') {
            $form->fieldError('municipality', 'Escreva o concelho, como a E-REDES o escreve.');

            return null;
        }
        EredesImport::saveSettings($newMunicipality, $parish);
        $this->_putFlash($parish === '' ? 'Importação da E-REDES desligada.' : 'Origem dos cortes da E-REDES guardada. Os cortes chegam na próxima importação, de manhã, à espera de aprovação.');

        return $this->_redirectTo('/gestao/cortes');
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'Outages.Outages',
            'form' => 'Outages.Outage/Main',
            'url' => '/gestao/cortes',
            'order' => ['Outages.starts_at' => 'DESC'],
            'titles' => [
                'index' => 'Cortes',
                'add' => 'Novo corte',
                'edit' => 'Editar corte',
                'delete' => 'Apagar corte',
            ],
            'messages' => [
                'saved' => 'Corte guardado.',
                'deleted' => 'Corte apagado.',
                'notFound' => 'Corte não encontrado.',
            ],
            'defaults' => ['kind' => 'electricity', 'published' => 1, 'notify' => 1],
        ];
    }

/**
 * Kind, end after the start, a web link.
 *
 * @param \Nata\ORM\Entity $entity Outage.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = [];
        if (!isset(OutagesTable::KINDS[(string)$entity->get('kind')])) {
            $errors['kind'] = 'Escolha o que é cortado.';
        }
        $error = $this->_endBeforeStartError($entity->get('starts_at'), $entity->get('ends_at'));
        if ($error !== null) {
            $errors['ends_at'] = $error;
        }
        $url = trim((string)$entity->get('source_url'));
        if ($url !== '' && !preg_match('#^https?://[^\s]+$#i', $url)) {
            $errors['source_url'] = 'Escreva o endereço completo, a começar por https://.';
        }

        return $errors;
    }

/**
 * Empty values as null, the checkboxes as 0/1; the email choice is kept
 * apart (it is not a column).
 *
 * @param \Nata\ORM\Entity $entity Outage.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        foreach (['operator', 'source_url', 'notes'] as $field) {
            $value = trim((string)$entity->get($field));
            $entity->set($field, $value === '' ? null : $value);
        }
        $entity->set('area', trim((string)$entity->get('area')));
        if ((string)$entity->get('ends_at') === '') {
            $entity->set('ends_at', null);
        }
        $checked = fn ($value) => is_array($value) ? in_array('1', array_map('strval', $value), true) : (string)$value === '1';
        $entity->set('published', (int)$checked($entity->get('published')));
        // An imported outage saved visible is approved.
        if ($entity->get('source') !== null && $entity->get('published')) {
            $entity->set('review', 'approved');
        }
        $this->_notify = $checked($entity->get('notify'));
        $entity->unsetProperty('notify');
    }

/**
 * Emails the outage when asked (once).
 *
 * @param \Nata\ORM\Entity $entity Outage.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
        if (!$this->_notify || !$entity->published || $entity->notified_at !== null) {
            return;
        }
        $sent = (new OutageNotices())->notify($entity);
        $this->_savedMessage = $sent === 1 ? 'Corte guardado e enviado por email a 1 pessoa.' : sprintf('Corte guardado e enviado por email a %d pessoas.', $sent);
    }

/**
 * After saving, the list (with the message of the emails, when sent).
 *
 * @param \Nata\ORM\Entity $entity Outage.
 * @return string
 */
    protected function _afterContentSaveUrl(Entity $entity): string {
        if ($this->_savedMessage !== null) {
            $this->_putFlash($this->_savedMessage);
        }

        return '/gestao/cortes';
    }

}
