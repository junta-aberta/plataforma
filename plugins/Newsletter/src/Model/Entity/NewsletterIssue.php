<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Newsletter\Model\Entity;

use Nata\ORM\Entity;
use Newsletter\Model\Table\NewsletterIssues;
use Newsletter\Model\Table\NewsletterSubscribers;

/**
 * An issue: an alert, a digest or a message of the junta.
 */
class NewsletterIssue extends Entity {

/**
 * Label of its kind.
 *
 * @return string
 */
    public function kindLabel(): string {
        return NewsletterIssues::KINDS[(string)$this->get('kind')] ?? '';
    }

/**
 * Label of its state.
 *
 * @return string
 */
    public function statusLabel(): string {
        return NewsletterIssues::STATUSES[(string)$this->get('status')] ?? '';
    }

/**
 * Name of its list.
 *
 * @return string
 */
    public function listLabel(): string {
        return NewsletterSubscribers::LISTS[(string)$this->get('list')]['label'] ?? '';
    }

/**
 * Whether it can still be changed: a message not queued nor sent.
 *
 * @return bool
 */
    public function isEditable(): bool {
        return (string)$this->get('kind') === 'message' && in_array((string)$this->get('status'), [NewsletterIssues::STATUS_DRAFT, NewsletterIssues::STATUS_PENDING], true);
    }

}
