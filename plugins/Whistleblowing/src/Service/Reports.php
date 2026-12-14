<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Whistleblowing\Service;

use App\Core\Auth\Actor;
use App\Core\Audit\AuditLogger;
use App\Core\Mail\TenantMail;
use App\Core\Notify\Notifications;
use App\Core\Tenancy\TenantContext;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use RuntimeException;
use Throwable;

/**
 * The junta's internal reporting channel (Lei n.º 93/2021): a report arrives
 * (the form, or recorded by the junta when made by phone or in a meeting) and
 * gets a reference and a key, shown once; with them, whoever reported follows
 * it and writes to the junta, named or anonymous. The junta acknowledges it
 * at once (the page, and the email if one was given), tells the measures
 * within three months (article 11) and the result when it is concluded.
 *
 * Confidential (article 18): only the accounts with the permission
 * whistleblowing/handle see a report, each opening is in the audit log, and
 * the emails never carry what was reported nor who reported it.
 */
class Reports {

/**
 * Received, not yet looked at.
 *
 * @var string
 */
    public const RECEIVED = 'received';

/**
 * Being analysed.
 *
 * @var string
 */
    public const IN_PROGRESS = 'in_progress';

/**
 * Concluded, with the result.
 *
 * @var string
 */
    public const CLOSED = 'closed';

/**
 * Filed without follow-up (irrelevant, repeated, no evidence), with the
 * grounds.
 *
 * @var string
 */
    public const DISMISSED = 'dismissed';

/**
 * The states as the site writes them.
 *
 * @var array<string, string>
 */
    public const STATUSES = [
        self::RECEIVED => 'Recebida',
        self::IN_PROGRESS => 'Em análise',
        self::CLOSED => 'Concluída',
        self::DISMISSED => 'Arquivada',
    ];

/**
 * How it was made.
 *
 * @var array<string, string>
 */
    public const CHANNELS = [
        'online' => 'Formulário do site',
        'phone' => 'Telefone',
        'meeting' => 'Reunião presencial',
        'email' => 'Email',
        'post' => 'Carta',
    ];

/**
 * What it is about (the domains of article 2, in plain words, and the rest).
 *
 * @var array<string, string>
 */
    public const CATEGORIES = [
        'procurement' => 'Contratação pública',
        'corruption' => 'Corrupção, suborno ou favorecimento',
        'money' => 'Uso indevido de dinheiros ou bens públicos',
        'environment' => 'Ambiente',
        'public_health' => 'Saúde pública e segurança dos alimentos',
        'safety' => 'Segurança de produtos, transportes ou instalações',
        'privacy' => 'Proteção de dados pessoais',
        'other' => 'Outra infração',
    ];

/**
 * Emails to whoever reported (only if an email was given).
 *
 * @var string
 */
    public const RECEIVED_NOTICE = 'whistleblowing.received';

/**
 * Email to whoever reported: the junta wrote or changed the report.
 *
 * @var string
 */
    public const UPDATED_NOTICE = 'whistleblowing.updated';

/**
 * Email to the handlers: a new report, or a new message on one.
 *
 * @var string
 */
    public const HANDLER_NOTICE = 'whistleblowing.handler';

/**
 * Every notification of the module.
 *
 * @var array<int, string>
 */
    public const NOTIFICATIONS = [self::RECEIVED_NOTICE, self::UPDATED_NOTICE, self::HANDLER_NOTICE];

/**
 * The permission that opens the reports.
 *
 * @var array{0: string, 1: string}
 */
    public const PERMISSION = ['whistleblowing', 'handle'];

/**
 * Characters of the reference and of the key (no 0/O, 1/I).
 *
 * @var string
 */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

/**
 * Records a report.
 *
 * @param array $data category, description, involved, anonymous, name, email, phone; recorded by the junta also channel and received_on (Y-m-d).
 * @param int|null $staffId The account of the junta that records it.
 * @return array{report: \Nata\ORM\Entity, reference: string, key: string}
 * @throws \RuntimeException No reference could be stored.
 */
    public function submit(array $data, ?int $staffId = null): array {
        $anonymous = !empty($data['anonymous']);
        $now = gmdate('Y-m-d H:i:s');
        $receivedAt = $now;
        if ($staffId !== null && !empty($data['received_on']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$data['received_on']) === 1) {
            $receivedAt = (new DateTimeImmutable((string)$data['received_on'] . ' 12:00:00', new DateTimeZone((string)Configure::read('Config.displayTimezone'))))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            $receivedAt = min($receivedAt, $now);
        }
        $channel = $staffId !== null && isset(self::CHANNELS[(string)($data['channel'] ?? '')]) ? (string)$data['channel'] : 'online';
        $key = self::_code(16);
        $table = TableRegistry::get('Whistleblowing.WhistleblowingReports');
        $report = null;
        $reference = '';
        for ($attempt = 0; $attempt < 5 && $report === null; $attempt++) {
            $reference = self::_code(8);
            if ($table->exists(['WhistleblowingReports.reference' => $reference])) {
                continue;
            }
            $report = $table->save([
                'reference' => $reference,
                'access_hash' => self::_hash($key),
                'channel' => $channel,
                'category' => isset(self::CATEGORIES[(string)($data['category'] ?? '')]) ? (string)$data['category'] : 'other',
                'description' => trim((string)$data['description']),
                'involved' => self::_optional($data['involved'] ?? null),
                'name' => $anonymous ? null : self::_optional($data['name'] ?? null),
                'email' => $anonymous ? null : self::_optional($data['email'] ?? null),
                'phone' => $anonymous ? null : self::_optional($data['phone'] ?? null),
                'status' => self::RECEIVED,
                'received_at' => $receivedAt,
                // The page with the reference (or, recorded by the junta, the
                // person in front of it) is the acknowledgement of article 11.
                'acknowledged_at' => $now,
                'created_by' => $staffId,
            ]);
        }
        if (!$report instanceof Entity) {
            throw new RuntimeException('Could not store the report.');
        }
        if ($report->email !== null) {
            Notifications::send(self::RECEIVED_NOTICE, $report, ['reference' => $reference, 'button' => ['label' => 'Acompanhar a denúncia', 'url' => self::followUrl()]], 'Whistleblowing', (int)$report->id);
        }
        if ($staffId === null) {
            $this->_notifyHandlers('Recebemos uma nova denúncia no canal de denúncia da junta.', null);
        }

        return ['report' => $report, 'reference' => $reference, 'key' => self::formatKey($key)];
    }

/**
 * The report of a reference and a key, or null (same answer for a wrong
 * reference and a wrong key).
 *
 * @param string $reference Reference.
 * @param string $key Key (spaces and dashes ignored, any case).
 * @return \Nata\ORM\Entity|null
 */
    public function access(string $reference, string $key): ?Entity {
        $reference = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $reference) ?? '');
        $key = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $key) ?? '');
        $hash = self::_hash($key);
        if ($reference === '' || strlen($key) !== 16) {
            return null;
        }
        $report = TableRegistry::get('Whistleblowing.WhistleblowingReports')->find()->andWhere(['WhistleblowingReports.reference' => $reference])->first();
        if ($report === null || !hash_equals((string)$report->access_hash, $hash)) {
            return null;
        }

        return $report;
    }

