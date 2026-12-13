<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Correspondence\Controller\Admin;

use App\Controller\Admin\App;
use App\Core\Admin\Reminders;
use App\Core\Calendar\BusinessDays;
use App\Core\Content\Sequence;
use App\Core\Files\FileStorage;
use App\Core\Files\Uploads;
use App\Core\Inbox\Inbox;
use App\Core\Search\SearchProviders;
use App\View\Helper\Content;
use Correspondence\Model\Table\CorrespondenceEntries;
use MethodNotAllowedException;
use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * The register of the correspondence (/gestao/correspondencia): what comes
 * in (letters, emails, documents delivered by hand) and what goes out (the
 * junta's letters), each numbered per direction and year (E-12/2026,
 * S-7/2026, given when saved and never changed), with the document, the
 * reply that answered it and, for an incoming one, who handles it and by
 * when. The list filters by direction, year, words and what is still to
 * handle; the export is a CSV of the filtered entries. An entry is never
 * deleted: the numbers have no gaps.
 */
class Correspondence extends App {

/**
 * Columns of the export (headings).
 *
 * @var array<int, string>
 */
    private const EXPORT_HEADINGS = ['Número', 'Tipo', 'Data', 'Meio', 'Remetente ou destinatário', 'Referência', 'Assunto', 'Resposta a', 'Prazo', 'Tratada a'];

/**
 * The document sent with the form.
 *
 * @var \App\Core\Files\Uploads|null
 */
    private ?Uploads $_upload = null;

/**
 * The list.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Correspondência');
        [$query, $filters] = $this->_filtered();
        if ($filters['pending']) {
            $entries = CorrespondenceEntries::sortPending($query->toArray());
            $pagination = null;
        } else {
            $this->paginate = ['limit' => 50, 'maxLimit' => 50, 'whitelist' => ['page']];
            $entries = $this->paginate($query->order(['CorrespondenceEntries.entry_on' => 'DESC', 'CorrespondenceEntries.id' => 'DESC']))->toArray();
            $pagination = $this->_pagination('CorrespondenceEntries');
            $pagination['query'] = http_build_query(array_filter(['tipo' => $filters['type'], 'ano' => $filters['year'], 'q' => $filters['words']]));
        }
        $this->set([
            'entries' => $entries,
            'pagination' => $pagination,
            'filters' => $filters,
            'years' => $this->_years(),
            'pending_count' => TableRegistry::get('Correspondence.CorrespondenceEntries')->find('pending')->count(),
            'today' => BusinessDays::today(),
            'export_query' => http_build_query(array_filter(['tipo' => $filters['type'], 'ano' => $filters['year'], 'q' => $filters['words'], 'estado' => $filters['pending'] ? 'por-tratar' : null])),
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * A new entry (?tipo=saida for an outgoing one; ?resposta=<id> answers that
 * entry).
 *
 * @return mixed
 */
    public function add() {
        return $this->_edit(null);
    }

/**
 * An entry.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_edit((int)$id);
    }

/**
 * «Lembrar {nome}» of the dashboard (POST with CSRF): emails whoever has an
 * incoming entry still to handle (App\Core\Admin\Reminders, at most once a
 * day).
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Not a POST.
 * @throws \NotFoundException The entry does not exist.
 */
    public function remind($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão «Lembrar».');
        }
        $entry = TableRegistry::get('Correspondence.CorrespondenceEntries')->find()->andWhere(['CorrespondenceEntries.id' => (int)$id])->first();
        if ($entry === null) {
            throw new NotFoundException('Registo não encontrado.');
        }
        if ($entry->assignee_id === null || $entry->done_on !== null) {
            $this->_putFlash('Este registo já não tem a quem lembrar.');

            return $this->_redirectTo('/gestao');
        }
        $name = Inbox::assignees()[(int)$entry->assignee_id] ?? 'outra pessoa';
        $deadline = null;
        if ($entry->due_on !== null) {
            $deadline = 'o prazo é ' . Content::format($entry->due_on, 'date');
        }
        $problem = Reminders::send('correspondence-' . $entry->id, (int)$entry->assignee_id, (int)$this->getAuthUser()->id, sprintf('a correspondência %s, «%s»', $entry->code(), $entry->subject), $deadline, '/gestao/correspondencia/' . (int)$entry->id);
        $this->_putFlash($problem ?? sprintf('Lembrete enviado a %s.', $name));

        return $this->_redirectTo('/gestao');
    }

