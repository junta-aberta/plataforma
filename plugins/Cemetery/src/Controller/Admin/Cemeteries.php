<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Cemetery\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Controller\Admin\Traits\ManagesOpeningHours;
use App\Core\Hours\OpeningHours;
use Cemetery\Model\Table\Cemeteries as CemeteriesTable;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

/**
 * Cemetery: the cemeteries of the junta (/gestao/cemiterio/cemiterios). A
 * cemetery with plots is not deleted (it can be hidden from the site). The
 * opening hours of each have their own page (/:id/horario, ManagesOpeningHours).
 */
class Cemeteries extends App {

    use ManagesContent;
    use ManagesOpeningHours;

/**
 * List of the cemeteries.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
    }

/**
 * New cemetery.
 *
 * @return mixed
 */
    public function add() {
        return $this->_contentEdit(null);
    }

/**
 * Edit a cemetery.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a cemetery without plots.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        if (TableRegistry::get('Cemetery.CemeteryPlots')->exists(['CemeteryPlots.cemetery_id' => (int)$id])) {
            $this->_putFlash('Este cemitério tem sepulturas e não pode ser apagado. Para o tirar do site, edite-o e desmarque «Visível no site».');

            return $this->_redirectTo('/gestao/cemiterio/cemiterios');
        }

        return $this->_contentDelete((int)$id);
    }

/**
 * Opening hours of a cemetery: the week, a note, the special days and the
 * holidays (ManagesOpeningHours).
 *
 * @param string|null $id Cemetery.
 * @return \Nata\Http\Response|null
 */
    public function hours($id = null) {
        $cemetery = $this->_contentRow(TableRegistry::get('Cemetery.Cemeteries'), (int)$id);

        return $this->_hoursWeek(CemeteriesTable::openingHours($cemetery), $this->_hoursPage($cemetery), function (array $week, ?string $note) use ($cemetery): void {
            TableRegistry::get('Cemetery.Cemeteries')->updateAll([
                'opening_hours' => (new OpeningHours(OpeningHours::cemetery((int)$cemetery->id), $week))->weekJson(),
                'opening_hours_note' => $note,
            ], ['id' => (int)$cemetery->id]);
        });
    }

/**
 * Saves a special day of a cemetery.
 *
 * @param string|null $id Cemetery.
 * @return \Nata\Http\Response|null
 */
    public function specialDay($id = null) {
        $cemetery = $this->_contentRow(TableRegistry::get('Cemetery.Cemeteries'), (int)$id);

        return $this->_hoursSpecialDay(CemeteriesTable::openingHours($cemetery), $this->_hoursPage($cemetery));
    }

/**
 * Deletes a special day of a cemetery.
 *
 * @param string|null $id Cemetery.
 * @param string|null $dayId Special day.
 * @return \Nata\Http\Response
 */
    public function deleteSpecialDay($id = null, $dayId = null) {
        $cemetery = $this->_contentRow(TableRegistry::get('Cemetery.Cemeteries'), (int)$id);

        return $this->_hoursDeleteSpecialDay(CemeteriesTable::openingHours($cemetery), $this->_hoursPage($cemetery), (int)$dayId);
    }

/**
 * Description of the hours page (ManagesOpeningHours).
 *
 * @param \Nata\ORM\Entity $cemetery Cemetery.
 * @return array
 */
    private function _hoursPage(Entity $cemetery): array {
        return [
            'title' => 'Horário: ' . $cemetery->name,
            'intro' => 'Aparece na página do cemitério, com «Aberto agora» ou a hora a que abre. Nos feriados está encerrado, a não ser que acrescente o dia em «Horário alterado e encerramentos».',
            'url' => '/gestao/cemiterio/cemiterios/' . (int)$cemetery->id . '/horario',
            'template' => 'hours',
            'back' => ['url' => '/gestao/cemiterio/cemiterios', 'label' => 'Cemitérios'],
        ];
    }

/**
 * The special days of a deleted cemetery go with it.
 *
 * @param \Nata\ORM\Entity $entity Cemetery.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
        OpeningHours::forget(OpeningHours::cemetery((int)$entity->id));
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'Cemetery.Cemeteries',
            'form' => 'Cemetery.Cemetery/Main',
            'url' => '/gestao/cemiterio/cemiterios',
            'order' => ['Cemeteries.name' => 'ASC'],
            'titles' => [
                'index' => 'Cemitérios',
                'add' => 'Novo cemitério',
                'edit' => 'Editar cemitério',
                'delete' => 'Apagar cemitério',
            ],
            'messages' => [
                'saved' => 'Cemitério guardado.',
                'deleted' => 'Cemitério apagado.',
                'notFound' => 'Cemitério não encontrado.',
            ],
            'defaults' => ['published' => 1],
        ];
    }

/**
 * Empty values as null, the checkboxes as 0/1.
 *
 * @param \Nata\ORM\Entity $entity Cemetery.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        foreach (['address', 'description'] as $field) {
            $value = trim((string)$entity->get($field));
            $entity->set($field, $value === '' ? null : $value);
        }
        foreach (['search_enabled', 'published'] as $field) {
            $value = $entity->get($field);
            $entity->set($field, (int)(is_array($value) ? in_array('1', array_map('strval', $value), true) : (string)$value === '1'));
        }
    }

}