/**
 * Adds a message to a report.
 *
 * @param \Nata\ORM\Entity $report Report.
 * @param string $body Text.
 * @param \Nata\ORM\Entity|null $staff The account of the junta, or null (whoever reported).
 * @return \Nata\ORM\Entity
 */
    public function message(Entity $report, string $body, ?Entity $staff = null): Entity {
        $message = TableRegistry::get('Whistleblowing.WhistleblowingMessages')->save([
            'report_id' => (int)$report->id,
            'author' => $staff === null ? 'reporter' : 'junta',
            'user_id' => $staff?->id,
            'body' => trim($body),
        ]);
        if ($staff === null) {
            $this->_notifyHandlers(sprintf('Há uma nova mensagem na denúncia %s.', (string)$report->reference), (int)$report->id);
        } else {
            if ((string)$report->status === self::RECEIVED) {
                $report->set('status', self::IN_PROGRESS);
                TableRegistry::get('Whistleblowing.WhistleblowingReports')->save($report);
            }
            $this->_notifyReporter($report);
            $this->_audit('whistleblowing.message', $staff, $report, 'Message to whoever reported');
        }

        return $message;
    }

/**
 * The junta's follow-up: the state, the measures (told to whoever reported,
 * article 11, n.º 3), the result (n.º 4) and the legal hold.
 *
 * @param \Nata\ORM\Entity $report Report.
 * @param array $data status, measures, result, legal_hold.
 * @param \Nata\ORM\Entity $staff The account of the junta.
 * @return string|null An error, or null.
 */
    public function update(Entity $report, array $data, Entity $staff): ?string {
        $status = (string)($data['status'] ?? $report->status);
        if (!isset(self::STATUSES[$status])) {
            return 'Escolha um dos estados da lista.';
        }
        $measures = self::_optional($data['measures'] ?? null);
        $result = self::_optional($data['result'] ?? null);
        $closing = in_array($status, [self::CLOSED, self::DISMISSED], true);
        if ($closing && $result === null) {
            return $status === self::DISMISSED ? 'Escreva o fundamento do arquivamento: é comunicado a quem denunciou.' : 'Escreva o resultado da análise: é comunicado a quem denunciou.';
        }
        $tell = false;
        if ($measures !== (self::_optional($report->measures))) {
            $report->set('measures', $measures);
            $report->set('measures_at', $measures === null ? null : gmdate('Y-m-d H:i:s'));
            $tell = $tell || $measures !== null;
        }
        if ($result !== self::_optional($report->result)) {
            $report->set('result', $result);
            $tell = $tell || $result !== null;
        }
        if ($status !== (string)$report->status) {
            $tell = $tell || $closing;
            $report->set('status', $status);
            $report->set('closed_at', $closing ? gmdate('Y-m-d H:i:s') : null);
        }
        $report->set('legal_hold', !empty($data['legal_hold']) ? 1 : 0);
        TableRegistry::get('Whistleblowing.WhistleblowingReports')->save($report);
        $this->_audit('whistleblowing.updated', $staff, $report, 'Report updated', ['status' => $status]);
        if ($tell) {
            $this->_notifyReporter($report);
        }

        return null;
    }

