<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace AcaoSocial\Service;

use AcaoSocial\Model\Table\AcaoSocialSupports;
use App\Core\Auth\Actor;
use App\Core\Auth\Permissions;
use App\Core\Audit\AuditLogger;
use App\Core\Tenancy\TenantContext;
use DateTimeInterface;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use Throwable;

/**
 * The acao social: who may see and change it (the permissions acao_social/view
 * and acao_social/edit, never just the role), the members of a household
 * written one per line, the audit of each opening and the yearly figures
 * (counts and sums only, for the report of activities).
 */
class Households {

/**
 * Module of the permissions.
 *
 * @var string
 */
    public const MODULE = 'acao_social';

/**
 * Whether an account sees the processes (view, or edit).
 *
 * @param int $userId Account.
 * @return bool
 */
    public static function canView(int $userId): bool {
        return Permissions::has($userId, self::MODULE, 'view') || Permissions::has($userId, self::MODULE, 'edit');
    }

/**
 * Whether an account changes them.
 *
 * @param int $userId Account.
 * @return bool
 */
    public static function canEdit(int $userId): bool {
        return Permissions::has($userId, self::MODULE, 'edit');
    }

/**
 * The members as stored (JSON), as a list.
 *
 * @param mixed $stored Stored value (array or JSON).
 * @return array<int, array{name: string, relationship: string, birth_year: int|null}>
 */
    public static function members(mixed $stored): array {
        if (is_string($stored)) {
            $stored = json_decode($stored, true);
        }
        $members = [];
        foreach (is_array($stored) ? $stored : [] as $member) {
            if (!is_array($member) || trim((string)($member['name'] ?? '')) === '') {
                continue;
            }
            $members[] = [
                'name' => trim((string)$member['name']),
                'relationship' => trim((string)($member['relationship'] ?? '')),
                'birth_year' => isset($member['birth_year']) && (int)$member['birth_year'] > 0 ? (int)$member['birth_year'] : null,
            ];
        }

        return $members;
    }

/**
 * The members written one per line, «name; relationship; year of birth».
 *
 * @param string $text Text.
 * @return array{0: array<int, array{name: string, relationship: string, birth_year: int|null}>, 1: string|null} The members and an error.
 */
    public static function parseMembers(string $text): array {
        $members = [];
        foreach (preg_split('/\R/u', $text) ?: [] as $index => $line) {
            if (trim($line) === '') {
                continue;
            }
            $parts = array_map('trim', explode(';', $line));
            $year = $parts[2] ?? '';
            if ($year !== '' && (preg_match('/^\d{4}$/', $year) !== 1 || (int)$year < 1900 || (int)$year > (int)date('Y'))) {
                return [[], sprintf('Linha %d: o ano de nascimento tem de ser um ano com 4 algarismos.', $index + 1)];
            }
            $members[] = ['name' => mb_substr($parts[0], 0, 150), 'relationship' => mb_substr($parts[1] ?? '', 0, 60), 'birth_year' => $year === '' ? null : (int)$year];
        }

        return [$members, null];
    }

/**
 * The members as written in the form.
 *
 * @param mixed $stored Stored value.
 * @return string
 */
    public static function membersText(mixed $stored): string {
        return implode("\n", array_map(fn (array $member): string => rtrim(implode('; ', [$member['name'], $member['relationship'], (string)$member['birth_year']]), '; '), self::members($stored)));
    }

/**
 * Writes an action on a process in the audit log.
 *
 * @param string $action Action (acao_social.viewed, ...).
 * @param \Nata\ORM\Entity $user Account.
 * @param \Nata\ORM\Entity $household Process.
 * @param string $description Description.
 * @return void
 */
    public static function audit(string $action, Entity $user, Entity $household, string $description): void {
        try {
            AuditLogger::event($action, Actor::user($user), TenantContext::id(), $description, ['household_id' => (int)$household->id, 'number' => (int)$household->number]);
        } catch (Throwable $exception) {
            trigger_error('acao social audit: ' . $exception->getMessage(), E_USER_WARNING);
        }
    }

/**
 * The figures of a year: per kind of support, how many were given, to how
 * many households and the value; and the processes opened, closed and open
 * at the end of the year.
 *
 * @param int $year Year.
 * @return array{kinds: array<string, array{label: string, count: int, households: int, amount: float}>, total: array{count: int, households: int, amount: float}, opened: int, closed: int, open: int}
 */
    public static function statistics(int $year): array {
        $from = sprintf('%d-01-01', $year);
        $until = sprintf('%d-12-31', $year);
        $kinds = [];
        foreach (AcaoSocialSupports::KINDS as $kind => $label) {
            $kinds[$kind] = ['label' => $label, 'count' => 0, 'households' => [], 'amount' => 0.0];
        }
        $all = [];
        $count = 0;
        $amount = 0.0;
        $supports = TableRegistry::get('AcaoSocial.AcaoSocialSupports')->find()
            ->andWhere(['AcaoSocialSupports.given_on >=' => $from, 'AcaoSocialSupports.given_on <=' => $until])
            ->toArray();
        foreach ($supports as $support) {
            $kind = isset($kinds[(string)$support->kind]) ? (string)$support->kind : 'other';
            $kinds[$kind]['count']++;
            $kinds[$kind]['households'][(int)$support->household_id] = true;
            $kinds[$kind]['amount'] += (float)$support->amount;
            $all[(int)$support->household_id] = true;
            $count++;
            $amount += (float)$support->amount;
        }
        foreach ($kinds as $kind => $row) {
            $kinds[$kind]['households'] = count($row['households']);
        }
        $households = TableRegistry::get('AcaoSocial.AcaoSocialHouseholds');

        return [
            'kinds' => $kinds,
            'total' => ['count' => $count, 'households' => count($all), 'amount' => $amount],
            'opened' => $households->find()->andWhere(['AcaoSocialHouseholds.opened_on >=' => $from, 'AcaoSocialHouseholds.opened_on <=' => $until])->count(),
            'closed' => $households->find()->andWhere(['AcaoSocialHouseholds.closed_on >=' => $from, 'AcaoSocialHouseholds.closed_on <=' => $until])->count(),
            'open' => $households->find()->andWhere([
                'AcaoSocialHouseholds.opened_on <=' => $until,
                'OR' => ['AcaoSocialHouseholds.closed_on IS' => null, 'AcaoSocialHouseholds.closed_on >' => $until],
            ])->count(),
        ];
    }

/**
 * Deletes the processes closed more than some years ago, with their
 * supports and contacts.
 *
 * @param int $years Years after closing.
 * @param string $today Today (Y-m-d).
 * @return int How many were deleted.
 */
    public static function purge(int $years, string $today): int {
        $limit = date('Y-m-d', strtotime(sprintf('%s -%d years', $today, $years)) ?: 0);
        $table = TableRegistry::get('AcaoSocial.AcaoSocialHouseholds');
        $deleted = 0;
        foreach ($table->find()->andWhere(['AcaoSocialHouseholds.status' => 'closed', 'AcaoSocialHouseholds.closed_on <' => $limit])->toArray() as $household) {
            if ($table->delete($household)) {
                $deleted++;
            }
        }

        return $deleted;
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
