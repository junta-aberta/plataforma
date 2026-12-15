<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace CitizenSpace\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Controller\Admin\Traits\ManagesOpeningHours;
use App\Core\Hours\OpeningHours;
use CitizenSpace\Model\Table\CitizenSpaces;
use CitizenSpace\Service\Catalogue;
use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

/**
 * The Espaço Cidadão of the junta: management (/gestao/espaco-cidadao). One
 * per freguesia: the page is its form (created on the first save), with the
 * services of the catalogue it offers
 * and the counters next to it; the hours have their own page
 * (ManagesOpeningHours: empty, the hours of the junta).
 */
class CitizenSpace extends App {

    use ManagesContent;
    use ManagesOpeningHours;

/**
 * The form of the Espaço Cidadão (new, or the one that exists).
 *
 * @return mixed
 */
    public function index() {
        $space = TableRegistry::get('CitizenSpace.CitizenSpaces')->current();

        return $this->_contentEdit($space === null ? null : (int)$space->id);
    }

/**
 * Its opening hours: the week (all empty: the hours of the junta), a note,
 * the special days.
 *
 * @return \Nata\Http\Response|null
 */
    public function hours() {
        $space = $this->_space();
        if ($space === null) {
            return $this->_redirectTo('/gestao/espaco-cidadao');
        }

        return $this->_hoursWeek(CitizenSpaces::ownHours($space), $this->_hoursPage(), function (array $week, ?string $note) use ($space): void {
            $hours = new OpeningHours(CitizenSpaces::SCHEDULE_KEY, $week);
            TableRegistry::get('CitizenSpace.CitizenSpaces')->updateAll([
                'opening_hours' => $hours->isSet() ? $hours->weekJson() : null,
                'opening_hours_note' => $note,
            ], ['id' => (int)$space->id]);
        });
    }

/**
 * Saves a special day.
 *
 * @return \Nata\Http\Response|null
 */
    public function specialDay() {
        $space = $this->_space();
        if ($space === null) {
            return $this->_redirectTo('/gestao/espaco-cidadao');
        }

        return $this->_hoursSpecialDay(CitizenSpaces::ownHours($space), $this->_hoursPage());
    }

/**
 * Deletes a special day.
 *
 * @param string|null $dayId Special day.
 * @return \Nata\Http\Response
 */
    public function deleteSpecialDay($dayId = null) {
        $space = $this->_space();
        if ($space === null) {
            return $this->_redirectTo('/gestao/espaco-cidadao');
        }

        return $this->_hoursDeleteSpecialDay(CitizenSpaces::ownHours($space), $this->_hoursPage(), (int)$dayId);
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'CitizenSpace.CitizenSpaces',
            'form' => 'CitizenSpace.CitizenSpace/Main',
            'url' => '/gestao/espaco-cidadao',
            'order' => ['CitizenSpaces.id' => 'ASC'],
            'titles' => [
                'index' => 'Espaço Cidadão',
                'add' => 'Espaço Cidadão',
                'edit' => 'Espaço Cidadão',
                'delete' => 'Espaço Cidadão',
            ],
            'messages' => [
                'saved' => 'Espaço Cidadão guardado.',
                'deleted' => 'Espaço Cidadão apagado.',
                'notFound' => 'Espaço Cidadão não encontrado.',
            ],
            'defaults' => ['published' => 1, 'services' => array_keys(Catalogue::services())],
        ];
    }

/**
 * The stored lists as the checkboxes of each entity and of the counters.
 *
 * @param \Nata\ORM\Entity $entity Espaço Cidadão.
 * @return void
 */
    protected function _beforeContentForm(Entity $entity): void {
        $offered = array_flip($entity->serviceKeys());
        foreach (Catalogue::entities() as $entityKey => $catalogueEntity) {
            $entity->set('services_' . $entityKey, array_values(array_filter(array_keys($catalogueEntity['services']), fn (string $key): bool => isset($offered[$key]))));
        }
        $entity->set('counters', $entity->counterKeys());
    }

/**
 * The flash message and what the page says about the hours.
 *
 * @param \Nata\Form\Form $form Form.
 * @param \Nata\ORM\Entity $entity Espaço Cidadão.
 * @return void
 */
    protected function _contentFormReady(Form $form, Entity $entity): void {
        $this->set([
            'flash' => $this->_takeFlash(),
            'entities' => Catalogue::entities(),
            'own_hours' => !$entity->isNew() && CitizenSpaces::ownHours($entity)->isSet(),
        ]);
    }

/**
 * Cleans the fields: the checkboxes of every entity become one list of the
 * catalogue's keys, the counters a list of known keys, the empty texts null.
 *
 * @param \Nata\ORM\Entity $entity Espaço Cidadão.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        $services = [];
        foreach (Catalogue::entities() as $entityKey => $catalogueEntity) {
            $chosen = array_map('strval', (array)$entity->get('services_' . $entityKey));
            $services = array_merge($services, array_values(array_intersect(array_keys($catalogueEntity['services']), $chosen)));
            $entity->unsetProperty('services_' . $entityKey);
        }
        $entity->set('services', $services);
        $entity->set('counters', array_values(array_intersect(array_keys(Catalogue::counters()), array_map('strval', (array)$entity->get('counters')))));
        foreach (['place', 'address', 'phone', 'email', 'other_services', 'notes'] as $column) {
            $entity->set($column, trim((string)$entity->get($column)) ?: null);
        }
        $published = $entity->get('published');
        $entity->set('published', (int)(is_array($published) ? in_array('1', array_map('strval', $published), true) : (bool)$published));
    }

/**
 * The Espaço Cidadão of the freguesia, or null before the first save.
 *
 * @return \Nata\ORM\Entity|null
 */
    private function _space(): ?Entity {
        return TableRegistry::get('CitizenSpace.CitizenSpaces')->current();
    }

/**
 * Description of the hours page (ManagesOpeningHours).
 *
 * @return array
 */
    private function _hoursPage(): array {
        return [
            'title' => 'Horário do Espaço Cidadão',
            'intro' => 'Só se for diferente do horário da junta. Sem nenhum dia preenchido, o site mostra o horário da junta, com os encerramentos dela.',
            'url' => '/gestao/espaco-cidadao/horario',
            'template' => 'hours',
            'back' => ['url' => '/gestao/espaco-cidadao', 'label' => 'Espaço Cidadão'],
        ];
    }

}