/**
 * The filtered entries as CSV (semicolons and BOM, as Excel in Portuguese
 * opens it).
 *
 * @return \Nata\Http\Response
 */
    public function export() {
        [$query] = $this->_filtered();
        $entries = $query->order(['CorrespondenceEntries.direction' => 'ASC', 'CorrespondenceEntries.year' => 'ASC', 'CorrespondenceEntries.number' => 'ASC'])->toArray();
        $codes = $this->_codes(array_filter(array_map(fn ($entry): ?int => $entry->reply_to_id === null ? null : (int)$entry->reply_to_id, $entries)));
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, self::EXPORT_HEADINGS, ';', '"', '');
        foreach ($entries as $entry) {
            fputcsv($stream, [
                $entry->code(),
                $entry->directionLabel(),
                CorrespondenceEntries::ymd($entry->entry_on),
                $entry->mediumLabel(),
                (string)$entry->party,
                (string)$entry->party_reference,
                (string)$entry->subject,
                $entry->reply_to_id === null ? '' : ($codes[(int)$entry->reply_to_id] ?? ''),
                $entry->due_on === null ? '' : CorrespondenceEntries::ymd($entry->due_on),
                $entry->done_on === null ? '' : CorrespondenceEntries::ymd($entry->done_on),
            ], ';', '"', '');
        }
        rewind($stream);
        $csv = "\u{FEFF}" . stream_get_contents($stream);
        fclose($stream);

        $this->autoRender = false;
        $this->response->type('csv');
        $this->response->header([
            'Content-Disposition' => sprintf('attachment; filename="correspondencia-%s.csv"', BusinessDays::today()),
            'Cache-Control' => 'private, no-store',
        ]);
        $this->response->body($csv);

        return $this->response;
    }

/**
 * The page of a new entry or of an existing one; on a valid submission,
 * saves (a new one gets its number) and shows it.
 *
 * @param int|null $id Entry, or null for a new one.
 * @return mixed
 */
    private function _edit(?int $id) {
        $table = TableRegistry::get('Correspondence.CorrespondenceEntries');
        $entity = $id === null ? $table->newEntity([]) : $this->_entry($id);
        $this->viewBuilder()->template('edit');
        $options = $this->_prepare($entity);
        $this->set(['entity' => $entity, 'flash' => $this->_takeFlash()]);
        $form = $this->Form->get('Correspondence.CorrespondenceEntry/Main', ['data' => $entity] + $options);
        if (!$form->isValid()) {
            return null;
        }
        $errors = $this->_errors($entity, $form);
        foreach ($errors as $field => $message) {
            $form->fieldError($field, $message);
        }
        if ($errors !== []) {
            return null;
        }
        $isNew = $entity->isNew();
        $saved = Sequence::retry(function () use ($entity, $table) {
            $this->_beforeSave($entity);

            return $table->save($entity);
        });
        if (!$saved) {
            $form->formError('Não foi possível guardar. Tente novamente.');

            return null;
        }
        $this->_afterSave($entity);
        $this->_putFlash($isNew ? sprintf('%s registada com o número %s.', $entity->directionLabel(), $entity->code()) : 'Registo guardado.');

        return $this->_redirectTo('/gestao/correspondencia/' . (int)$entity->id);
    }

/**
 * A new entry: the direction, today and, answering one, the reply's
 * recipient and subject. The entries it may answer, the document, the
 * replies and the entry it answers.
 *
 * @param \Nata\ORM\Entity $entity Entry.
 * @return array The options of the form.
 */
    private function _prepare(Entity $entity): array {
        $table = TableRegistry::get('Correspondence.CorrespondenceEntries');
        if ($entity->isNew()) {
            $entity->set('direction', (string)$this->request->query('tipo') === 'saida' ? CorrespondenceEntries::OUT : CorrespondenceEntries::IN);
            $entity->set('entry_on', BusinessDays::today());
            $entity->set('medium', 'post');
            $answered = (int)$this->request->query('resposta') > 0 ? $table->find()->andWhere(['CorrespondenceEntries.id' => (int)$this->request->query('resposta')])->first() : null;
            if ($answered !== null) {
                $entity->set('direction', (string)$answered->direction === CorrespondenceEntries::IN ? CorrespondenceEntries::OUT : CorrespondenceEntries::IN);
                $entity->set('reply_to_id', (int)$answered->id);
                $entity->set('party', (string)$answered->party);
                $entity->set('subject', (string)$answered->subject);
                $entity->set('medium', (string)$answered->medium);
            }
            $this->_title($entity->direction === CorrespondenceEntries::OUT ? 'Registar uma saída' : 'Registar uma entrada');
        } else {
            $this->_title($entity->code());
            $entity->set('done', $entity->done_on === null ? [] : [1]);
        }
        $incoming = (string)$entity->direction === CorrespondenceEntries::IN;
        $other = $incoming ? CorrespondenceEntries::OUT : CorrespondenceEntries::IN;
        $candidates = $table->find()->andWhere(['CorrespondenceEntries.direction' => $other])->order(['CorrespondenceEntries.entry_on' => 'DESC', 'CorrespondenceEntries.id' => 'DESC'])->limit((int)Configure::read('Correspondence.replyChoices'))->toArray();
        $answered = $entity->reply_to_id === null ? null : $table->find()->andWhere(['CorrespondenceEntries.id' => (int)$entity->reply_to_id])->first();
        if ($answered !== null && !in_array((int)$answered->id, array_map(fn ($candidate): int => (int)$candidate->id, $candidates), true)) {
            array_unshift($candidates, $answered);
        }
        $replies = [];
        foreach ($candidates as $candidate) {
            $replies[(int)$candidate->id] = sprintf('%s · %s · %s', $candidate->code(), mb_strimwidth((string)$candidate->party, 0, 40, '…'), mb_strimwidth((string)$candidate->subject, 0, 60, '…'));
        }
        $this->set([
            'incoming' => $incoming,
            'file' => $entity->file_id === null ? null : TableRegistry::get('Files.Files')->find()->where(['Files.id' => (int)$entity->file_id])->first(),
            'replies_to_this' => $entity->isNew() ? [] : $table->find()->andWhere(['CorrespondenceEntries.reply_to_id' => (int)$entity->id])->order(['CorrespondenceEntries.id' => 'ASC'])->toArray(),
            'answered' => $answered,
        ]);

        return ['incoming' => $incoming, 'replies' => $replies];
    }

