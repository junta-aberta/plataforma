<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace AcaoSocial\Controller\Admin;

use AcaoSocial\Model\Table\AcaoSocialContacts;
use AcaoSocial\Model\Table\AcaoSocialHouseholds;
use AcaoSocial\Model\Table\AcaoSocialSupports;
use AcaoSocial\Service\Households;
use App\Controller\Admin\App;
use App\Core\Calendar\BusinessDays;
use App\Core\Content\Sequence;
use App\Core\Search\SearchProviders;
use ForbiddenException;
use MethodNotAllowedException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * The acao social (/gestao/acao-social): the processes of the households the
 * junta supports, each with the supports given and the record of the
 * contacts, and the figures of a year. Sensitive data: only the accounts
 * with the permission acao_social/view see it (acao_social/edit changes it),
 * whatever their role, and each opening of a process is in the audit log.
 */
class AcaoSocial extends App {

/**
 * Only with the permission.
 *
 * @return mixed
 * @throws \ForbiddenException Without the permission.
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $user = $this->getAuthUser();
        if ($user !== null && !Households::canView((int)$user->id)) {
            throw new ForbiddenException('A ação social tem dados sensíveis: só a vê quem tem a permissão «Ver os processos da ação social», dada pelo administrador da junta.');
        }

        return $result;
    }

/**
 * The processes: the open ones (or ?estado=encerrados), with a search.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Ação social');
        $closed = (string)$this->request->query('estado') === 'encerrados';
        $query = TableRegistry::get('AcaoSocial.AcaoSocialHouseholds')->find()
            ->andWhere(['AcaoSocialHouseholds.status' => $closed ? AcaoSocialHouseholds::CLOSED : AcaoSocialHouseholds::OPEN]);
        $words = trim((string)$this->request->query('q'));
        if ($words !== '') {
            $query->andWhere(ctype_digit($words) ? ['OR' => ['AcaoSocialHouseholds.number' => (int)$words, 'AcaoSocialHouseholds.nif' => $words]] : SearchProviders::conditions(preg_split('/\s+/u', $words) ?: [], ['AcaoSocialHouseholds.holder_name', 'AcaoSocialHouseholds.address']));
        }
        $this->paginate = ['limit' => 50, 'maxLimit' => 50, 'whitelist' => ['page']];
        $households = $this->paginate($query->order(['AcaoSocialHouseholds.number' => 'DESC']))->toArray();
        $pagination = $this->_pagination('AcaoSocialHouseholds');
        $pagination['query'] = http_build_query(array_filter(['estado' => $closed ? 'encerrados' : null, 'q' => $words === '' ? null : $words]));
        $this->set([
            'households' => $households,
            'pagination' => $pagination,
            'closed' => $closed,
            'words' => $words,
            'today' => BusinessDays::today(),
            'can_edit' => Households::canEdit((int)$this->getAuthUser()->id),
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * A new process.
 *
 * @return mixed
 */
    public function add() {
        return $this->_edit(null);
    }

/**
 * The data of a process.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_edit((int)$id);
    }

/**
 * A process: the household, the supports and the contacts; with the
 * permission to edit, a new support and a new contact.
 *
 * @param string|null $id Id.
 * @return mixed
 * @throws \MethodNotAllowedException A POST without a form, or without the permission to edit.
 */
    public function view($id = null) {
        $household = $this->_household((int)$id);
        $user = $this->getAuthUser();
        $canEdit = Households::canEdit((int)$user->id);
        $this->_title(sprintf('Processo n.º %d', (int)$household->number));
        $today = BusinessDays::today();
        $support = $this->Form->get('AcaoSocial.Support/Main', ['action' => '/gestao/acao-social/' . (int)$household->id, 'data' => ['given_on' => $today]]);
        $contact = $this->Form->get('AcaoSocial.Contact/Main', ['action' => '/gestao/acao-social/' . (int)$household->id, 'data' => ['happened_on' => $today, 'kind' => 'meeting']]);
        $this->set([
            'household' => $household,
            'supports' => TableRegistry::get('AcaoSocial.AcaoSocialSupports')->find()->andWhere(['AcaoSocialSupports.household_id' => (int)$household->id])->order(['AcaoSocialSupports.given_on' => 'DESC', 'AcaoSocialSupports.id' => 'DESC'])->toArray(),
            'contacts' => TableRegistry::get('AcaoSocial.AcaoSocialContacts')->find()->andWhere(['AcaoSocialContacts.household_id' => (int)$household->id])->order(['AcaoSocialContacts.happened_on' => 'DESC', 'AcaoSocialContacts.id' => 'DESC'])->toArray(),
            'support_kinds' => AcaoSocialSupports::KINDS,
            'contact_kinds' => AcaoSocialContacts::KINDS,
            'can_edit' => $canEdit,
            'today' => $today,
            'flash' => $this->_takeFlash(),
        ]);
        if (!$this->request->is('post')) {
            Households::audit('acao_social.viewed', $user, $household, 'Acao social process opened');

            return null;
        }
        if (!$canEdit) {
            throw new MethodNotAllowedException('Só quem tem a permissão de alterar a ação social regista apoios e contactos.');
        }
        if ($support->submitted()) {
            if (!$support->isValid()) {
                return null;
            }
            $data = (array)$support->data();
            $amount = $this->_amount((string)($data['amount'] ?? ''));
            if ($amount === false) {
                $support->fieldError('amount', 'Escreva um valor em euros, por exemplo 25,50.');

                return null;
            }
            if (!isset(AcaoSocialSupports::KINDS[(string)($data['kind'] ?? '')])) {
                $support->fieldError('kind', 'Escolha o apoio.');

                return null;
            }
            TableRegistry::get('AcaoSocial.AcaoSocialSupports')->save([
                'household_id' => (int)$household->id,
                'kind' => (string)$data['kind'],
                'given_on' => Households::ymd($data['given_on'] ?? $today),
                'description' => trim((string)($data['description'] ?? '')) ?: null,
                'amount' => $amount,
                'created_by' => (int)$user->id,
            ]);
            Households::audit('acao_social.support', $user, $household, 'Support recorded');
            $this->_putFlash('Apoio registado.');

            return $this->_redirectTo('/gestao/acao-social/' . (int)$household->id . '#apoios');
        }
        if (!$contact->submitted()) {
            throw new MethodNotAllowedException('Pedido inválido.');
        }
        if (!$contact->isValid()) {
            return null;
        }
        $data = (array)$contact->data();
        TableRegistry::get('AcaoSocial.AcaoSocialContacts')->save([
            'household_id' => (int)$household->id,
            'kind' => isset(AcaoSocialContacts::KINDS[(string)($data['kind'] ?? '')]) ? (string)$data['kind'] : 'meeting',
            'happened_on' => Households::ymd($data['happened_on'] ?? $today),
            'notes' => trim((string)($data['notes'] ?? '')),
            'created_by' => (int)$user->id,
        ]);
        Households::audit('acao_social.contact', $user, $household, 'Contact recorded');
        $this->_putFlash('Contacto registado.');

        return $this->_redirectTo('/gestao/acao-social/' . (int)$household->id . '#contactos');
    }

/**
 * Deletes a support or a contact recorded by mistake (POST).
 *
 * @param string|null $kind apoio or contacto.
 * @param string|null $id Id.
 * @return mixed
 * @throws \MethodNotAllowedException Not a POST.
 * @throws \NotFoundException Unknown.
 */
    public function deleteRecord($kind = null, $id = null) {
        $this->_requireEdit();
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão da página do processo.');
        }
        $table = TableRegistry::get($kind === 'apoio' ? 'AcaoSocial.AcaoSocialSupports' : 'AcaoSocial.AcaoSocialContacts');
        $record = $table->find()->andWhere([$table->alias() . '.id' => (int)$id])->first();
        if ($record === null) {
            throw new NotFoundException('Registo não encontrado.');
        }
        $household = $this->_household((int)$record->household_id);
        $table->delete($record);
        Households::audit('acao_social.deleted', $this->getAuthUser(), $household, $kind === 'apoio' ? 'Support deleted' : 'Contact deleted');
        $this->_putFlash($kind === 'apoio' ? 'Apoio apagado.' : 'Contacto apagado.');

