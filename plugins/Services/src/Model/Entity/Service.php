<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Services\Model\Entity;

use Services\Model\Table\ServiceRequests;
use Services\Model\Table\Services;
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
 * Documents needed, one per line of required_documents, as shown to people:
 * a document of one case says so («… (só se respondeu «Renovação»)»).
 *
 * @return array<int, string>
 */
    public function requiredDocumentList(): array {
        return array_map(fn (array $document) => self::documentText($document), $this->requiredDocuments());
    }

/**
 * Documents needed: one per line of required_documents, each with the answer
 * it depends on. A line that starts with an answer in square brackets
 * («[Cão de caça] Carta de caçador») is needed only when some answer of the
 * request is that one.
 *
 * @return array<int, array{text: string, when: string|null}>
 */
    public function requiredDocuments(): array {
        $documents = [];
        foreach (self::lines((string)$this->required_documents) as $line) {
            if (preg_match('/^\[([^\]]+)\]\s*(.+)$/u', $line, $match)) {
                $documents[] = ['text' => trim($match[2]), 'when' => trim($match[1])];
            } else {
                $documents[] = ['text' => $line, 'when' => null];
            }
        }

        return $documents;
    }

/**
 * The documents a request needs, given its answers: the ones for every
 * request and the ones of the answers given.
 *
 * @param array<int, string> $answers Values of the answers.
 * @return array<int, string>
 */
    public function documentsFor(array $answers): array {
        $documents = [];
        foreach ($this->requiredDocuments() as $document) {
            if ($document['when'] === null || in_array($document['when'], $answers, true)) {
                $documents[] = $document['text'];
            }
        }

        return $documents;
    }

/**
 * A document as shown on the service's page.
 *
 * @param array{text: string, when: string|null} $document Document.
 * @return string
 */
    public static function documentText(array $document): string {
        return $document['when'] === null ? $document['text'] : sprintf('%s (só se respondeu «%s»)', $document['text'], $document['when']);
    }

/**
 * The fees by category, one per line of fee_table ("Categoria; valor"): the
 * value as written by the junta ("5,00") or null while not set.
 *
 * @return array<int, array{label: string, amount: string|null}>
 */
    public function feeRows(): array {
        return self::parseFeeTable((string)$this->fee_table);
    }

/**
 * The categories of the fee table (the choices of a fee_category question).
 *
 * @return array<int, string>
 */
    public function feeCategories(): array {
        return array_map(fn (array $row) => $row['label'], $this->feeRows());
    }

/**
 * Whether every category of the fee table has its value.
 *
 * @return bool
 */
    public function feesComplete(): bool {
        foreach ($this->feeRows() as $row) {
            if ($row['amount'] === null) {
                return false;
            }
        }

        return true;
    }

/**
 * The exemptions, one per line (the choices of an exemption question).
 *
 * @return array<int, string>
 */
    public function exemptionList(): array {
        return self::lines((string)$this->exemptions);
    }

/**
 * The lines of a fee table: "Categoria; valor" (a line without a value, or
 * without ";", has the value null). The value is kept as written; see
 * feeAmount() for checking it.
 *
 * @param string $text Text of the fee table.
 * @return array<int, array{label: string, amount: string|null}>
 */
    public static function parseFeeTable(string $text): array {
        $rows = [];
        foreach (self::lines($text) as $line) {
            $parts = explode(';', $line, 2);
            $amount = trim($parts[1] ?? '');
            $rows[] = ['label' => trim($parts[0]), 'amount' => $amount === '' ? null : $amount];
        }

        return $rows;
    }

/**
 * A value of the fee table in the form shown ("5,00"), or null if it is not
 * an amount in euros (digits, with up to two decimals after a comma or a
 * point; a "€" is allowed).
 *
 * @param string $amount Value as written.
 * @return string|null
 */
    public static function feeAmount(string $amount): ?string {
        $amount = trim(str_replace(['€', ' '], '', $amount));
        if (!preg_match('/^(\d{1,6})(?:[.,](\d{1,2}))?$/', $amount, $match)) {
            return null;
        }

        return $match[1] . ',' . str_pad($match[2] ?? '', 2, '0');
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
