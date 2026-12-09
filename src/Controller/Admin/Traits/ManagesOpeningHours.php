<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin\Traits;

use App\Core\Hours\HoursInput;
use App\Core\Hours\OpeningHours;
use Closure;
use DateTimeImmutable;
use DateTimeInterface;
use MethodNotAllowedException;

/**
 * The management page of a schedule (App\Core\Hours\OpeningHours), the same
 * for the junta (/gestao/horario) and for each cemetery: the week, a note,
 * the special days and the holidays ahead (template
 * Admin/shared/_opening_hours.tpl, design copied from aobalcao).
 *
 * The page is three kinds of plain POST forms that work without JavaScript:
 * the week (one form, saved by the owner of the hours through a callback), a
 * form for each listed special day (opened under its «Editar») and the form
 * of a new one. A refused form is shown again open, with what was typed.
 *
 * $page: title, intro, url (of the page; the special days post to
 * <url>/dias-especiais and <url>/dias-especiais/<id>/apagar), template, and
 * optionally back (['url' => …, 'label' => …]).
 */
trait ManagesOpeningHours {

/**
 * The page, and the week sent by its form.
 *
 * @param \App\Core\Hours\OpeningHours $hours Schedule.
 * @param array $page Description of the page.
 * @param \Closure $save fn (array $week, ?string $note): void, stores the week and the note.
 * @return \Nata\Http\Response|null
 */
    protected function _hoursWeek(OpeningHours $hours, array $page, Closure $save) {
        if (!$this->request->is('post')) {
            $this->_hoursView($hours, $page);

            return null;
        }
        $input = HoursInput::week((array)$this->request->data());
        if ($input['errors'] !== []) {
            $this->_hoursView($hours, $page, ['week' => $input]);

            return null;
        }
        $save($input['week'], $input['note'] === '' ? null : $input['note']);
        $this->_putFlash('Horário guardado.');

        return $this->_redirectTo($page['url']);
    }

/**
 * Saves a special day (new, or one already listed: the same date is
 * changed). POST only.
 *
 * @param \App\Core\Hours\OpeningHours $hours Schedule.
 * @param array $page Description of the page.
 * @return \Nata\Http\Response|null
 * @throws \MethodNotAllowedException Outside POST.
 */
    protected function _hoursSpecialDay(OpeningHours $hours, array $page) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão do formulário.');
        }
        $data = (array)$this->request->data();
        $input = HoursInput::specialDay($data);
        // The form that sent it: an id of a listed day, or 'new'.
        $formId = ctype_digit((string)($data['day_id'] ?? '')) && $hours->specialDay((int)$data['day_id']) !== null ? (int)$data['day_id'] : 'new';
        if ($input['errors'] === [] && !$hours->saveSpecialDay($input['date'], $input['label'], $input['ranges'])) {
            $input['errors']['date'] = 'Não foi possível guardar. Tente novamente.';
        }
        if ($input['errors'] !== []) {
            $this->_hoursView($hours, $page, ['special' => ['form' => $formId, 'input' => $input]]);

            return null;
        }
        $this->_putFlash(sprintf('«%s» guardado.', $input['label']));

        return $this->_redirectTo($page['url'] . '#dias-especiais');
    }

/**
 * Deletes a special day. POST only.
 *
 * @param \App\Core\Hours\OpeningHours $hours Schedule.
 * @param array $page Description of the page.
 * @param int $dayId Special day.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 */
    protected function _hoursDeleteSpecialDay(OpeningHours $hours, array $page, int $dayId) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão «Apagar».');
        }
        $day = $hours->specialDay($dayId);
        if ($day !== null && $hours->deleteSpecialDay($dayId)) {
            $this->_putFlash(sprintf('«%s» apagado: nesse dia vale o horário da semana.', $day->label));
        }

        return $this->_redirectTo($page['url'] . '#dias-especiais');
    }