/**
 * The checks and the document sent.
 *
 * @param \Nata\ORM\Entity $entity Entry.
 * @param \Nata\Form\Form $form Form.
 * @return array<string, string>
 */
    private function _errors(Entity $entity, Form $form): array {
        $errors = [];
        if (!isset(CorrespondenceEntries::MEDIUMS[(string)$entity->get('medium')])) {
            $errors['medium'] = 'Escolha como chegou ou foi enviada.';
        }
        $replyTo = (int)$entity->get('reply_to_id');
        if ($replyTo > 0 && TableRegistry::get('Correspondence.CorrespondenceEntries')->find()->andWhere(['CorrespondenceEntries.id' => $replyTo, 'CorrespondenceEntries.direction !=' => (string)$entity->get('direction')])->count() === 0) {
            $errors['reply_to_id'] = 'Escolha um registo da lista.';
        }
        $upload = Uploads::fromForm($form, 'document', CorrespondenceEntries::FILE_TYPES, 1, (int)Configure::read('Correspondence.maxFileBytes'));
        if ($upload->error() !== null) {
            $errors['document'] = (string)$upload->error();
        }
        $this->_upload = $upload;

        return $errors;
    }

/**
 * The number of a new entry, the empty values as null, handled or not.
 *
 * @param \Nata\ORM\Entity $entity Entry.
 * @return void
 */
    private function _beforeSave(Entity $entity): void {
        $table = TableRegistry::get('Correspondence.CorrespondenceEntries');
        $entity->set('entry_on', CorrespondenceEntries::ymd($entity->get('entry_on')));
        if ($entity->isNew()) {
            $year = (int)substr((string)$entity->get('entry_on'), 0, 4);
            $entity->set('year', $year);
            $entity->set('number', Sequence::next($table, 'number', ['CorrespondenceEntries.direction' => (string)$entity->get('direction'), 'CorrespondenceEntries.year' => $year]));
            $entity->set('created_by', (int)$this->getAuthUser()->id);
        }
        foreach (['party_reference', 'summary', 'reply_to_id', 'assignee_id', 'due_on'] as $field) {
            $value = $entity->get($field);
            $value = $field === 'due_on' && $value !== null && trim((string)$value) !== '' ? CorrespondenceEntries::ymd($value) : trim((string)$value);
            $entity->set($field, $value === '' ? null : $value);
        }
        if ((string)$entity->get('direction') === CorrespondenceEntries::IN) {
            $done = self::_checked($entity->get('done'));
            if ($done && $entity->get('done_on') === null) {
                $entity->set('done_on', BusinessDays::today());
            } elseif (!$done) {
                $entity->set('done_on', null);
            }
        } else {
            foreach (['assignee_id', 'due_on', 'done_on'] as $field) {
                $entity->set($field, null);
            }
        }
        $entity->unsetProperty('done');
        $entity->unsetProperty('document');
    }