        return $this->_redirectTo('/gestao/acao-social/' . (int)$household->id);
    }

/**
 * The figures of a year (?ano=), for the report of activities: counts and
 * sums only.
 *
 * @return void
 */
    public function statistics(): void {
        $current = (int)substr(BusinessDays::today(), 0, 4);
        $year = (int)$this->request->query('ano');
        $year = $year >= 2000 && $year <= $current ? $year : $current;
        $this->_title('Ação social em ' . $year);
        $this->set(['year' => $year, 'years' => range($current, max(2000, $current - 9)), 'figures' => Households::statistics($year)]);
    }

/**
 * The page of a new process or of an existing one.
 *
 * @param int|null $id Process, or null.
 * @return mixed
 */
    private function _edit(?int $id) {
        $user = $this->_requireEdit();
        $table = TableRegistry::get('AcaoSocial.AcaoSocialHouseholds');
        $household = $id === null ? null : $this->_household($id);
        $this->_title($household === null ? 'Novo processo' : sprintf('Processo n.º %d', (int)$household->number));
        $this->viewBuilder()->template('edit');
        $data = $household === null ? ['opened_on' => BusinessDays::today(), 'status' => AcaoSocialHouseholds::OPEN] : [
            'holder_name' => (string)$household->holder_name,
            'nif' => (string)$household->nif,
            'address' => (string)$household->address,
            'phone' => (string)$household->phone,
            'email' => (string)$household->email,
            'members_text' => Households::membersText($household->members),
            'monthly_income' => $household->monthly_income === null ? '' : number_format((float)$household->monthly_income, 2, ',', ''),
            'referred_by' => (string)$household->referred_by,
            'situation' => (string)$household->situation,
            'opened_on' => Households::ymd($household->opened_on),
            'review_on' => $household->review_on === null ? '' : Households::ymd($household->review_on),
            'informed_on' => $household->informed_on === null ? '' : Households::ymd($household->informed_on),
            'status' => (string)$household->status,
            'closed_reason' => (string)$household->closed_reason,
        ];
        $form = $this->Form->get('AcaoSocial.Household/Main', ['data' => $data]);
        $this->set(['household' => $household]);
        if (!$form->isValid()) {
            return null;
        }
        $data = (array)$form->data();
        [$members, $error] = Households::parseMembers((string)($data['members_text'] ?? ''));
        if ($error !== null) {
            $form->fieldError('members_text', $error);
        }
        $income = $this->_amount((string)($data['monthly_income'] ?? ''));
        if ($income === false) {
            $form->fieldError('monthly_income', 'Escreva um valor em euros, por exemplo 820,50.');
        }
        $nif = preg_replace('/\D/', '', (string)($data['nif'] ?? '')) ?? '';
        if ($nif !== '' && strlen($nif) !== 9) {
            $form->fieldError('nif', 'O NIF tem 9 algarismos.');
        }
        $status = isset(AcaoSocialHouseholds::STATUSES[(string)($data['status'] ?? '')]) ? (string)$data['status'] : AcaoSocialHouseholds::OPEN;
        if ($error !== null || $income === false || ($nif !== '' && strlen($nif) !== 9)) {
            return null;
        }
        $optional = fn (string $field): ?string => trim((string)($data[$field] ?? '')) === '' ? null : trim((string)$data[$field]);
        $values = [
            'holder_name' => trim((string)$data['holder_name']),
            'nif' => $nif === '' ? null : $nif,
            'address' => $optional('address'),
            'phone' => $optional('phone'),
            'email' => $optional('email'),
            'members' => $members,
            'monthly_income' => $income,
            'referred_by' => $optional('referred_by'),
            'situation' => $optional('situation'),
            'opened_on' => Households::ymd($data['opened_on']),
            'review_on' => $optional('review_on') === null ? null : Households::ymd($data['review_on']),
            'informed_on' => $optional('informed_on') === null ? null : Households::ymd($data['informed_on']),
            'status' => $status,
            'closed_reason' => $status === AcaoSocialHouseholds::CLOSED ? $optional('closed_reason') : null,
        ];
        if ($household === null) {
            $household = Sequence::retry(function () use ($table, $values, $user) {
                return $table->save($values + ['number' => Sequence::next($table, 'number'), 'created_by' => (int)$user->id]);
            });
        } else {
            $closedOn = $household->closed_on === null ? null : Households::ymd($household->closed_on);
            $values['closed_on'] = $status === AcaoSocialHouseholds::CLOSED ? ($closedOn ?? BusinessDays::today()) : null;
            $household->set($values);
            $table->save($household);
        }
        if ($status === AcaoSocialHouseholds::CLOSED && $household->closed_on === null) {
            $household->set('closed_on', BusinessDays::today());
            $table->save($household);
        }
        Households::audit('acao_social.saved', $user, $household, 'Acao social process saved');
        $this->_putFlash(sprintf('Processo n.º %d guardado.', (int)$household->number));

        return $this->_redirectTo('/gestao/acao-social/' . (int)$household->id);
    }

