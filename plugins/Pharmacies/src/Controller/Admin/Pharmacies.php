<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pharmacies\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Controller\Admin\Traits\ManagesOpeningHours;
use App\Core\Features\Features;
use App\Core\Files\Uploads;
use App\Core\Hours\OpeningHours;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;
use NotFoundException;
use Pharmacies\Model\Table\Pharmacies as PharmaciesTable;
use Pharmacies\Model\Table\PharmacyShifts;
use Pharmacies\Service\DutyPharmacies;
use Pharmacies\Service\ScheduleImport;

/**
 * Pharmacies on duty: management (/gestao/farmacias). The pharmacies of the
 * concelho's schedule (each with its opening hours, /:id/horario), the
 * shifts that have not ended (by hand, or imported from a CSV file) and the
 * settings of the page (the source, the point of the junta, the advice).
 */
class Pharmacies extends App {

    use ManagesContent;
    use ManagesOpeningHours;

/**
 * Two coordinates pasted in one field, as the maps copy them:
 * "41.442103, -8.296114" (decimal points, so that "41,44" stays one number).
 *
 * @var string
 */
    private const PASTED_PAIR = '/^\s*(-?\d{1,3}\.\d+)\s*[,;]\s*(-?\d{1,3}\.\d+)\s*$/';

/**
 * The pharmacies, the shifts that have not ended and the settings.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
        $now = DutyPharmacies::now();
        $shifts = [];
        foreach (TableRegistry::get('Pharmacies.PharmacyShifts')->find('ahead', ['now' => $now])->toArray() as $shift) {
            $starts = PharmacyShifts::moment($shift->starts_at);
            $ends = PharmacyShifts::moment($shift->ends_at);
            $shifts[] = [
                'shift' => $shift,
                'current' => $starts <= $now,
                'period' => 'De ' . OpeningHours::momentWords($starts, $now) . ' até ' . OpeningHours::momentWords($ends, $now),
            ];
        }
        $duty = new DutyPharmacies($now);
        $this->set([
            'shifts' => $shifts,
            'names' => array_map(fn (Entity $pharmacy) => (string)$pharmacy->name, TableRegistry::get('Pharmacies.Pharmacies')->byId()),
            'source' => $duty->source(),
            'ends_soon' => $duty->endsSoon((int)Configure::read('Pharmacies.endNoticeDays')) !== null,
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
 * Opening hours of a pharmacy outside its shifts: the week, a note, the
 * special days and the holidays (ManagesOpeningHours).
 *
 * @param string|null $id Pharmacy.
 * @return \Nata\Http\Response|null
 */
    public function hours($id = null) {
        $pharmacy = $this->_contentRow(TableRegistry::get('Pharmacies.Pharmacies'), (int)$id);

        return $this->_hoursWeek(PharmaciesTable::openingHours($pharmacy), $this->_hoursPage($pharmacy), function (array $week, ?string $note) use ($pharmacy): void {
            TableRegistry::get('Pharmacies.Pharmacies')->updateAll([
                'opening_hours' => (new OpeningHours(PharmaciesTable::scheduleKey((int)$pharmacy->id), $week))->weekJson(),
                'opening_hours_note' => $note,
            ], ['id' => (int)$pharmacy->id]);
        });
    }

/**
 * Saves a special day of a pharmacy.
 *
 * @param string|null $id Pharmacy.
 * @return \Nata\Http\Response|null
 */
    public function specialDay($id = null) {
        $pharmacy = $this->_contentRow(TableRegistry::get('Pharmacies.Pharmacies'), (int)$id);

        return $this->_hoursSpecialDay(PharmaciesTable::openingHours($pharmacy), $this->_hoursPage($pharmacy));
    }

/**
 * Deletes a special day of a pharmacy.
 *
 * @param string|null $id Pharmacy.
 * @param string|null $dayId Special day.
 * @return \Nata\Http\Response
 */
    public function deleteSpecialDay($id = null, $dayId = null) {
        $pharmacy = $this->_contentRow(TableRegistry::get('Pharmacies.Pharmacies'), (int)$id);

        return $this->_hoursDeleteSpecialDay(PharmaciesTable::openingHours($pharmacy), $this->_hoursPage($pharmacy), (int)$dayId);
    }

/**
 * New shift.
 *
 * @return mixed
 */
    public function addShift() {
        if (!$this->_hasPharmacies()) {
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
 * Import the schedule from a CSV file: checked whole, then the shifts that
 * start inside its period are replaced.
 *
 * @return mixed
 */
    public function import() {
        if (!$this->_hasPharmacies()) {
            return $this->_redirectTo('/gestao/farmacias');
        }
        $this->_title('Importar a escala');
        $this->set(['pharmacies' => array_values(TableRegistry::get('Pharmacies.Pharmacies')->byId()), 'import_errors' => []]);
        $form = $this->Form->get('Pharmacies.PharmacyImport/Main');
        if (!$form->isValid()) {
            return null;
        }
        $uploads = Uploads::fromForm($form, 'file', ScheduleImport::TYPES, 1, (int)Configure::read('Pharmacies.maxImportBytes'));
        if ($uploads->error() !== null || $uploads->count() === 0) {
            $form->fieldError('file', $uploads->error() === null ? 'Escolha o ficheiro CSV da escala.' : (str_starts_with((string)$uploads->error(), 'Só são aceites') ? 'Só são aceites ficheiros CSV.' : (string)$uploads->error()));

            return null;
        }
        $file = $uploads->accepted()[0];
        $import = ScheduleImport::read((string)file_get_contents($file['path']));
        if ($file['temporary'] && is_file($file['path'])) {
            unlink($file['path']);
        }
        if ($import->errors() !== []) {
            $this->set(['import_errors' => array_slice($import->errors(), 0, 20)]);
            $form->formError('A escala não foi importada: corrija o ficheiro e envie-o de novo.');

            return null;
        }
        $saved = $import->save();
        $this->_putFlash($saved === 1 ? 'Escala importada: 1 turno.' : sprintf('Escala importada: %d turnos.', $saved));

        return $this->_redirectTo('/gestao/farmacias');
    }

/**
 * The settings of the page: where the schedule comes from, the point of the
 * junta and the advice above the Linha 1400.
 *
 * @return mixed
 */
    public function settings() {
        $this->_title('Configuração da página');
        $config = Features::config('pharmacies');
        $form = $this->Form->get('Pharmacies.PharmacySettings/Main', ['data' => [
            'source_name' => (string)($config['source_name'] ?? ''),
            'source_url' => (string)($config['source_url'] ?? ''),
            'junta_latitude' => (string)($config['junta_latitude'] ?? ''),
            'junta_longitude' => (string)($config['junta_longitude'] ?? ''),
            'night_advice' => (string)($config['night_advice'] ?? ''),
        ]]);
        if (!$form->isValid()) {
            return null;
        }
        $data = (array)$form->data();
        $url = trim((string)($data['source_url'] ?? ''));
        if ($url !== '' && (!preg_match('#^https?://#i', $url) || filter_var($url, FILTER_VALIDATE_URL) === false)) {
            $form->fieldError('source_url', 'Escreva o endereço completo, começado por https://');

            return null;
        }
        [$latitude, $longitude] = self::_pointFields((string)($data['junta_latitude'] ?? ''), (string)($data['junta_longitude'] ?? ''));
        $pointError = self::_pointError($latitude, $longitude, (string)($data['junta_latitude'] ?? ''), (string)($data['junta_longitude'] ?? ''), 'junta_');
        if ($pointError !== null) {
            $form->fieldError($pointError[0], $pointError[1]);

            return null;
        }
        $config['source_name'] = trim((string)($data['source_name'] ?? ''));
        $config['source_url'] = $url;
        $config['junta_latitude'] = $latitude;
        $config['junta_longitude'] = $longitude;
        $config['night_advice'] = trim((string)($data['night_advice'] ?? ''));
        Features::set('pharmacies', Features::enabled('pharmacies'), $config);
        $this->_putFlash('Configuração guardada.');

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
 * Both coordinates or none, each a valid number.
 *
 * @param \Nata\ORM\Entity $entity Pharmacy.
 * @return array<string, string> Field => message.
 */
    protected function _contentErrors(Entity $entity): array {
        [$latitude, $longitude] = self::_pointFields((string)$entity->get('latitude'), (string)$entity->get('longitude'));
        $error = self::_pointError($latitude, $longitude, (string)$entity->get('latitude'), (string)$entity->get('longitude'));

        return $error === null ? [] : [$error[0] => $error[1]];
    }

/**
 * Empty texts become null; the coordinates are numbers.
 *
 * @param \Nata\ORM\Entity $entity Pharmacy.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        foreach (['name', 'short_name', 'address', 'freguesia', 'phone', 'night_note'] as $field) {
            $value = trim((string)$entity->get($field));
            $entity->set($field, $value === '' && $field !== 'name' ? null : $value);
        }
        [$latitude, $longitude] = self::_pointFields((string)$entity->get('latitude'), (string)$entity->get('longitude'));
        $entity->set(['latitude' => $latitude, 'longitude' => $longitude]);
    }

/**
 * The special days of a deleted pharmacy go with it.
 *
 * @param \Nata\ORM\Entity $entity Pharmacy.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
        OpeningHours::forget(PharmaciesTable::scheduleKey((int)$entity->id));
    }

/**
 * Description of the hours page (ManagesOpeningHours).
 *
 * @param \Nata\ORM\Entity $pharmacy Pharmacy.
 * @return array
 */
    private function _hoursPage(Entity $pharmacy): array {
        return [
            'title' => 'Horário: ' . $pharmacy->name,
            'intro' => 'O horário fora dos turnos, na página da farmácia de serviço, com «Aberta» ou a hora a que abre. Nos feriados está fechada, a não ser que esteja de serviço ou que acrescente o dia em «Alterações de horário».',
            'url' => '/gestao/farmacias/' . (int)$pharmacy->id . '/horario',
            'template' => 'hours',
            'back' => ['url' => '/gestao/farmacias', 'label' => 'Farmácias de serviço'],
        ];
    }

/**
 * Whether there are pharmacies (shifts need one); without them, a message.
 *
 * @return bool
 */
    private function _hasPharmacies(): bool {
        if (TableRegistry::get('Pharmacies.Pharmacies')->find()->count() > 0) {
            return true;
        }
        $this->_putFlash('Acrescente primeiro as farmácias.');

        return false;
    }

/**
 * Form of a shift: a pharmacy of the tenant, and an end after the start.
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
        $error = $this->_endBeforeStartError($shift->get('starts_at'), $shift->get('ends_at'));
        if ($error !== null || PharmacyShifts::moment($shift->get('ends_at')) == PharmacyShifts::moment($shift->get('starts_at'))) {
            $form->fieldError('ends_at', 'O fim do turno tem de ser depois do início.');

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

/**
 * The two coordinate fields as numbers (or null), the pair pasted in one of
 * them split.
 *
 * @param string $latitude Latitude as typed.
 * @param string $longitude Longitude as typed.
 * @return array{0: string|null, 1: string|null}
 */
    private static function _pointFields(string $latitude, string $longitude): array {
        foreach ([$latitude, $longitude] as $value) {
            if (preg_match(self::PASTED_PAIR, $value, $matches)) {
                return [PharmaciesTable::coordinate($matches[1]), PharmaciesTable::coordinate($matches[2])];
            }
        }

        return [PharmaciesTable::coordinate($latitude), PharmaciesTable::coordinate($longitude)];
    }

/**
 * What is wrong with a point: a field and its message, or null.
 *
 * @param string|null $latitude Latitude read.
 * @param string|null $longitude Longitude read.
 * @param string $typedLatitude Latitude as typed.
 * @param string $typedLongitude Longitude as typed.
 * @param string $prefix Prefix of the fields' names ('junta_' in the settings).
 * @return array{0: string, 1: string}|null
 */
    private static function _pointError(?string $latitude, ?string $longitude, string $typedLatitude, string $typedLongitude, string $prefix = ''): ?array {
        if ($latitude === null && trim($typedLatitude) !== '' && !preg_match(self::PASTED_PAIR, $typedLongitude)) {
            return [$prefix . 'latitude', 'Escreva a latitude como um número, por exemplo 41,4421.'];
        }
        if ($longitude === null && trim($typedLongitude) !== '' && !preg_match(self::PASTED_PAIR, $typedLatitude)) {
            return [$prefix . 'longitude', 'Escreva a longitude como um número, por exemplo -8,2961.'];
        }
        if (($latitude === null) !== ($longitude === null)) {
            return [$prefix . ($latitude === null ? 'latitude' : 'longitude'), 'Escreva a latitude e a longitude, ou nenhuma.'];
        }
        if ($latitude !== null && (abs((float)$latitude) > 90 || abs((float)$longitude) > 180)) {
            return [$prefix . 'latitude', 'Estas coordenadas não existem: confirme a latitude e a longitude.'];
        }

        return null;
    }

}
