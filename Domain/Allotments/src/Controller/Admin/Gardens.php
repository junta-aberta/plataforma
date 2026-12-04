<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Allotments\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use Domain\Allotments\Service\GardenApplications;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Community gardens: management (/gestao/hortas). The gardens (ManagesContent)
 * and, on the page of each, its plots with their holders, the waiting list
 * and the notice to the holders.
 */
class Gardens extends App {

    use ManagesContent;

/**
 * List of the gardens.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
    }

/**
 * New garden.
 *
 * @return mixed
 */
    public function add() {
        return $this->_contentEdit(null);
    }

/**
 * Edit a garden.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a garden without plots nor applications.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        $garden = $this->_garden((int)$id);
        if (TableRegistry::get('Allotments.AllotmentPlots')->exists(['AllotmentPlots.garden_id' => (int)$garden->id])
            || TableRegistry::get('Allotments.AllotmentApplications')->exists(['AllotmentApplications.garden_id' => (int)$garden->id])) {
            $this->_putFlash('Esta horta tem talhões ou candidaturas e não pode ser apagada. Para a tirar do site, edite-a e desmarque «Visível no site».');

            return $this->_redirectTo('/gestao/hortas/' . $garden->id);
        }

        return $this->_contentDelete((int)$garden->id);
    }

/**
 * A garden: its plots with the current holder of each, and the waiting list.
 *
 * @param string|null $id Id.
 * @return void
 */
    public function view($id = null): void {
        $garden = $this->_garden((int)$id);
        $this->_title((string)$garden->name);
        $holders = [];
        foreach (TableRegistry::get('Allotments.AllotmentApplications')->find('holding', ['garden_id' => (int)$garden->id])->toArray() as $holder) {
            $holders[(int)$holder->plot_id] = $holder;
        }
        $this->set([
            'garden' => $garden,
            'plots' => TableRegistry::get('Allotments.AllotmentPlots')->ofGarden((int)$garden->id),
            'holders' => $holders,
            'waiting' => (new GardenApplications())->waitingList((int)$garden->id),
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * Add plots to a garden: one per line, "code; area". The codes that already
 * exist are left as they are.
 *
 * @param string|null $gardenId Garden.
 * @return mixed
 */
    public function addPlots($gardenId = null) {
        $garden = $this->_garden((int)$gardenId);
        $this->_title('Acrescentar talhões: ' . $garden->name);
        $this->set(['heading' => 'Acrescentar talhões', 'garden' => $garden, 'form_name' => 'Allotments.AllotmentPlot/Main', 'fields' => ['plots'], 'button' => 'Acrescentar']);
        $this->viewBuilder()->template('child');
        $form = $this->Form->get('Allotments.AllotmentPlot/Main');
        if (!$form->isValid()) {
            return null;
        }
        $table = TableRegistry::get('Allotments.AllotmentPlots');
        $existing = array_map('mb_strtolower', $table->codes((int)$garden->id));
        $added = 0;
        $errors = [];
        foreach (preg_split('/\R/', (string)(((array)$form->data())['plots'] ?? '')) ?: [] as $number => $line) {
            if (trim($line) === '') {
                continue;
            }
            $parts = array_map('trim', explode(';', $line, 2));
            $code = $parts[0];
            $area = str_replace(',', '.', preg_replace('/\s*m(²|2)?$/u', '', $parts[1] ?? ''));
            if ($code === '' || mb_strlen($code) > 20 || ($area !== '' && (!is_numeric($area) || (float)$area <= 0 || (float)$area > 65000))) {
                $errors[] = sprintf('linha %d', $number + 1);
                continue;
            }
            if (in_array(mb_strtolower($code), $existing, true)) {
                continue;
            }
            $table->save(['garden_id' => (int)$garden->id, 'code' => $code, 'area' => $area === '' ? null : (int)round((float)$area)]);
            $existing[] = mb_strtolower($code);
            $added++;
        }
        if ($errors !== [] && $added === 0) {
            $form->fieldError('plots', sprintf('Não foi possível ler: %s. Cada linha tem um código de até 20 caracteres e, depois de um ponto e vírgula, a área em m².', implode(', ', $errors)));

            return null;
        }
        $message = $added === 1 ? '1 talhão acrescentado.' : sprintf('%d talhões acrescentados.', $added);
        if ($errors !== []) {
            $message .= sprintf(' Ficaram de fora (%s).', implode(', ', $errors));
        }
        $this->_putFlash($message);

        return $this->_redirectTo('/gestao/hortas/' . $garden->id);
    }

/**
 * Delete a plot never assigned.
 *
 * @param string|null $id Plot.
 * @return mixed
 */
    public function deletePlot($id = null) {
        $plot = TableRegistry::get('Allotments.AllotmentPlots')->find()->where(['AllotmentPlots.id' => (int)$id])->first();
        if ($plot === null) {
            throw new NotFoundException('Talhão não encontrado.');
        }
        $gardenUrl = '/gestao/hortas/' . $plot->garden_id;
        if (TableRegistry::get('Allotments.AllotmentApplications')->exists(['AllotmentApplications.plot_id' => (int)$plot->id])) {
            $this->_putFlash(sprintf('O talhão %s já foi atribuído e fica no histórico: não pode ser apagado.', $plot->code));

            return $this->_redirectTo($gardenUrl);
        }
        if (!$this->request->is('post')) {
            $this->_title('Apagar talhão');
            $this->set(['title_text' => 'Apagar talhão', 'message' => sprintf('Vai apagar o talhão %s.', $plot->code), 'content_url' => $gardenUrl]);
            $this->viewBuilder()->template('delete_child');

            return null;
        }
        TableRegistry::get('Allotments.AllotmentPlots')->delete($plot);
        $this->_putFlash('Talhão apagado.');

        return $this->_redirectTo($gardenUrl);
    }

/**
 * Email a notice to the holders of the plots of the garden.
 *
 * @param string|null $gardenId Garden.
 * @return mixed
 */
    public function notice($gardenId = null) {
        $garden = $this->_garden((int)$gardenId);
        $this->_title('Aviso aos horticultores: ' . $garden->name);
        $this->set(['heading' => 'Aviso aos horticultores', 'garden' => $garden, 'form_name' => 'Allotments.AllotmentNotice/Main', 'fields' => ['subject', 'message'], 'button' => 'Enviar', 'intro' => 'O aviso segue por email para quem tem hoje um talhão nesta horta. Por exemplo: um corte de água, a mudança do horário de rega, um dia de limpeza.']);
        $this->viewBuilder()->template('child');
        $form = $this->Form->get('Allotments.AllotmentNotice/Main');
        if (!$form->isValid()) {
            return null;
        }
        $data = (array)$form->data();
        $sent = (new GardenApplications())->noticeToHolders($garden, trim((string)($data['subject'] ?? '')), (string)($data['message'] ?? ''));
        $this->_putFlash($sent === 0 ? 'Ninguém tem talhão nesta horta: o aviso não foi enviado.' : ($sent === 1 ? 'Aviso enviado a 1 pessoa.' : sprintf('Aviso enviado a %d pessoas.', $sent)));

        return $this->_redirectTo('/gestao/hortas/' . $garden->id);
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'Allotments.AllotmentGardens',
            'form' => 'Allotments.Garden/Main',
            'url' => '/gestao/hortas',
            'order' => ['AllotmentGardens.name' => 'ASC'],
            'titles' => [
                'index' => 'Hortas comunitárias',
                'add' => 'Nova horta',
                'edit' => 'Editar horta',
                'delete' => 'Apagar horta',
            ],
            'messages' => [
                'saved' => 'Horta guardada.',
                'deleted' => 'Horta apagada.',
                'notFound' => 'Horta não encontrada.',
            ],
            'defaults' => ['published' => 1, 'applications_open' => 1],
        ];
    }

/**
 * Empty values as null, the checkboxes as 0/1.
 *
 * @param \Nata\ORM\Entity $entity Garden.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        foreach (['address', 'description', 'rules', 'watering', 'fee'] as $field) {
            $value = trim((string)$entity->get($field));
            $entity->set($field, $value === '' ? null : $value);
        }
        foreach (['applications_open', 'published'] as $field) {
            $value = $entity->get($field);
            $entity->set($field, (int)(is_array($value) ? in_array('1', array_map('strval', $value), true) : (string)$value === '1'));
        }
    }

/**
 * After saving, the page of the garden.
 *
 * @param \Nata\ORM\Entity $entity Garden.
 * @return string
 */
    protected function _afterContentSaveUrl(Entity $entity): string {
        return '/gestao/hortas/' . $entity->id;
    }

/**
 * A garden of the tenant.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing or of another tenant.
 */
    private function _garden(int $id): Entity {
        $garden = TableRegistry::get('Allotments.AllotmentGardens')->find()->where(['AllotmentGardens.id' => $id])->first();
        if ($garden === null) {
            throw new NotFoundException('Horta não encontrada.');
        }

        return $garden;
    }

}