/**
 * Stores the document sent (it replaces the previous one).
 *
 * @param \Nata\ORM\Entity $entity Entry.
 * @return void
 */
    private function _afterSave(Entity $entity): void {
        if ($this->_upload === null || $this->_upload->count() === 0) {
            return;
        }
        $previous = $entity->file_id === null ? null : TableRegistry::get('Files.Files')->find()->where(['Files.id' => (int)$entity->file_id])->first();
        $files = $this->_upload->store(CorrespondenceEntries::FILE_CATEGORY);
        $entity->set('file_id', (int)$files[0]->id);
        TableRegistry::get('Correspondence.CorrespondenceEntries')->save($entity);
        if ($previous !== null) {
            FileStorage::delete($previous);
        }
    }

/**
 * The entry of an id (current tenant).
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Unknown (or of another tenant).
 */
    private function _entry(int $id): Entity {
        $entry = TableRegistry::get('Correspondence.CorrespondenceEntries')->find()->andWhere(['CorrespondenceEntries.id' => $id])->first();
        if ($entry === null) {
            throw new NotFoundException('Registo não encontrado.');
        }

        return $entry;
    }

/**
 * The query of the list and of the export, with the filters of the address:
 * tipo (entradas, saidas), ano, q (words) and estado=por-tratar.
 *
 * @return array{0: \Nata\ORM\Query, 1: array{type: string|null, year: int|null, words: string|null, pending: bool}}
 */
    private function _filtered(): array {
        $table = TableRegistry::get('Correspondence.CorrespondenceEntries');
        $pending = (string)$this->request->query('estado') === 'por-tratar';
        $query = $pending ? $table->find('pending') : $table->find();
        $type = (string)$this->request->query('tipo');
        $type = in_array($type, ['entradas', 'saidas'], true) && !$pending ? $type : null;
        if ($type !== null) {
            $query->andWhere(['CorrespondenceEntries.direction' => $type === 'entradas' ? CorrespondenceEntries::IN : CorrespondenceEntries::OUT]);
        }
        $year = (int)$this->request->query('ano');
        $year = $year >= 1900 && $year <= 2999 ? $year : null;
        if ($year !== null) {
            $query->andWhere(['CorrespondenceEntries.year' => $year]);
        }
        $words = trim((string)$this->request->query('q'));
        if ($words !== '') {
            $query->andWhere($this->_wordConditions($words));
        }

        return [$query, ['type' => $type, 'year' => $year, 'words' => $words === '' ? null : $words, 'pending' => $pending]];
    }

/**
 * The conditions of the words of the search (party, subject, summary,
 * reference), or of a number «E-12/2026».
 *
 * @param string $words Words.
 * @return array
 */
    private function _wordConditions(string $words): array {
        if (preg_match('/^([ES])\s*-?\s*(\d+)\s*\/\s*(\d{4})$/i', $words, $match) === 1) {
            return [
                'CorrespondenceEntries.direction' => strtoupper($match[1]) === 'E' ? CorrespondenceEntries::IN : CorrespondenceEntries::OUT,
                'CorrespondenceEntries.number' => (int)$match[2],
                'CorrespondenceEntries.year' => (int)$match[3],
            ];
        }

        return SearchProviders::conditions(preg_split('/\s+/u', $words) ?: [], ['CorrespondenceEntries.party', 'CorrespondenceEntries.subject', 'CorrespondenceEntries.summary', 'CorrespondenceEntries.party_reference']);
    }

/**
 * The years with entries, newest first.
 *
 * @return array<int, int>
 */
    private function _years(): array {
        $years = [];
        foreach (TableRegistry::get('Correspondence.CorrespondenceEntries')->find()->select(['CorrespondenceEntries.year'])->distinct(['CorrespondenceEntries.year'])->order(['CorrespondenceEntries.year' => 'DESC'])->toArray() as $row) {
            $years[] = (int)$row->year;
        }

        return $years;
    }

/**
 * The numbers of some entries: id => «E-12/2026».
 *
 * @param array<int, int> $ids Ids.
 * @return array<int, string>
 */
    private function _codes(array $ids): array {
        if ($ids === []) {
            return [];
        }
        $codes = [];
        foreach (TableRegistry::get('Correspondence.CorrespondenceEntries')->find()->andWhere(['CorrespondenceEntries.id IN' => array_values(array_unique($ids))])->toArray() as $entry) {
            $codes[(int)$entry->id] = $entry->code();
        }

        return $codes;
    }

/**
 * Whether a single checkbox came checked ("1", 1, true or ["1"]).
 *
 * @param mixed $value Value.
 * @return bool
 */
    private static function _checked(mixed $value): bool {
        if (is_array($value)) {
            return in_array('1', array_map('strval', $value), true);
        }

        return in_array((string)$value, ['1', 'true'], true);
    }

}
