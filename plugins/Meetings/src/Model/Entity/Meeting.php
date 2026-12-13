<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Meetings\Model\Entity;

use App\View\Helper\Content;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Meetings\Model\Table\Meetings;
use Nata\Core\Configure;
use Nata\ORM\Entity;

/**
 * A meeting of the executivo or a session of the assembleia.
 */
class Meeting extends Entity {

/**
 * Its name, from the orgao and the kind: "Reunião ordinária da Junta de
 * Freguesia", "Sessão extraordinária da Assembleia de Freguesia".
 *
 * @return string pt-PT.
 */
    public function title(): string {
        $isAssembleia = (string)$this->get('orgao') === 'assembleia';
        $kind = mb_strtolower(Meetings::KINDS[(string)$this->get('kind')] ?? '');

        return trim(sprintf('%s %s da %s', $isAssembleia ? 'Sessão' : 'Reunião', $kind, $this->orgaoLabel()));
    }

/**
 * Its name inside a sentence: only the first letter in lower case ("a
 * sessão ordinária da Assembleia de Freguesia").
 *
 * @return string pt-PT.
 */
    public function titleInSentence(): string {
        $title = $this->title();

        return mb_strtolower(mb_substr($title, 0, 1)) . mb_substr($title, 1);
    }

/**
 * Name of its minutes: «Ata da reunião ordinária da Junta de Freguesia de 12
 * de março de 2026».
 *
 * @return string pt-PT.
 */
    public function minutesTitle(): string {
        return sprintf('Ata da %s de %s', $this->titleInSentence(), Content::format($this->get('starts_at'), 'date'));
    }

/**
 * Name of its orgao (pt-PT).
 *
 * @return string
 */
    public function orgaoLabel(): string {
        return Meetings::ORGAOS[(string)$this->get('orgao')] ?? (string)$this->get('orgao');
    }

/**
 * The items of the agenda (ordem do dia), one per line, without empty lines
 * nor a numbering typed by hand ("1.", "2)").
 *
 * @return array<int, string>
 */
    public function agendaItems(): array {
        $items = [];
        foreach (preg_split('/\R/u', (string)$this->get('agenda')) ?: [] as $line) {
            $line = trim((string)preg_replace('/^\s*(\d+[.)º°-]?|[-•*])\s+/u', '', $line));
            if ($line !== '') {
                $items[] = $line;
            }
        }

        return $items;
    }

/**
 * Where it stands on a day: `state` (`cancelled`, `today`, `scheduled`,
 * `past`), `label` (pt-PT: «Cancelada», «Hoje», «Amanhã», «Data marcada»,
 * «Já decorreu») and `tone` of its `.status-badge` (danger, success, info,
 * neutral).
 *
 * @param \DateTimeInterface|null $now Now (tests).
 * @return array{state: string, label: string, tone: string}
 */
    public function status(?DateTimeInterface $now = null): array {
        if ($this->get('cancelled')) {
            return ['state' => 'cancelled', 'label' => 'Cancelada', 'tone' => 'danger'];
        }
        $zone = new DateTimeZone((string)(Configure::read('Config.displayTimezone') ?: 'Europe/Lisbon'));
        $today = DateTimeImmutable::createFromInterface($now ?? new DateTimeImmutable('now', new DateTimeZone('UTC')))->setTimezone($zone)->format('Y-m-d');
        $start = Content::toDisplayTimezone($this->get('starts_at'));
        $day = $start === null ? '' : $start->format('Y-m-d');
        if ($day === $today) {
            return ['state' => 'today', 'label' => 'Hoje', 'tone' => 'success'];
        }
        if ($day < $today) {
            return ['state' => 'past', 'label' => 'Já decorreu', 'tone' => 'neutral'];
        }
        $tomorrow = (new DateTimeImmutable($today, $zone))->modify('+1 day')->format('Y-m-d');

        return ['state' => 'scheduled', 'label' => $day === $tomorrow ? 'Amanhã' : 'Data marcada', 'tone' => 'info'];
    }

}
