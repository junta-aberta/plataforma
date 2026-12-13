<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Inbox\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Entity;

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
 * Status => tone of its `.status-badge` (`is-<tone>`; see COMPONENTES.md).
 *
 * @var array<string, string>
 */
    public const TONES = [
        self::NEW => 'info',
        self::IN_PROGRESS => 'warning',
        self::WAITING => 'warning',
        self::FORWARDED => 'info',
        self::DONE => 'success',
        self::REJECTED => 'danger',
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

/**
 * Letters of the follow-up codes (no 0/O nor 1/I: easy to read aloud and to
 * type).
 *
 * @var string
 */
    public const FOLLOW_CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

/**
 * Length of a follow-up code (10 letters of 32, 50 bits; the lookup also asks
 * for the email and is limited per IP).
 *
 * @var int
 */
    public const FOLLOW_CODE_LENGTH = 10;

/**
 * A new random follow-up code.
 *
 * @return string
 */
    public static function newFollowCode(): string {
        $code = '';
        $last = strlen(self::FOLLOW_CODE_ALPHABET) - 1;
        for ($index = 0; $index < self::FOLLOW_CODE_LENGTH; $index++) {
            $code .= self::FOLLOW_CODE_ALPHABET[random_int(0, $last)];
        }

        return $code;
    }

/**
 * A follow-up code as typed by a person (with or without the dash, spaces, in
 * any case) in its stored form, or null if it cannot be one.
 *
 * @param string $typed Code as typed.
 * @return string|null
 */
    public static function normalizeFollowCode(string $typed): ?string {
        $code = strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', $typed));
        $pattern = sprintf('/^[%s]{%d}$/', self::FOLLOW_CODE_ALPHABET, self::FOLLOW_CODE_LENGTH);

        return preg_match($pattern, $code) ? $code : null;
    }

/**
 * The request of a follow-up code, or null.
 *
 * @param string $typed Code as typed.
 * @return \Nata\ORM\Entity|null
 */
    public function byFollowCode(string $typed): ?Entity {
        $code = self::normalizeFollowCode($typed);
        if ($code === null) {
            return null;
        }

        return $this->find()->where(['InboxItems.follow_code' => $code])->first() ?: null;
    }

}