/**
 * Records that an account of the junta opened a report (audit log).
 *
 * @param \Nata\ORM\Entity $report Report.
 * @param \Nata\ORM\Entity $staff Account.
 * @return void
 */
    public function viewed(Entity $report, Entity $staff): void {
        $this->_audit('whistleblowing.viewed', $staff, $report, 'Report opened');
    }

/**
 * The messages of a report, oldest first.
 *
 * @param \Nata\ORM\Entity $report Report.
 * @return array<int, \Nata\ORM\Entity>
 */
    public function messages(Entity $report): array {
        return TableRegistry::get('Whistleblowing.WhistleblowingMessages')->find()
            ->andWhere(['WhistleblowingMessages.report_id' => (int)$report->id])
            ->order(['WhistleblowingMessages.id' => 'ASC'])
            ->toArray();
    }

/**
 * The day by which the measures must be told (three months after it
 * arrived, article 11, n.º 3).
 *
 * @param \Nata\ORM\Entity $report Report.
 * @return \DateTimeImmutable UTC.
 */
    public static function measuresDue(Entity $report): DateTimeImmutable {
        return self::_moment($report->received_at)->modify(sprintf('+%d months', (int)Configure::read('Whistleblowing.measuresMonths')));
    }

/**
 * Deletes the concluded reports kept past the conservation period (article
 * 20: at least five years), except those on legal hold.
 *
 * @param \DateTimeImmutable|null $now Now.
 * @return int How many were deleted.
 */
    public function purge(?DateTimeImmutable $now = null): int {
        $limit = ($now ?? new DateTimeImmutable('now', new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('UTC'))->modify(sprintf('-%d years', (int)Configure::read('Whistleblowing.keepYears')));
        $table = TableRegistry::get('Whistleblowing.WhistleblowingReports');
        $deleted = 0;
        foreach ($table->find()->andWhere(['WhistleblowingReports.closed_at <' => $limit->format('Y-m-d H:i:s'), 'WhistleblowingReports.legal_hold' => 0])->toArray() as $report) {
            if ($table->delete($report)) {
                $deleted++;
            }
        }

        return $deleted;
    }

/**
 * The accounts that handle the reports (active, with the permission).
 *
 * @return array<int, \Nata\ORM\Entity>
 */
    public static function handlers(): array {
        $ids = [];
        foreach (TableRegistry::get('Auth.UserPermissions')->find()->andWhere(['UserPermissions.module' => self::PERMISSION[0], 'UserPermissions.permission' => self::PERMISSION[1]])->toArray() as $permission) {
            $ids[] = (int)$permission->user_id;
        }
        if ($ids === []) {
            return [];
        }

        return TableRegistry::get('Auth.Users')->find()->andWhere(['Users.id IN' => $ids, 'Users.active' => 1])->toArray();
    }

/**
 * The page to follow a report (absolute, for the emails).
 *
 * @return string
 */
    public static function followUrl(): string {
        return TenantMail::url('/denuncias/acompanhar');
    }

/**
 * A key as shown: four groups of four.
 *
 * @param string $key Key.
 * @return string
 */
    public static function formatKey(string $key): string {
        return implode('-', str_split($key, 4));
    }

/**
 * Tells whoever reported (only if an email was given) that the junta wrote
 * or changed the report: never what.
 *
 * @param \Nata\ORM\Entity $report Report.
 * @return void
 */
    private function _notifyReporter(Entity $report): void {
        if (self::_optional($report->email) === null) {
            return;
        }
        Notifications::send(self::UPDATED_NOTICE, $report, ['reference' => (string)$report->reference, 'button' => ['label' => 'Acompanhar a denúncia', 'url' => self::followUrl()]], 'Whistleblowing', (int)$report->id);
    }

/**
 * Tells the handlers, without what was reported nor who reported it.
 *
 * @param string $text What happened.
 * @param int|null $reportId The report, for the link.
 * @return void
 */
    private function _notifyHandlers(string $text, ?int $reportId): void {
        $url = TenantMail::url($reportId === null ? '/gestao/denuncias' : '/gestao/denuncias/' . $reportId);
        foreach (self::handlers() as $handler) {
            Notifications::send(self::HANDLER_NOTICE, $handler, ['text' => $text, 'button' => ['label' => 'Ver no canal de denúncia', 'url' => $url]], 'Whistleblowing', $reportId);
        }
    }

/**
 * Writes an action of the junta on a report in the audit log.
 *
 * @param string $action Action.
 * @param \Nata\ORM\Entity $staff Account.
 * @param \Nata\ORM\Entity $report Report.
 * @param string $description Description.
 * @param array $details More details.
 * @return void
 */
    private function _audit(string $action, Entity $staff, Entity $report, string $description, array $details = []): void {
        try {
            AuditLogger::event($action, Actor::user($staff), TenantContext::id(), $description, ['report_id' => (int)$report->id, 'reference' => (string)$report->reference] + $details);
        } catch (Throwable $exception) {
            trigger_error('whistleblowing audit: ' . $exception->getMessage(), E_USER_WARNING);
        }
    }

/**
 * A random code of the alphabet.
 *
 * @param int $length Length.
 * @return string
 */
    private static function _code(int $length): string {
        $code = '';
        for ($index = 0; $index < $length; $index++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $code;
    }

/**
 * The stored hash of a key.
 *
 * @param string $key Key (16 characters).
 * @return string
 */
    private static function _hash(string $key): string {
        return hash('sha256', 'whistleblowing:' . $key);
    }

/**
 * A text, or null when empty.
 *
 * @param mixed $value Value.
 * @return string|null
 */
    private static function _optional(mixed $value): ?string {
        $value = trim((string)$value);

        return $value === '' ? null : $value;
    }

/**
 * A stored moment (UTC).
 *
 * @param mixed $value Value.
 * @return \DateTimeImmutable
 */
    private static function _moment(mixed $value): DateTimeImmutable {
        return $value instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($value)->setTimezone(new DateTimeZone('UTC')) : new DateTimeImmutable((string)$value, new DateTimeZone('UTC'));
    }

}
