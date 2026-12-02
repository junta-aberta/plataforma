<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Documents\Model\Entity;

use App\View\Helper\Content;
use DateTimeImmutable;
use DateTimeZone;
use Nata\Core\Configure;
use Nata\ORM\Entity;

/**
 * A published (or draft, or scheduled) document of the junta.
 */
class Document extends Entity {

/**
 * Category label (pt-PT), from Documents.categories.
 *
 * @return string
 */
    public function categoryLabel(): string {
        return (string)(Configure::read('Documents.categories.' . $this->category) ?? $this->category);
    }

/**
 * State for the management list: Rascunho, Agendado or Publicado.
 *
 * @return string
 */
    public function statusLabel(): string {
        $publishedAt = Content::toDisplayTimezone($this->get('published_at'));
        if ($publishedAt === null) {
            return 'Rascunho';
        }

        return $publishedAt > new DateTimeImmutable('now', new DateTimeZone('UTC')) ? 'Agendado' : 'Publicado';
    }

}