/**
 * Variables of the page.
 *
 * @param \App\Core\Hours\OpeningHours $hours Schedule.
 * @param array $page Description of the page.
 * @param array $state A refused form: 'week' (HoursInput::week()) or 'special' (form, input).
 * @return void
 */
    private function _hoursView(OpeningHours $hours, array $page, array $state = []): void {
        $this->_title($page['title']);
        $this->viewBuilder()->template($page['template']);
        $today = (new DateTimeImmutable('now', OpeningHours::zone()))->format('Y-m-d');

        $week = $state['week'] ?? null;
        $rows = [];
        foreach (OpeningHours::WEEKDAYS as $weekday => $name) {
            $slots = [];
            for ($slot = 0; $slot < OpeningHours::SLOTS; $slot++) {
                $range = $hours->week()[$weekday][$slot] ?? null;
                $slots[$slot] = $week['values'][$weekday][$slot] ?? ['opens' => $range[0] ?? '', 'closes' => $range[1] ?? ''];
            }
            $rows[$weekday] = [
                'weekday' => $weekday,
                'name' => $name,
                'short' => OpeningHours::SHORT_WEEKDAYS[$weekday],
                'slots' => $slots,
                'open' => $slots[0]['opens'] !== '' || $slots[1]['opens'] !== '' || $slots[0]['closes'] !== '' || $slots[1]['closes'] !== '',
                'error' => $week['errors'][(string)$weekday] ?? null,
            ];
        }

        $special = $state['special'] ?? null;
        $days = [];
        foreach ($hours->specialDays($today) as $row) {
            $ranges = OpeningHours::normalizeRanges(is_string($row->hours) ? (array)json_decode($row->hours, true) : (array)$row->hours);
            $failed = $special !== null && $special['form'] === (int)$row->id;
            $date = $row->date instanceof DateTimeInterface ? $row->date->format('Y-m-d') : substr((string)$row->date, 0, 10);
            $days[] = [
                'id' => (int)$row->id,
                'date' => $date,
                'date_label' => OpeningHours::dateLabel($date, true),
                'label' => $failed ? $special['input']['label'] : (string)$row->label,
                'closed' => $failed ? $special['input']['closed'] : $ranges === [],
                'hours' => OpeningHours::formatRanges($ranges),
                'is_closed' => $ranges === [],
                'slots' => $failed ? $special['input']['values'] : self::_hoursSlots($ranges),
                'errors' => $failed ? $special['input']['errors'] : [],
                'open' => $failed,
            ];
        }
        $newFailed = $special !== null && $special['form'] === 'new';

        $holidays = [];
        foreach ($hours->holidaysAhead($today) as $holiday) {
            $holidays[] = [
                'date_label' => OpeningHours::dateLabel($holiday['date'], true),
                'name' => $holiday['name'],
                'hours' => $holiday['special'] ? OpeningHours::formatRanges($holiday['ranges']) . ' (horário alterado)' : 'Encerrado',
            ];
        }

        $this->set([
            'flash' => $this->_takeFlash(),
            'hours_page' => $page + ['back' => null, 'intro' => null],
            'hours_rows' => $rows,
            'hours_note' => $week['note'] ?? (string)$hours->note(),
            'hours_note_error' => $week['errors']['note'] ?? null,
            'hours_note_length' => HoursInput::NOTE_LENGTH,
            'hours_week_failed' => $week !== null,
            'hours_summary' => $hours->summary(),
            'hours_set' => $hours->isSet(),
            'special_days' => $days,
            'special_new' => [
                'date' => $newFailed ? $special['input']['date'] : '',
                'label' => $newFailed ? $special['input']['label'] : '',
                'closed' => $newFailed ? $special['input']['closed'] : true,
                'slots' => $newFailed ? $special['input']['values'] : self::_hoursSlots([]),
                'errors' => $newFailed ? $special['input']['errors'] : [],
                'open' => $newFailed,
            ],
            'special_label_length' => HoursInput::LABEL_LENGTH,
            'special_min_date' => $today,
            'holidays' => $holidays,
        ]);
    }

/**
 * Ranges as the slots of a form.
 *
 * @param array $ranges Ranges.
 * @return array<int, array{opens: string, closes: string}>
 */
    private static function _hoursSlots(array $ranges): array {
        $slots = [];
        for ($slot = 0; $slot < OpeningHours::SLOTS; $slot++) {
            $slots[$slot] = ['opens' => $ranges[$slot][0] ?? '', 'closes' => $ranges[$slot][1] ?? ''];
        }

        return $slots;
    }

}
