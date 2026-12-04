<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Cemetery\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Core\Calendar\BusinessDays;
use Domain\Cemetery\Model\Entity\CemeteryConcession;
use Domain\Cemetery\Model\Table\CemeteryBurials;
use Domain\Cemetery\Model\Table\CemeteryConcessions;
use Domain\Cemetery\Model\Table\CemeteryPlots;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Cemetery: the plots (/gestao/cemiterio/sepulturas). Each plot has its page
 * with the concessions it had and the people buried in it; both are edited
 * from there. A plot with records is not deleted (its history stays).
 */
class Plots extends App {

    use ManagesContent;

/**
 * Cemetery of a new plot (from ?cemiterio= of the add page).
 *
 * @var int|null
 */
    private ?int $_defaultCemeteryId = null;

/**
 * The plots are listed on the overview.
 *
 * @return \Nata\Http\Response
 */
    public function index() {
        return $this->_redirectTo('/gestao/cemiterio');
    }

/**
 * New plot.
 *
 * @return mixed
 */
    public function add() {
        $cemeteryId = (int)$this->request->query('cemiterio');
        if ($cemeteryId > 0) {
            $this->_defaultCemeteryId = $cemeteryId;
        }

        return $this->_contentEdit(null);
    }

/**
 * Edit a plot.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a plot without concessions nor burials.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        $plot = $this->_plot((int)$id);
        if (TableRegistry::get('Cemetery.CemeteryConcessions')->exists(['CemeteryConcessions.plot_id' => (int)$plot->id])
            || TableRegistry::get('Cemetery.CemeteryBurials')->exists(['CemeteryBurials.plot_id' => (int)$plot->id])) {
            $this->_putFlash('Esta sepultura tem concessões ou inumações registadas e não pode ser apagada.');

            return $this->_redirectTo('/gestao/cemiterio/sepulturas/' . $plot->id);
        }

        return $this->_contentDelete((int)$plot->id);
    }

/**
 * Page of a plot: its data, its concessions and the people buried in it.
 *
 * @param string|null $id Id.
 * @return void
 */
    public function view($id = null): void {
        $plot = $this->_plot((int)$id);
        $this->_title($plot->label());
        $today = BusinessDays::today();
        $concessions = TableRegistry::get('Cemetery.CemeteryConcessions')->ofPlot((int)$plot->id);
        $current = null;
        foreach ($concessions as $concession) {
            if ($current === null && $concession->isCurrent($today)) {
                $current = $concession;
            }
        }
        $this->set([
            'plot' => $plot,
            'cemetery' => TableRegistry::get('Cemetery.Cemeteries')->find()->where(['Cemeteries.id' => (int)$plot->cemetery_id])->first(),
            'concessions' => $concessions,
            'current_concession' => $current,
            'burials' => TableRegistry::get('Cemetery.CemeteryBurials')->ofPlot((int)$plot->id),
            'today' => $today,
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * New concession of a plot.
 *
 * @param string|null $plotId Plot.
 * @return \Nata\Http\Response|null
 */
    public function addConcession($plotId = null) {
        $plot = $this->_plot((int)$plotId);

        return $this->_editConcession($plot, TableRegistry::get('Cemetery.CemeteryConcessions')->newEntity(['kind' => 'perpetual', 'starts_on' => BusinessDays::today()]));
    }

/**
 * Edit a concession.
 *
 * @param string|null $id Concession.
 * @return \Nata\Http\Response|null
 */
    public function editConcession($id = null) {
        $concession = $this->_child('CemeteryConcessions', (int)$id, 'Concessão não encontrada.');

        return $this->_editConcession($this->_plot((int)$concession->plot_id), $concession);
    }

/**
 * Delete a concession (GET confirms, POST deletes).
 *
 * @param string|null $id Concession.
 * @return \Nata\Http\Response|null
 */
    public function deleteConcession($id = null) {
        $concession = $this->_child('CemeteryConcessions', (int)$id, 'Concessão não encontrada.');

        return $this->_deleteChild('CemeteryConcessions', $concession, 'Apagar concessão', sprintf('Vai apagar a concessão de %s. O registo desaparece do histórico da sepultura.', $concession->holder_name), 'Concessão apagada.');
    }

/**
 * New burial in a plot.
 *
 * @param string|null $plotId Plot.
 * @return \Nata\Http\Response|null
 */
    public function addBurial($plotId = null) {
        $plot = $this->_plot((int)$plotId);

        return $this->_editBurial($plot, TableRegistry::get('Cemetery.CemeteryBurials')->newEntity(['buried_on' => BusinessDays::today()]));
    }

/**
 * Edit a burial (also to record its exhumation or transfer).
 *
 * @param string|null $id Burial.
 * @return \Nata\Http\Response|null
 */
    public function editBurial($id = null) {
        $burial = $this->_child('CemeteryBurials', (int)$id, 'Registo não encontrado.');

        return $this->_editBurial($this->_plot((int)$burial->plot_id), $burial);
    }

/**
 * Delete a burial record (GET confirms, POST deletes).
 *
 * @param string|null $id Burial.
 * @return \Nata\Http\Response|null
 */
    public function deleteBurial($id = null) {
        $burial = $this->_child('CemeteryBurials', (int)$id, 'Registo não encontrado.');

        return $this->_deleteChild('CemeteryBurials', $burial, 'Apagar registo', sprintf('Vai apagar o registo da inumação de %s. Use-o só para corrigir um engano: uma exumação ou uma trasladação regista-se editando o registo.', $burial->deceased_name), 'Registo apagado.');
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        $defaults = ['type' => 'grave', 'status' => 'free'];
        if ($this->_defaultCemeteryId !== null) {
            $defaults['cemetery_id'] = $this->_defaultCemeteryId;
        }

        return [
            'table' => 'Cemetery.CemeteryPlots',
            'form' => 'Cemetery.Plot/Main',
            'url' => '/gestao/cemiterio/sepulturas',
            'order' => ['CemeteryPlots.number' => 'ASC'],
            'titles' => [
                'index' => 'Sepulturas',
                'add' => 'Nova sepultura',
                'edit' => 'Editar sepultura',
                'delete' => 'Apagar sepultura',
            ],
            'messages' => [
                'saved' => 'Sepultura guardada.',
                'deleted' => 'Sepultura apagada.',
                'notFound' => 'Sepultura não encontrada.',
            ],
            'defaults' => $defaults,
        ];
    }

/**
 * A cemetery of the tenant, a type and a status of the lists, and a location
 * not used by another plot of the cemetery.
 *
 * @param \Nata\ORM\Entity $entity Plot.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = [];
        $cemeteryId = (int)$entity->get('cemetery_id');
        if (!TableRegistry::get('Cemetery.Cemeteries')->exists(['Cemeteries.id' => $cemeteryId])) {
            $errors['cemetery_id'] = 'Escolha o cemitério.';
        }
        if (!isset(CemeteryPlots::TYPES[(string)$entity->get('type')])) {
            $errors['type'] = 'Escolha o tipo.';
        }
        if (!isset(CemeteryPlots::STATUSES[(string)$entity->get('status')])) {
            $errors['status'] = 'Escolha o estado.';
        }
        $section = trim((string)$entity->get('section'));
        $number = trim((string)$entity->get('number'));
        if ($errors === [] && TableRegistry::get('Cemetery.CemeteryPlots')->isTaken($cemeteryId, $section, $number, $entity->isNew() ? null : (int)$entity->id)) {
            $errors['number'] = 'Já existe uma sepultura com este talhão e este número neste cemitério.';
        }

        return $errors;
    }

/**
 * Trimmed values.
 *
 * @param \Nata\ORM\Entity $entity Plot.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        $entity->set('section', trim((string)$entity->get('section')));
        $entity->set('number', trim((string)$entity->get('number')));
        $notes = trim((string)$entity->get('notes'));
        $entity->set('notes', $notes === '' ? null : $notes);
    }

/**
 * After saving, the plot's page.
 *
 * @param \Nata\ORM\Entity $entity Plot.
 * @return string
 */
    protected function _afterContentSaveUrl(Entity $entity): string {
        return '/gestao/cemiterio/sepulturas/' . $entity->id;
    }

/**
 * Create or edit page of a concession.
 *
 * @param \Nata\ORM\Entity $plot Plot.
 * @param \Nata\ORM\Entity $concession Concession (new or loaded).
 * @return \Nata\Http\Response|null
 */
    private function _editConcession(Entity $plot, Entity $concession) {
        $heading = $concession->isNew() ? 'Nova concessão' : 'Editar concessão';
        $this->_title($heading . ': ' . $plot->label());
        $this->set(['heading' => $heading, 'plot' => $plot, 'child' => $concession, 'form_name' => 'Cemetery.Concession/Main', 'fields' => ['kind', 'holder_name', 'holder_tax_number', 'holder_address', 'holder_phone', 'holder_email', 'starts_on', 'ends_on', 'reference', 'notes']]);
        $this->viewBuilder()->template('child');
        $form = $this->Form->get('Cemetery.Concession/Main', ['data' => $concession]);
        if (!$form->isValid()) {
            return null;
        }
        $starts = CemeteryConcession::ymd($concession->get('starts_on'));
        $ends = CemeteryConcession::ymd($concession->get('ends_on'));
        if (!isset(CemeteryConcessions::KINDS[(string)$concession->get('kind')])) {
            $form->fieldError('kind', 'Escolha o tipo de concessão.');

            return null;
        }
        if ($concession->get('kind') === 'temporary' && $ends === null) {
            $form->fieldError('ends_on', 'Uma concessão temporária tem data de fim.');

            return null;
        }
        if ($ends !== null && $starts !== null && $ends < $starts) {
            $form->fieldError('ends_on', 'O fim tem de ser depois do início.');

            return null;
        }
        $concession->set(['plot_id' => (int)$plot->id, 'starts_on' => $starts, 'ends_on' => $ends]);
        $concession->set('holder_tax_number', preg_replace('/\D/', '', (string)$concession->get('holder_tax_number')) ?: null);
        foreach (['holder_address', 'holder_phone', 'holder_email', 'reference', 'notes'] as $field) {
            $value = trim((string)$concession->get($field));
            $concession->set($field, $value === '' ? null : $value);
        }
        TableRegistry::get('Cemetery.CemeteryConcessions')->save($concession);
        $this->_putFlash('Concessão guardada.');

        return $this->_redirectTo('/gestao/cemiterio/sepulturas/' . $plot->id);
    }

/**
 * Create or edit page of a burial. A burial in a free plot makes it occupied.
 *
 * @param \Nata\ORM\Entity $plot Plot.
 * @param \Nata\ORM\Entity $burial Burial (new or loaded).
 * @return \Nata\Http\Response|null
 */
    private function _editBurial(Entity $plot, Entity $burial) {
        $heading = $burial->isNew() ? 'Nova inumação' : 'Editar inumação';
        $this->_title($heading . ': ' . $plot->label());
        $this->set(['heading' => $heading, 'plot' => $plot, 'child' => $burial, 'form_name' => 'Cemetery.Burial/Main', 'fields' => ['deceased_name', 'born_on', 'died_on', 'buried_on', 'funeral_home', 'removal_kind', 'removed_on', 'destination', 'notes']]);
        $this->viewBuilder()->template('child');
        $form = $this->Form->get('Cemetery.Burial/Main', ['data' => $burial]);
        if (!$form->isValid()) {
            return null;
        }
        $dates = [];
        foreach (['born_on', 'died_on', 'buried_on', 'removed_on'] as $field) {
            $dates[$field] = CemeteryConcession::ymd($burial->get($field));
        }
        $removal = (string)$burial->get('removal_kind');
        $errors = [];
        if ($dates['born_on'] !== null && $dates['died_on'] !== null && $dates['died_on'] < $dates['born_on']) {
            $errors['died_on'] = 'O óbito tem de ser depois do nascimento.';
        }
        if ($dates['died_on'] !== null && $dates['buried_on'] !== null && $dates['buried_on'] < $dates['died_on']) {
            $errors['buried_on'] = 'A inumação tem de ser depois do óbito.';
        }
        if ($removal !== '' && !isset(CemeteryBurials::REMOVALS[$removal])) {
            $errors['removal_kind'] = 'Escolha a saída da sepultura.';
        }
        if ($removal !== '' && $dates['removed_on'] === null) {
            $errors['removed_on'] = 'Indique a data da exumação ou da trasladação.';
        }
        if ($removal === '' && $dates['removed_on'] !== null) {
            $errors['removal_kind'] = 'Indique se foi uma exumação ou uma trasladação.';
        }
        if ($dates['removed_on'] !== null && $dates['buried_on'] !== null && $dates['removed_on'] < $dates['buried_on']) {
            $errors['removed_on'] = 'A saída tem de ser depois da inumação.';
        }
        foreach ($errors as $field => $message) {
            $form->fieldError($field, $message);
        }
        if ($errors !== []) {
            return null;
        }

        $burial->set($dates + ['plot_id' => (int)$plot->id, 'removal_kind' => $removal === '' ? null : $removal]);
        foreach (['funeral_home', 'destination', 'notes'] as $field) {
            $value = trim((string)$burial->get($field));
            $burial->set($field, $value === '' ? null : $value);
        }
        $burial->set('deceased_name', trim((string)$burial->get('deceased_name')));
        TableRegistry::get('Cemetery.CemeteryBurials')->save($burial);
        if ($plot->status === 'free' && $removal === '') {
            TableRegistry::get('Cemetery.CemeteryPlots')->updateAll(['status' => 'occupied'], ['id' => (int)$plot->id]);
        }
        $this->_putFlash('Inumação guardada.');

        return $this->_redirectTo('/gestao/cemiterio/sepulturas/' . $plot->id);
    }

/**
 * Delete page of a concession or a burial (GET confirms, POST deletes).
 *
 * @param string $table Table (alias in the module).
 * @param \Nata\ORM\Entity $child Row.
 * @param string $title Title of the page.
 * @param string $message What is going to be deleted (pt-PT).
 * @param string $done Message after deleting.
 * @return \Nata\Http\Response|null
 */
    private function _deleteChild(string $table, Entity $child, string $title, string $message, string $done) {
        $plotUrl = '/gestao/cemiterio/sepulturas/' . $child->plot_id;
        if (!$this->request->is('post')) {
            $this->_title($title);
            $this->set(['title_text' => $title, 'message' => $message, 'content_url' => $plotUrl]);
            $this->viewBuilder()->template('delete_child');

            return null;
        }
        TableRegistry::get('Cemetery.' . $table)->delete($child);
        $this->_putFlash($done);

        return $this->_redirectTo($plotUrl);
    }

/**
 * A plot of the tenant.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing or of another tenant.
 */
    private function _plot(int $id): Entity {
        return $this->_contentRow(TableRegistry::get('Cemetery.CemeteryPlots'), $id);
    }

/**
 * A concession or a burial of the tenant.
 *
 * @param string $table Table (alias in the module).
 * @param int $id Id.
 * @param string $notFound Message when missing (pt-PT).
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing or of another tenant.
 */
    private function _child(string $table, int $id, string $notFound): Entity {
        $row = TableRegistry::get('Cemetery.' . $table)->find()->where([$table . '.id' => $id])->first();
        if ($row === null) {
            throw new NotFoundException($notFound);
        }

        return $row;
    }

}