/**
 * The process of an id (current tenant).
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Unknown (or of another tenant).
 */
    private function _household(int $id): Entity {
        $household = TableRegistry::get('AcaoSocial.AcaoSocialHouseholds')->find()->andWhere(['AcaoSocialHouseholds.id' => $id])->first();
        if ($household === null) {
            throw new NotFoundException('Processo não encontrado.');
        }

        return $household;
    }

/**
 * The logged-in account, with the permission to change the acao social.
 *
 * @return \Nata\ORM\Entity
 * @throws \ForbiddenException Without it.
 */
    private function _requireEdit(): Entity {
        $user = $this->getAuthUser();
        if (!Households::canEdit((int)$user->id)) {
            throw new ForbiddenException('Só quem tem a permissão «Alterar os processos da ação social» pode fazer isto.');
        }

        return $user;
    }

/**
 * An amount in euros as written («25,50», «1 200»), null when empty, false
 * when not a number.
 *
 * @param string $value Value.
 * @return string|false|null
 */
    private function _amount(string $value): string|false|null {
        $value = str_replace([' ', '€'], '', trim($value));
        if ($value === '') {
            return null;
        }
        $value = str_contains($value, ',') ? str_replace(['.', ','], ['', '.'], $value) : $value;
        if (preg_match('/^\d{1,8}(\.\d{1,2})?$/', $value) !== 1) {
            return false;
        }

        return number_format((float)$value, 2, '.', '');
    }

}
