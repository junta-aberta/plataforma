<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Recruitment\Model\Entity;

use App\Core\Calendar\BusinessDays;
use App\View\Helper\Content;
use Nata\ORM\Entity;
use Recruitment\Model\Table\RecruitmentProcedures;

/**
 * A procedimento concursal.
 *
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string|null $reference
 * @property string|null $bep_code
 * @property int $positions
 * @property string $employment
 * @property string|null $summary
 * @property mixed $applications_from
 * @property mixed $applications_until
 * @property string $stage
 * @property string|null $stage_note
 * @property int $published
 */
class RecruitmentProcedure extends Entity {

/**
 * Address of the public page.
 *
 * @return string
 */
    public function url(): string {
        return '/recrutamento/' . $this->slug;
    }

/**
 * The kind of employment, in words.
 *
 * @return string
 */
    public function employmentLabel(): string {
        return RecruitmentProcedures::EMPLOYMENT[(string)$this->employment] ?? (string)$this->employment;
    }

/**
 * «1 posto de trabalho», «3 postos de trabalho».
 *
 * @return string
 */
    public function positionsLabel(): string {
        $positions = max(1, (int)$this->positions);

        return $positions === 1 ? '1 posto de trabalho' : sprintf('%d postos de trabalho', $positions);
    }

/**
 * Whether the applications are open on a day.
 *
 * @param string|null $today Y-m-d (local); today when null.
 * @return bool
 */
    public function isOpen(?string $today = null): bool {
        $today ??= BusinessDays::today();

        return $this->stage === 'in_progress'
            && RecruitmentProcedures::ymd($this->applications_from) <= $today
            && RecruitmentProcedures::ymd($this->applications_until) >= $today;
    }

/**
 * The public status: `state` (upcoming, open, in_progress, completed,
 * cancelled), `label` (pt-PT) and `tone` of its `.status-badge` (info,
 * success, danger, neutral).
 *
 * @param string|null $today Y-m-d (local); today when null.
 * @return array{state: string, label: string, tone: string}
 */
    public function status(?string $today = null): array {
        $today ??= BusinessDays::today();
        if ($this->stage === 'completed' || $this->stage === 'cancelled') {
            return ['state' => (string)$this->stage, 'label' => RecruitmentProcedures::STAGES[(string)$this->stage], 'tone' => $this->stage === 'cancelled' ? 'danger' : 'neutral'];
        }
        $from = RecruitmentProcedures::ymd($this->applications_from);
        $until = RecruitmentProcedures::ymd($this->applications_until);
        if ($today < $from) {
            return ['state' => 'upcoming', 'label' => 'Candidaturas a partir de ' . Content::format($from, 'date'), 'tone' => 'info'];
        }
        if ($today <= $until) {
            return ['state' => 'open', 'label' => 'Candidaturas abertas até ' . Content::format($until, 'date'), 'tone' => 'success'];
        }

        return ['state' => 'in_progress', 'label' => 'Candidaturas encerradas, em curso', 'tone' => 'neutral'];
    }

}
