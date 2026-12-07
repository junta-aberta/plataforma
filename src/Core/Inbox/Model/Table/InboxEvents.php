<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Inbox\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * History of the requests of the inbox: table inbox_events (domain table,
 * scoped by tenant). The receipt of a request is its own `created`.
 */
class InboxEvents extends TenantScopedTable {

/**
 * The status changed (`status` is the new one).
 *
 * @var string
 */
    public const STATUS = 'status';

/**
 * Someone else deals with it (`assignee_id`; null: nobody).
 *
 * @var string
 */
    public const ASSIGNEE = 'assignee';

/**
 * A message emailed to the person (`body`).
 *
 * @var string
 */
    public const MESSAGE = 'message';

/**
 * An internal note, only for the junta (`body`).
 *
 * @var string
 */
    public const NOTE = 'note';

/**
 * Something the module did (`body`, pt-PT: "Emitiu o atestado n.º 7/2026").
 *
 * @var string
 */
    public const ACTION = 'action';

}
