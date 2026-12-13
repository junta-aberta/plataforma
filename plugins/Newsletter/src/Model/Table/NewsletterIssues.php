<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Newsletter\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * What is sent to a list: table newsletter_issues (domain table, scoped by
 * tenant). An alert and a digest are made by the scheduled job and queued at
 * once; a message of the junta is a draft, may wait for review and is queued
 * by who sends.
 */
class NewsletterIssues extends TenantScopedTable {

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENT = 'sent';

/**
 * Kinds: stored value => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const KINDS = [
        'alert' => 'Alerta',
        'digest' => 'Newsletter da semana',
        'message' => 'Mensagem da junta',
    ];

/**
 * States: stored value => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const STATUSES = [
        self::STATUS_DRAFT => 'Rascunho',
        self::STATUS_PENDING => 'Para rever',
        self::STATUS_QUEUED => 'A enviar',
        self::STATUS_SENT => 'Enviada',
    ];

}
