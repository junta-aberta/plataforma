<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Correspondence\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use DateTimeInterface;
use Nata\ORM\Query;

/**
 * The register of the correspondence of the junta: table
 * correspondence_entries (domain table, scoped by tenant).
 */
class CorrespondenceEntries extends TenantScopedTable {

/**
 * Received.
 *
 * @var string
 */
    public const IN = 'in';

/**
 * Sent.
 *
 * @var string
 */
    public const OUT = 'out';

/**
 * The directions as the management writes them.
 *
 * @var array<string, string>
 */
    public const DIRECTIONS = [self::IN => 'Entrada', self::OUT => 'Saída'];

/**
 * Prefix of the number of each direction.
 *
 * @var array<string, string>
 */
    public const PREFIXES = [self::IN => 'E', self::OUT => 'S'];

/**
 * How it came or went.
 *
 * @var array<string, string>
 */
    public const MEDIUMS = [
        'post' => 'Correio',
        'registered' => 'Correio registado',
        'email' => 'Email',
        'hand' => 'Entregue em mão',
        'other' => 'Outro',
    ];

/**
 * Category of the files (FilePolicy: management roles only).
 *
 * @var string
 */
    public const FILE_CATEGORY = 'correspondence';

/**
 * Accepted files: PDF (scans), images of a scan and the office formats.
 *
 * @var array<string, string>
 */
    public const FILE_TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.oasis.opendocument.text' => 'odt',
        'message/rfc822' => 'eml',
    ];

/**
 * The incoming entries not yet handled, by deadline (MySQL puts those
 * without one first: sortPending() moves them to the end).
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findPending(Query $query, array $options): Query {
        return $query
            ->where(['CorrespondenceEntries.direction' => self::IN, 'CorrespondenceEntries.done_on IS' => null])
            ->order(['CorrespondenceEntries.due_on' => 'ASC', 'CorrespondenceEntries.id' => 'ASC']);
    }

/**
 * The pending entries with a deadline first (nearest first), then the
 * others, by arrival.
 *
 * @param array<int, \Nata\ORM\Entity> $entries Entries.
 * @return array<int, \Nata\ORM\Entity>
 */
    public static function sortPending(array $entries): array {
        usort($entries, function ($first, $second): int {
            $firstDue = $first->due_on === null ? '9999-12-31' : self::ymd($first->due_on);
            $secondDue = $second->due_on === null ? '9999-12-31' : self::ymd($second->due_on);

            return [$firstDue, (int)$first->id] <=> [$secondDue, (int)$second->id];
        });

        return $entries;
    }

/**
 * A stored date as Y-m-d.
 *
 * @param mixed $value Value.
 * @return string
 */
    public static function ymd(mixed $value): string {
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d') : substr((string)$value, 0, 10);
    }

}
