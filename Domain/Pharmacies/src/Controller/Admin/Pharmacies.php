<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Pharmacies\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Core\Calendar\BusinessDays;
use App\Core\Features\Features;
use Domain\Pharmacies\Service\DutyPharmacies;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Pharmacies on duty: management (/gestao/farmacias). The pharmacies of the
 * area, the duty shifts from today on (entered from the published schedule)
 * and where that schedule comes from.
 */
class Pharmacies extends App {

    use ManagesContent;

/**
 * The pharmacies, the shifts from today on and the source.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
        $shifts = TableRegistry::get('Pharmacies.PharmacyShifts')->find('from', ['from' => BusinessDays::today()])->toArray();
        $this->set([
            'shifts' => $shifts,
            'names' => array_map(fn (Entity $pharmacy) => (string)$pharmacy->name, TableRegistry::get('Pharmacies.Pharmacies')->byId()),
            'source' => (new DutyPharmacies())->source(),
        ]);
    }

/**
 * New pharmacy.
 *
 * @return mixed
 */
    public function add() {
        return $this->_contentEdit(null);
    }

/**
 * Edit a pharmacy.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a pharmacy with its shifts (confirmation, then POST).
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        if ($this->request->is('post')) {
            $pharmacy = $this->_contentRow(TableRegistry::get('Pharmacies.Pharmacies'), (int)$id);
            TableRegistry::get('Pharmacies.PharmacyShifts')->deleteAll(['pharmacy_id' => (int)$pharmacy->id]);
        }

        return $this->_contentDelete((int)$id);
    }

/**
 * New shift.
 *
 * @return mixed
 */
    public function addShift() {
        if (TableRegistry::get('Pharmacies.Pharmacies')->find()->count() === 0) {
            $this->_putFlash('Acrescente primeiro as farmácias.');

            return $this->_redirectTo('/gestao/farmacias');
        }

        return $this->_editShift(TableRegistry::get('Pharmacies.PharmacyShifts')->newEntity([]));
    }

/**
 * Edit a shift.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function editShift($id = null) {
        return $this->_editShift($this->_shift((int)$id));
    }

/**
 * Delete a shift (confirmation, then POST).
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function deleteShift($id = null) {
        $shift = $this->_shift((int)$id);
        if (!$this->request->is('post')) {
            $this->_title('Apagar turno');
            $this->set(['content_url' => '/gestao/farmacias']);
            $this->viewBuilder()->template('delete_shift');

            return null;
        }
        TableRegistry::get('Pharmacies.PharmacyShifts')->delete($shift);
        $this->_putFlash('Turno apagado.');

        return $this->_redirectTo('/gestao/farmacias');
    }

/**
 * Where the schedule comes from.
 *
 * @return mixed
 */
    public function settings() {
        $this->_title('Origem da escala');
        $source = (new DutyPharmacies())->source();
        $form = $this->Form->get('Pharmacies.PharmacySettings/Main', ['data' => ['source_name' => $source['name'], 'source_url' => $source['url']]]);
        if (!$form->isValid()) {
            return null;
        }
        $data = (array)$form->data();
        $url = trim((string)($data['source_url'] ?? ''));
        if ($url !== '' && (!preg_match('#^https?://#i', $url) || filter_var($url, FILTER_VALIDATE_URL) === false)) {
            $form->fieldError('source_url', 'Escreva o endereço completo, começado por https://');

            return null;
        }
        $config = Features::config('pharmacies');
        $config['source_name'] = trim((string)($data['source_name'] ?? ''));
        $config['source_url'] = $url;
        Features::set('pharmacies', Features::enabled('pharmacies'), $config);
        $this->_putFlash('Origem da escala guardada.');

        return $this->_redirectTo('/gestao/farmacias');
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'Pharmacies.Pharmacies',
            'form' => 'Pharmacies.Pharmacy/Main',
            'url' => '/gestao/farmacias',
            'order' => ['Pharmacies.name' => 'ASC'],
            'titles' => [
                'index' => 'Farmácias de serviço',
                'add' => 'Nova farmácia',
                'edit' => 'Editar farmácia',
                'delete' => 'Apagar farmácia',
            ],
            'messages' => [
                'saved' => 'Farmácia guardada.',
                'deleted' => 'Farmácia apagada.',
                'notFound' => 'Farmácia não encontrada.',
            ],
        ];
    }

/**
 * Empty texts become null.
 *
 * @param \Nata\ORM\Entity $entity Pharmacy.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        foreach (['address', 'phone', 'opening_hours'] as $field) {
            $value = trim((string)$entity->get($field));
            $entity->set($field, $value === '' ? null : $value);
        }
    }

/**
 * Form of a shift: a pharmacy of the tenant and a last day not before the
 * first.
 *
 * @param \Nata\ORM\Entity $shift Shift.
 * @return \Nata\Http\Response|null
 */
    private function _editShift(Entity $shift) {
        $heading = $shift->isNew() ? 'Novo turno' : 'Editar turno';
        $this->_title($heading);
        $this->set(['heading' => $heading]);
        $this->viewBuilder()->template('shift');
        $form = $this->Form->get('Pharmacies.PharmacyShift/Main', ['data' => $shift]);
        if (!$form->isValid()) {
            return null;
        }
        if (!isset(TableRegistry::get('Pharmacies.Pharmacies')->byId()[(int)$shift->get('pharmacy_id')])) {
            $form->fieldError('pharmacy_id', 'Escolha a farmácia.');

            return null;
        }
        if ((string)$shift->get('ends_on') < (string)$shift->get('starts_on')) {
            $form->fieldError('ends_on', 'O último dia não pode ser antes do primeiro.');

            return null;
        }
        $notes = trim((string)$shift->get('notes'));
        $shift->set(['pharmacy_id' => (int)$shift->get('pharmacy_id'), 'notes' => $notes === '' ? null : $notes]);
        TableRegistry::get('Pharmacies.PharmacyShifts')->save($shift);
        $this->_putFlash('Turno guardado.');

        return $this->_redirectTo('/gestao/farmacias');
    }

/**
 * A shift of the tenant.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing or of another tenant.
 */
    private function _shift(int $id): Entity {
        $shift = TableRegistry::get('Pharmacies.PharmacyShifts')->find()->where(['PharmacyShifts.id' => $id])->first();
        if ($shift === null) {
            throw new NotFoundException('Turno não encontrado.');
        }

        return $shift;
    }

}
