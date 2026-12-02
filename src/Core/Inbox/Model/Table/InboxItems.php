<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Inbox\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * The inbox (caixa de pedidos): table inbox_items (domain table, scoped by
 * tenant). The statuses are the same for every type of request.
 */
class InboxItems extends TenantScopedTable {

/**
 * Received, nobody dealt with it yet.
 *
 * @var string
 */
    public const NEW = 'new';

/**
 * Being dealt with.
 *
 * @var string
 */
    public const IN_PROGRESS = 'in_progress';

/**
 * Waiting for the person (a document, an answer, a visit to the counter).
 *
 * @var string
 */
    public const WAITING = 'waiting';

/**
 * Forwarded to another system or entity (BDRE, câmara...), followed here.
 *
 * @var string
 */
    public const FORWARDED = 'forwarded';

/**
 * Done.
 *
 * @var string
 */
    public const DONE = 'done';

/**
 * Refused (not the junta's, duplicate, missing requirements).
 *
 * @var string
 */
    public const REJECTED = 'rejected';

/**
 * Status => label for the junta (pt-PT).
 *
 * @var array<string, string>
 */
    public const LABELS = [
        self::NEW => 'Recebido',
        self::IN_PROGRESS => 'Em tratamento',
        self::WAITING => 'A aguardar o freguês',
        self::FORWARDED => 'Encaminhado',
        self::DONE => 'Concluído',
        self::REJECTED => 'Recusado',
    ];

/**
 * Status => label for the person who asked (pt-PT).
 *
 * @var array<string, string>
 */
    public const PUBLIC_LABELS = [
        self::NEW => 'Recebido',
        self::IN_PROGRESS => 'Em tratamento',
        self::WAITING => 'A aguardar a sua resposta',
        self::FORWARDED => 'Encaminhado',
        self::DONE => 'Concluído',
        self::REJECTED => 'Recusado',
    ];

/**
 * Statuses still open.
 *
 * @var array<int, string>
 */
    public const OPEN = [self::NEW, self::IN_PROGRESS, self::WAITING, self::FORWARDED];

/**
 * Statuses that close a request.
 *
 * @var array<int, string>
 */
    public const CLOSED = [self::DONE, self::REJECTED];

}
