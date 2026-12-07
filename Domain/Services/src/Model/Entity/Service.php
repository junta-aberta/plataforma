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
 * Placeholders every document's text may use: key => what it becomes (pt-PT).
 *
 * @var array<string, string>
 */
    public const DOCUMENT_PLACEHOLDERS = [
        'nome' => 'o nome de quem pediu',
        'freguesia' => 'o nome da freguesia',
        'concelho' => 'o concelho',
    ];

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
 * Whether a request ends with a numbered document (atestado, declaração).
 *
 * @return bool
 */
    public function issuesDocument(): bool {
        return (bool)$this->issues_document;
    }

/**
 * What its document is, for the buttons: the first word of its title, in lower
 * case ("Atestado de residência" → "atestado", "Declaração de …" →
 * "declaração").
 *
 * @return string
 */
    public function documentKind(): string {
        $title = trim((string)($this->document_title ?: $this->title));
        $firstWord = (string)(preg_split('/\s+/u', $title)[0] ?? '');

        return $firstWord === '' ? 'documento' : mb_strtolower($firstWord);
    }

/**
 * Placeholders of the document's text ({nome}, {nif}...), without braces.
 *
 * @return array<int, string>
 */
    public function documentPlaceholders(): array {
        preg_match_all('/\{([a-z0-9_]+)\}/', (string)$this->document_text, $matches);

        return array_values(array_unique($matches[1]));
    }

/**
 * Placeholders of the document's text that are neither common
 * (DOCUMENT_PLACEHOLDERS) nor the key of a field of the service.
 *
 * @param array<int, string> $fieldKeys Keys of the service's fields.
 * @return array<int, string>
 */
    public function unknownPlaceholders(array $fieldKeys): array {
        return array_values(array_diff($this->documentPlaceholders(), array_keys(self::DOCUMENT_PLACEHOLDERS), $fieldKeys));
    }

/**
 * Paragraphs of the document of a request: the text of the service (paragraphs
 * separated by a blank line) with the placeholders replaced by the request's
 * name, the tenant's data and the answers. An answer of several lines keeps
 * them.
 *
 * @param \Nata\ORM\Entity $request Request.
 * @param \Nata\ORM\Entity $tenant Tenant.
 * @return array<int, string>
 */
    public function documentParagraphs(Entity $request, Entity $tenant): array {
        $values = [
            'nome' => (string)$request->name,
            'freguesia' => (string)$tenant->name,
            'concelho' => (string)$tenant->concelho,
        ];
        foreach ($request->answerList() as $answer) {
            $values[$answer['key']] = $answer['value'];
        }
        $text = preg_replace_callback('/\{([a-z0-9_]+)\}/', fn (array $match) => $values[$match[1]] ?? '', (string)$this->document_text);
        $paragraphs = [];
        foreach (preg_split('/\R\s*\R/', trim((string)$text)) ?: [] as $paragraph) {
            if (trim($paragraph) !== '') {
                $paragraphs[] = implode("\n", self::lines($paragraph));
            }
        }

        return $paragraphs;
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
