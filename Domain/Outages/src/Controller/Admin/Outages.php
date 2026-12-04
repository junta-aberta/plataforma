<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Outages\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use Domain\Outages\Model\Table\Outages as OutagesTable;
use Domain\Outages\Service\OutageNotices;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

/**
 * Planned outages: management (/gestao/cortes). Saving a published outage
 * with "Aviso por email" emails it to the confirmed subscriptions, once.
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
 * List of the outages, with the number of subscriptions.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
        $this->set('subscribers', TableRegistry::get('Outages.OutageSubscriptions')->find()->where(['OutageSubscriptions.confirmed_at IS NOT' => null])->count());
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
 * Delete an outage.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        return $this->_contentDelete((int)$id);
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
