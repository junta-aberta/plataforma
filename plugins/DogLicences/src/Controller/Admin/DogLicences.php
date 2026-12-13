<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace DogLicences\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Core\Search\SearchProviders;
use DogLicences\Model\Table\DogLicences as LicencesTable;
use DogLicences\Service\Licences;
use MethodNotAllowedException;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * The register of the dog licences (/gestao/licencas-caes): the licences
 * created by the concluded requests of the service «Licença de canídeo» or
 * written by hand, numbered per year (12/2026), with the filters «Por
 * averbar no SIAC», «A caducar», «Caducadas» and «Todas» and a search; each
 * one can be changed, marked as recorded in SIAC and deleted.
 */
class DogLicences extends App {

    use ManagesContent;

/**
 * Description of the content (ManagesContent: the delete).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'DogLicences.DogLicences',
            'form' => 'DogLicences.DogLicence/Main',
            'url' => '/gestao/licencas-caes',
            'order' => ['DogLicences.year' => 'DESC', 'DogLicences.number' => 'DESC'],
            'titles' => ['index' => 'Licenças de canídeos', 'add' => 'Nova licença', 'edit' => 'Licença', 'delete' => 'Apagar licença'],
            'messages' => ['saved' => 'Licença guardada.', 'deleted' => 'Licença apagada.', 'notFound' => 'Licença não encontrada.'],
        ];
    }

/**
 * The list, with the filter of the address (estado) and the words (q).
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Licenças de canídeos');
        $table = TableRegistry::get('DogLicences.DogLicences');
        $today = (new Licences())->today();
        $expiring = ['today' => $today, 'days' => (int)Configure::read('DogLicences.expiringDays')];
        $filter = (string)$this->request->query('estado');
        $filter = isset(LicencesTable::FILTERS[$filter]) ? $filter : 'todas';
        $query = match ($filter) {
            'por-averbar' => $table->find('toRecord'),
            'a-caducar' => $table->find('expiring', $expiring),
            'caducadas' => $table->find('expired', ['today' => $today]),
            default => $table->find()->order(['DogLicences.year' => 'DESC', 'DogLicences.number' => 'DESC']),
        };
        $words = trim((string)$this->request->query('q'));
        if ($words !== '') {
            $query->andWhere($this->_wordConditions($words));
        }
        $this->paginate = ['limit' => 50, 'maxLimit' => 50, 'whitelist' => ['page']];
        $licences = $this->paginate($query)->toArray();
        $pagination = $this->_pagination('DogLicences');
        $pagination['query'] = http_build_query(array_filter(['estado' => $filter === 'todas' ? null : $filter, 'q' => $words === '' ? null : $words]));
        $this->set([
            'licences' => $licences,
            'pagination' => $pagination,
            'filter' => $filter,
            'filters' => LicencesTable::FILTERS,
            'counts' => [
                'por-averbar' => $table->find('toRecord')->count(),
                'a-caducar' => $table->find('expiring', $expiring)->count(),
                'caducadas' => $table->find('expired', ['today' => $today])->count(),
                'todas' => $table->find()->count(),
            ],
            'words' => $words,
            'today' => $today,
            'expiring_days' => (int)Configure::read('DogLicences.expiringDays'),
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * A new licence, written by hand.
 *
 * @return mixed
 */
    public function add() {
        return $this->_edit(null);
    }

/**
 * A licence.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_edit((int)$id);
    }

/**
 * Marks a licence as recorded in SIAC today (POST with CSRF, button of the
 * list and of the licence).
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 */
    public function record($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão «Averbada hoje».');
        }
        $table = TableRegistry::get('DogLicences.DogLicences');
        $licence = $this->_contentRow($table, (int)$id);
        if ($licence->siac_recorded_on === null) {
            $licence->set('siac_recorded_on', (new Licences())->today());
            $table->save($licence);
        }
        $this->_putFlash(sprintf('Licença %s averbada no SIAC.', $licence->code()));

        return $this->_redirectTo((string)$this->request->data('back') === 'licence' ? '/gestao/licencas-caes/' . (int)$licence->id : '/gestao/licencas-caes?estado=por-averbar');
    }

