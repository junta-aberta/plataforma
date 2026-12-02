<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Model\Entity;

use Domain\Services\Model\Table\ServiceRequests;
use Domain\Services\Model\Table\Services;
use Nata\ORM\Entity;

/**
 * A service of the catalog.
 */
class Service extends Entity {

/**
 * Whether it can be requested online.
 *
 * @return bool
 */
    public function allowsOnline(): bool {
        return in_array((string)$this->request_mode, [Services::MODE_ONLINE, Services::MODE_BOTH], true);
    }

/**
 * Whether an online request needs a fregues account (every identity check
 * but none).
 *
 * @return bool
 */
    public function requiresAccount(): bool {
        return (string)$this->identity_check !== Services::IDENTITY_NONE;
    }

/**
 * Whether the identity is checked in person at the counter.
 *
 * @return bool
 */
    public function checksIdentityInPerson(): bool {
        return (string)$this->identity_check === Services::IDENTITY_IN_PERSON;
    }

/**
 * Whether it is dealt with in another system.
 *
 * @return bool
 */
    public function isExternal(): bool {
        return (string)$this->handled_in === Services::HANDLED_EXTERNAL;
    }

/**
 * How it is requested (pt-PT).
 *
 * @return string
 */
    public function requestModeLabel(): string {
        return Services::REQUEST_MODES[(string)$this->request_mode] ?? (string)$this->request_mode;
    }

/**
 * Documents needed, one per line of required_documents.
 *
 * @return array<int, string>
 */
    public function requiredDocumentList(): array {
        return self::lines((string)$this->required_documents);
    }

/**
 * Keys of the data asked of each witness, in the order of
 * ServiceRequests::WITNESS_FIELDS (the name always comes first).
 *
 * @return array<int, string>
 */
    public function witnessFieldKeys(): array {
        $stored = $this->get('witness_fields');
        if (is_string($stored)) {
            $stored = json_decode($stored, true);
        }
        $keys = array_merge(['name'], is_array($stored) ? array_map('strval', $stored) : []);

        return array_values(array_intersect(array_keys(ServiceRequests::WITNESS_FIELDS), $keys));
    }

/**
 * Non-empty trimmed lines of a text.
 *
 * @param string $text Text.
 * @return array<int, string>
 */
    public static function lines(string $text): array {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $text) ?: []), fn (string $line) => $line !== ''));
    }

}
