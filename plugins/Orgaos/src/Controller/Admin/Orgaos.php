<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Orgaos\Controller\Admin;

use App\Controller\Admin\App;
use App\Core\Files\FileStorage;
use App\Core\Files\Uploads;
use DateTimeInterface;
use Orgaos\Model\Table\OrgaoMembers;
use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Orgaos: management (/gestao/orgaos). The terms of office and, in each one,
 * the members of the executivo and of the assembleia. A new term leaves the
 * previous ones as they are (public history); it can start with a copy of the
 * current members.
 */
class Orgaos extends App {

/**
 * The terms, newest first, with the current one marked.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Órgãos');
        $terms = TableRegistry::get('Orgaos.OfficeTerms');
        $current = $terms->current();
        $counts = [];
        foreach (TableRegistry::get('Orgaos.OrgaoMembers')->find()->select(['OrgaoMembers.office_term_id'])->hydrate(false)->toArray() as $row) {
            $counts[(int)$row['office_term_id']] = ($counts[(int)$row['office_term_id']] ?? 0) + 1;
        }
        $this->set([
            'terms' => $terms->newestFirst(),
            'current_id' => $current ? (int)$current->id : null,
            'counts' => $counts,
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * New term, optionally with a copy of the current members.
 *
 * @return \Nata\Http\Response|null
 */
    public function addTerm() {
        $this->_title('Novo mandato');
        $this->viewBuilder()->template('term_edit');
        $current = TableRegistry::get('Orgaos.OfficeTerms')->current();
        $form = $this->Form->get('Orgaos.OfficeTerm/Main', ['action' => '/gestao/orgaos/mandatos/novo']);
        if ($current === null) {
            $form->elements()->remove('copy_members');
        }
        $this->set(['term' => null, 'can_copy' => $current !== null]);
        if (!$form->isValid() || !$this->_checkDates($form)) {
            return null;
        }

        $term = TableRegistry::get('Orgaos.OfficeTerms')->save($this->_termValues($form));
        if ($current !== null && in_array('1', array_map('strval', (array)$form->data('copy_members')), true)) {
            $members = TableRegistry::get('Orgaos.OrgaoMembers');
            foreach ($members->find()->where(['OrgaoMembers.office_term_id' => (int)$current->id])->toArray() as $member) {
                // The photo file is shared: it is only deleted when no member uses it.
                $members->save([
                    'office_term_id' => (int)$term->id,
                    'orgao' => $member->orgao,
                    'name' => $member->name,
                    'role' => $member->role,
                    'party' => $member->party,
                    'responsibilities' => $member->responsibilities,
                    'photo_path' => $member->photo_path,
                    'position' => (int)$member->position,
                ]);
            }
        }
        $this->_putFlash('Mandato criado.');

        return $this->_redirectTo('/gestao/orgaos/mandatos/' . $term->id);
    }

/**
 * Edit the name and the dates of a term.
 *
 * @param string|null $id Term.
 * @return \Nata\Http\Response|null
 */
    public function editTerm($id = null) {
        $term = $this->_term((int)$id);
        $this->_title('Editar mandato');
        $this->viewBuilder()->template('term_edit');
        $form = $this->Form->get('Orgaos.OfficeTerm/Main', ['action' => '/gestao/orgaos/mandatos/' . $term->id . '/editar', 'data' => [
            'name' => (string)$term->name,
            'starts_on' => $term->startDate(),
            'ends_on' => $term->endDate(),
        ]]);
        $form->elements()->remove('copy_members');
        $this->set(['term' => $term, 'can_copy' => false]);
        if (!$form->isValid() || !$this->_checkDates($form)) {
            return null;
        }
        TableRegistry::get('Orgaos.OfficeTerms')->save(['id' => (int)$term->id] + $this->_termValues($form));
        $this->_putFlash('Mandato guardado.');

        return $this->_redirectTo('/gestao/orgaos/mandatos/' . $term->id);
    }

/**
 * A term: its members by orgao.
 *
 * @param string|null $id Term.
 * @return void
 */
    public function term($id = null): void {
        $term = $this->_term((int)$id);
        $this->_title('Mandato ' . $term->name);
        $this->set([
            'term' => $term,
            'groups' => TableRegistry::get('Orgaos.OrgaoMembers')->byOrgao((int)$term->id),
            'orgaos' => OrgaoMembers::ORGAOS,
            'president' => TableRegistry::get('Orgaos.OrgaoMembers')->president((int)$term->id),
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * The president's message of a term: the text and whether it appears on the
 * home page (only one term shows it there: choosing it clears the others).
 *
 * @param string|null $id Term.
 * @return \Nata\Http\Response|null
 */
    public function message($id = null) {
        $term = $this->_term((int)$id);
        $this->_title('Mensagem do presidente');
        $form = $this->Form->get('Orgaos.OfficeTerm/Message', ['action' => '/gestao/orgaos/mandatos/' . $term->id . '/mensagem', 'data' => [
            'president_message' => (string)$term->president_message,
            'president_message_on_home' => (int)$term->president_message_on_home,
        ]]);
        $this->set(['term' => $term, 'president' => TableRegistry::get('Orgaos.OrgaoMembers')->president((int)$term->id)]);
        if (!$form->isValid()) {
            return null;
        }
        $message = trim((string)$form->data('president_message'));
        $onHome = $message !== '' && $this->_checked($form->data('president_message_on_home'));
        $terms = TableRegistry::get('Orgaos.OfficeTerms');
        if ($onHome) {
            foreach ($terms->find()->where(['OfficeTerms.president_message_on_home' => 1, 'OfficeTerms.id !=' => (int)$term->id])->toArray() as $other) {
                $terms->save(['id' => (int)$other->id, 'president_message_on_home' => 0]);
            }
        }
        $terms->save(['id' => (int)$term->id, 'president_message' => $message === '' ? null : $message, 'president_message_on_home' => (int)$onHome]);
        $this->_putFlash('Mensagem guardada.');

        return $this->_redirectTo('/gestao/orgaos/mandatos/' . $term->id);
    }

/**
 * Whether a single checkbox came checked (a value or a list of values).
 *
 * @param mixed $value Submitted value.
 * @return bool
 */
    private function _checked(mixed $value): bool {
        foreach ((array)$value as $item) {
            if ((string)$item === '1') {
                return true;
            }
        }

        return false;
    }

/**
 * New member of a term.
 *
 * @param string|null $id Term.
 * @return \Nata\Http\Response|null
 */
    public function addMember($id = null) {
        $term = $this->_term((int)$id);
        $orgao = (string)$this->request->query('orgao');

        return $this->_memberForm($term, null, ['orgao' => isset(OrgaoMembers::ORGAOS[$orgao]) ? $orgao : 'executivo']);
    }

/**
 * Edit a member.
 *
 * @param string|null $id Member.
 * @return \Nata\Http\Response|null
 */
    public function editMember($id = null) {
        $member = $this->_member((int)$id);

        return $this->_memberForm($this->_term((int)$member->office_term_id), $member, [
            'orgao' => (string)$member->orgao,
            'name' => (string)$member->name,
            'role' => (string)$member->role,
            'party' => (string)$member->party,
            'responsibilities' => (string)$member->responsibilities,
            'position' => (string)(int)$member->position,
        ]);
    }

/**
 * Delete a member (confirmation, then POST).
 *
 * @param string|null $id Member.
 * @return \Nata\Http\Response|null
 */
    public function deleteMember($id = null) {
        $member = $this->_member((int)$id);
        $termUrl = '/gestao/orgaos/mandatos/' . $member->office_term_id;
        if (!$this->request->is('post')) {
            $this->_title('Apagar membro');
            $this->set(['member' => $member, 'content_url' => $termUrl]);

            return null;
        }
        TableRegistry::get('Orgaos.OrgaoMembers')->deleteAll(['id' => (int)$member->id]);
        $this->_deletePhotoIfUnused((string)$member->photo_path);
        $this->_putFlash('Membro apagado.');

        return $this->_redirectTo($termUrl);
    }

/**
 * The member form (new or existing).
 *
 * @param \Nata\ORM\Entity $term Term.
 * @param \Nata\ORM\Entity|null $member Member being edited.
 * @param array $data Initial values.
 * @return \Nata\Http\Response|null
 */
    private function _memberForm(Entity $term, ?Entity $member, array $data) {
        $this->_title($member === null ? 'Novo membro' : 'Editar membro');
        $this->viewBuilder()->template('member_edit');
        $action = $member === null ? '/gestao/orgaos/mandatos/' . $term->id . '/membros/novo' : '/gestao/orgaos/membros/' . $member->id . '/editar';
        $form = $this->Form->get('Orgaos.OrgaoMember/Main', ['action' => $action, 'data' => $data]);
        if ($member === null || empty($member->photo_path)) {
            $form->elements()->remove('remove_photo');
        } else {
            $form->currentUpload('photo', ['image' => (string)$member->photo_path, 'alt' => 'Fotografia atual'], 'Escolher outra fotografia');
        }
        $this->set([
            'term' => $term,
            'member' => $member,
        ]);
        if (!$form->isValid()) {
            return null;
        }
        $position = trim((string)$form->data('position'));
        if ($position !== '' && !ctype_digit($position)) {
            $form->fieldError('position', 'Escreva um número inteiro, por exemplo 1.');

            return null;
        }
        $photo = Uploads::fromForm($form, 'photo', OrgaoMembers::PHOTO_TYPES, 1, OrgaoMembers::PHOTO_MAX_BYTES);
        if ($photo->error() !== null) {
            $form->fieldError('photo', (string)$photo->error());

            return null;
        }

        $values = [
            'office_term_id' => (int)$term->id,
            'orgao' => isset(OrgaoMembers::ORGAOS[(string)$form->data('orgao')]) ? (string)$form->data('orgao') : 'executivo',
            'name' => trim((string)$form->data('name')),
            'role' => trim((string)$form->data('role')),
            'party' => trim((string)$form->data('party')) ?: null,
            'responsibilities' => trim((string)$form->data('responsibilities')) ?: null,
            'position' => (int)$position,
        ];
        $oldPhoto = $member === null ? '' : (string)$member->photo_path;
        if ($photo->count() > 0) {
            $values['photo_path'] = (string)$photo->storePublic('orgaos')[0]->path;
        } elseif (in_array('1', array_map('strval', (array)$form->data('remove_photo')), true)) {
            $values['photo_path'] = null;
        }
        if ($member !== null) {
            $values['id'] = (int)$member->id;
        }
        TableRegistry::get('Orgaos.OrgaoMembers')->save($values);
        if ($oldPhoto !== '' && array_key_exists('photo_path', $values)) {
            $this->_deletePhotoIfUnused($oldPhoto);
        }
        $this->_putFlash('Membro guardado.');

        return $this->_redirectTo('/gestao/orgaos/mandatos/' . $term->id);
    }

/**
 * The end, when given, must be after the start.
 *
 * @param \Nata\Form\Form $form Form of the term.
 * @return bool
 */
    private function _checkDates(Form $form): bool {
        $start = (string)$this->_ymd($form->data('starts_on'));
        $end = (string)$this->_ymd($form->data('ends_on'));
        if ($end !== '' && $end <= $start) {
            $form->fieldError('ends_on', 'O fim tem de ser depois do início.');

            return false;
        }

        return true;
    }

/**
 * Values of a term from its form.
 *
 * @param \Nata\Form\Form $form Form.
 * @return array
 */
    private function _termValues(Form $form): array {
        return [
            'name' => trim((string)$form->data('name')),
            'starts_on' => $this->_ymd($form->data('starts_on')),
            'ends_on' => $this->_ymd($form->data('ends_on')) ?: null,
        ];
    }

/**
 * A date value of a form as Y-m-d ('' when empty).
 *
 * @param mixed $value Value.
 * @return string
 */
    private function _ymd(mixed $value): string {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return substr(trim((string)$value), 0, 10);
    }

/**
 * Deletes a photo of the orgaos if no member (of any term) still uses it.
 *
 * @param string $path Path relative to public/.
 * @return void
 */
    private function _deletePhotoIfUnused(string $path): void {
        if ($path === '' || TableRegistry::get('Orgaos.OrgaoMembers')->exists(['OrgaoMembers.photo_path' => $path])) {
            return;
        }
        $file = TableRegistry::get('Files.Files')->find()->where(['Files.path' => $path, 'Files.store' => FileStorage::PUBLIC])->first();
        if ($file !== null) {
            FileStorage::delete($file);
        }
    }

/**
 * A term of the tenant.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing or of another tenant.
 */
    private function _term(int $id): Entity {
        $term = TableRegistry::get('Orgaos.OfficeTerms')->find()->where(['OfficeTerms.id' => $id])->first();
        if ($term === null) {
            throw new NotFoundException('Mandato não encontrado.');
        }

        return $term;
    }

/**
 * A member of the tenant.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing or of another tenant.
 */
    private function _member(int $id): Entity {
        $member = TableRegistry::get('Orgaos.OrgaoMembers')->find()->where(['OrgaoMembers.id' => $id])->first();
        if ($member === null) {
            throw new NotFoundException('Membro não encontrado.');
        }

        return $member;
    }

}