/**
 * Deletes a licence (confirmation first).
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        return $this->_contentDelete((int)$id);
    }

/**
 * The page of a new licence or of an existing one; on a valid submission,
 * saves (a new one gets its number) and shows it.
 *
 * @param int|null $id Licence, or null for a new one.
 * @return mixed
 */
    private function _edit(?int $id) {
        $table = TableRegistry::get('DogLicences.DogLicences');
        $service = new Licences();
        $licence = $id === null ? $table->newEntity(['kind' => LicencesTable::FIRST, 'valid_from' => $service->today()]) : $this->_contentRow($table, $id);
        $this->_title($licence->isNew() ? 'Nova licença' : 'Licença ' . $licence->code());
        $this->viewBuilder()->template('edit');
        if ($licence->fee !== null && (string)$licence->fee !== '') {
            $licence->set('fee', str_replace('.', ',', (string)$licence->fee));
        }
        $this->set(['entity' => $licence, 'today' => $service->today(), 'flash' => $this->_takeFlash()]);
        $form = $this->Form->get('DogLicences.DogLicence/Main', ['data' => $licence]);
        if (!$form->isValid()) {
            return null;
        }
        $errors = $this->_errors($licence);
        foreach ($errors as $field => $message) {
            $form->fieldError($field, $message);
        }
        if ($errors !== []) {
            return null;
        }
        $isNew = $licence->isNew();
        $this->_beforeSave($licence);
        if (!$service->save($licence)) {
            $form->formError('Não foi possível guardar. Tente novamente.');

            return null;
        }
        $this->_putFlash($isNew ? sprintf('Licença registada com o número %s.', $licence->code()) : 'Licença guardada.');

        return $this->_redirectTo('/gestao/licencas-caes/' . (int)$licence->id);
    }

/**
 * The checks of the fields together.
 *
 * @param \Nata\ORM\Entity $licence Licence with the form's data.
 * @return array<string, string>
 */
    private function _errors(Entity $licence): array {
        $errors = [];
        if (!isset(LicencesTable::KINDS[(string)$licence->get('kind')])) {
            $errors['kind'] = 'Escolha primeira licença ou renovação.';
        }
        if (LicencesTable::normalTransponder((string)$licence->get('transponder')) === '') {
            $errors['transponder'] = 'Escreva o número do transponder.';
        }
        $fee = trim((string)$licence->get('fee'));
        if ($fee !== '' && Licences::decimalFee($fee) === null) {
            $errors['fee'] = 'Escreva o valor em euros, por exemplo 5,00.';
        }
        $recorded = trim((string)$licence->get('siac_recorded_on'));
        if ($recorded !== '' && LicencesTable::ymd($recorded) > (new Licences())->today()) {
            $errors['siac_recorded_on'] = 'O averbamento não pode ser num dia que ainda não chegou.';
        }

        return $errors;
    }

/**
 * The empty values as null and the fee as a decimal.
 *
 * @param \Nata\ORM\Entity $licence Licence.
 * @return void
 */
    private function _beforeSave(Entity $licence): void {
        foreach (['previous_number', 'email', 'phone', 'breed', 'insurance', 'exemption', 'notes', 'siac_recorded_on'] as $field) {
            $value = trim((string)$licence->get($field));
            $licence->set($field, $value === '' ? null : $value);
        }
        if ($licence->get('siac_recorded_on') !== null) {
            $licence->set('siac_recorded_on', LicencesTable::ymd($licence->get('siac_recorded_on')));
        }
        $licence->set('fee', $licence->get('exemption') === null ? Licences::decimalFee($licence->get('fee')) : null);
        if ($licence->get('kind') === LicencesTable::FIRST) {
            $licence->set('previous_number', null);
        }
    }

/**
 * The conditions of the words of the search (holder, dog, transponder), or
 * of a number «12/2026».
 *
 * @param string $words Words.
 * @return array
 */
    private function _wordConditions(string $words): array {
        if (preg_match('/^(\d+)\s*\/\s*(\d{4})$/', $words, $match) === 1) {
            return ['DogLicences.number' => (int)$match[1], 'DogLicences.year' => (int)$match[2]];
        }
        $transponder = LicencesTable::normalTransponder($words);
        if (preg_match('/^\d{6,}$/', $transponder) === 1) {
            return ['DogLicences.transponder LIKE' => '%' . $transponder . '%'];
        }

        return SearchProviders::conditions(preg_split('/\s+/u', $words) ?: [], ['DogLicences.name', 'DogLicences.dog_name', 'DogLicences.transponder', 'DogLicences.email']);
    }

}
