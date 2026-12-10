<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Meetings\Form\Meeting;

use App\Core\Content\Minutes;
use App\Form\App;
use App\Form\Traits\UploadFieldTrait;
use App\View\Helper\Content;
use Meetings\Model\Table\MeetingFiles;
use Meetings\Model\Table\Meetings;
use Nata\Core\Configure;

/**
 * Create and edit a meeting or a session (management area): the orgao, the
 * kind, when and where, whether it is public, the agenda and the documents
 * (convocation, minutes and others, upload fields). The date is typed in
 * Lisbon time and stored in UTC.
 */
class Main extends App {

    use UploadFieldTrait;

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();
        $this->allowFiles(true);
        $maxBytes = (int)Configure::read('Meetings.maxFileBytes');
        $maxOthers = (int)Configure::read('Meetings.maxOtherFiles');

        $this->elements()->loadAll([
            [
                'type' => 'select',
                'name' => 'orgao',
                'label' => 'Órgão',
                'required' => true,
                'options' => ['executivo' => 'Junta de Freguesia (reunião do executivo)', 'assembleia' => 'Assembleia de Freguesia (sessão)'],
            ],
            [
                'type' => 'select',
                'name' => 'kind',
                'label' => 'Tipo',
                'required' => true,
                'options' => Meetings::KINDS,
            ],
            [
                'type' => 'datetimelocal',
                'name' => 'starts_at',
                'label' => 'Dia e hora',
                'timezone' => 'Europe/Lisbon',
                'dateFormat' => 'Y-m-d\TH:i',
                'prepend' => false,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'place',
                'label' => 'Local',
                'description' => 'Por exemplo: Salão nobre da junta.',
                'maxLength' => 200,
                'required' => true,
            ],
            [
                'type' => 'checkbox',
                'name' => 'public',
                'label' => 'Público',
                'tooltip' => 'As sessões da assembleia são sempre públicas; a junta tem reuniões públicas e outras.',
                'options' => [1 => 'Aberta ao público'],
            ],
            [
                'type' => 'textarea',
                'name' => 'agenda',
                'label' => 'Ordem do dia',
                'description' => 'Um ponto por linha. Pode acrescentá-la mais tarde.',
                'maxLength' => 5000,
                'rows' => 6,
            ],
            [
                'type' => 'textarea',
                'name' => 'notes',
                'label' => 'Informação para o público',
                'description' => 'Por exemplo: o período de intervenção do público é no início da sessão.',
                'maxLength' => 1000,
                'rows' => 3,
            ],
            $this->uploadField('convocation', 'Convocatória', MeetingFiles::FILE_TYPES, $maxBytes, 1, ['choose' => 'Escolher a convocatória']),
            $this->uploadField('minutes', 'Ata', MeetingFiles::FILE_TYPES, $maxBytes, 1, ['choose' => 'Escolher a ata']),
            [
                'type' => 'select',
                'name' => 'existing_minutes',
                'label' => 'Ata que já está em Documentos',
                'tooltip' => 'A ata passa de Documentos para esta reunião, com o mesmo ficheiro: deixa de ser um documento à parte e continua a aparecer em Documentos, em «Atas».',
                'options' => self::unattachedOptions(),
            ],
            $this->uploadField('others', 'Outros documentos', MeetingFiles::FILE_TYPES, $maxBytes, $maxOthers, ['choose' => 'Escolher documentos']),
            [
                'type' => 'checkbox',
                'name' => 'cancelled',
                'label' => 'Cancelamento',
                'tooltip' => 'Continua no site, marcada como cancelada, com o motivo.',
                'options' => [1 => 'Cancelada ou adiada'],
            ],
            [
                'type' => 'text',
                'name' => 'cancel_reason',
                'label' => 'Motivo do cancelamento',
                'description' => 'Por exemplo: adiada para dia 20, à mesma hora.',
                'maxLength' => 255,
            ],
            [
                'type' => 'checkbox',
                'name' => 'published',
                'label' => 'Publicação',
                'options' => [1 => 'Visível no site'],
            ],
        ]);
    }

/**
 * The minutes still in the documents, as options: id => title and date
 * («rascunho» for one not published).
 *
 * @return array<int|string, string>
 */
    public static function unattachedOptions(): array {
        $options = ['' => 'Nenhuma'];
        foreach (Minutes::unattached() as $minutes) {
            $date = $minutes['date'] === null ? '' : ', ' . Content::format($minutes['date'], 'date');
            $options[(int)$minutes['id']] = $minutes['title'] . $date . ($minutes['published'] ? '' : ' (rascunho)');
        }

        return $options;
    }

}
