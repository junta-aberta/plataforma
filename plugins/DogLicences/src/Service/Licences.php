<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace DogLicences\Service;

use App\Core\Content\ActionLinks;
use App\Core\Content\Sequence;
use App\Core\Hours\OpeningHours;
use App\Core\Mail\TenantMail;
use App\Core\Notify\Notifications;
use DateTimeImmutable;
use DateTimeZone;
use DogLicences\Model\Table\DogLicences;
use Nata\Core\Configure;
use Nata\Log\Log;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * The register of the dog licences: a licence is created from the concluded
 * request of the ready-made service «Licença de canídeo» (the outcome
 * 'services.dog_licence.done', without anyone typing it twice) or by hand;
 * it is valid for a year; the holder gets a reminder before it expires, once;
 * the junta marks the day it recorded it in SIAC (the platform does not talk
 * to SIAC); the expired ones are deleted after DogLicences.keepYears.
 */
class Licences {

/**
 * The reminder before a licence expires.
 *
 * @var string
 */
    public const REMINDER = 'dog_licences.reminder';

/**
 * The keys of the answers of the template 'dog_licence' (service_templates.php).
 *
 * @var array<string, string>
 */
    public const ANSWERS = [
        'kind' => 'pedido',
        'category' => 'categoria',
        'dog_name' => 'nome_cao',
        'transponder' => 'transponder',
        'breed' => 'raca',
        'previous_number' => 'licenca_anterior',
        'insurance' => 'seguro',
        'exemption' => 'isencao',
    ];

/**
 * Now (UTC).
 *
 * @var \DateTimeImmutable
 */
    private DateTimeImmutable $_now;

/**
 * Constructor.
 *
 * @param \DateTimeImmutable|null $now Now (tests); the current time by default.
 */
    public function __construct(?DateTimeImmutable $now = null) {
        $this->_now = ($now ?? new DateTimeImmutable('now'))->setTimezone(new DateTimeZone('UTC'));
    }

/**
 * Today, as a local day (Y-m-d).
 *
 * @return string
 */
    public function today(): string {
        return $this->_now->setTimezone(OpeningHours::zone())->format('Y-m-d');
    }

/**
 * Creates the licence of a concluded request (the outcome
 * 'services.dog_licence.done'), once per request: the dog, the holder (the
 * account that asked), the category and its fee or the exemption, valid for
 * a year from the day it was concluded or, renewing a licence of the same
 * dog still valid, from the day after it ends.
 *
 * @param array<string, mixed> $data The outcome (OnlineRequests::publishOutcome()).
 * @return \Nata\ORM\Entity|null The licence, or null (already created, or the
 *   answers miss the dog).
 */
    public function createFromOutcome(array $data): ?Entity {
        $table = TableRegistry::get('DogLicences.DogLicences');
        $sourceKey = (string)($data['source_key'] ?? '');
        if ($sourceKey === '' || $table->find()->andWhere(['DogLicences.source_key' => $sourceKey])->count() > 0) {
            return null;
        }
        $answers = (array)($data['answers'] ?? []);
        $answer = fn (string $field): string => trim((string)($answers[self::ANSWERS[$field]] ?? ''));
        if ($answer('dog_name') === '' || $answer('transponder') === '' || $answer('category') === '') {
            Log::warning(sprintf('Dog licences: %s was concluded without the name, the transponder or the category of the dog; no licence created.', $sourceKey));

            return null;
        }
        $exemption = $answer('exemption');
        $fee = $exemption === '' ? self::decimalFee($data['fees'][$answer('category')] ?? null) : null;
        $concludedOn = (new DateTimeImmutable((string)($data['concluded_at'] ?? $this->_now->format('Y-m-d H:i:s')), new DateTimeZone('UTC')))->setTimezone(OpeningHours::zone())->format('Y-m-d');
        $licence = $table->newEntity([
            'kind' => $answer('kind') === DogLicences::KINDS[DogLicences::RENEWAL] ? DogLicences::RENEWAL : DogLicences::FIRST,
            'previous_number' => $answer('previous_number') ?: null,
            'user_id' => isset($data['user_id']) ? (int)$data['user_id'] : null,
            'name' => trim((string)($data['name'] ?? '')) ?: 'Sem nome',
            'email' => trim((string)($data['email'] ?? '')) ?: null,
            'phone' => trim((string)($data['phone'] ?? '')) ?: null,
            'dog_name' => $answer('dog_name'),
            'transponder' => $answer('transponder'),
            'breed' => $answer('breed') ?: null,
            'category' => $answer('category'),
            'insurance' => $answer('insurance') ?: null,
            'exemption' => $exemption ?: null,
            'fee' => $fee,
            'source_key' => $sourceKey,
            'source_reference' => (string)($data['reference'] ?? '') ?: null,
        ]);
        $licence->set('valid_from', $this->startOf($licence, $concludedOn));

        return $this->save($licence) ? $licence : null;
    }

/**
 * Saves a licence: the transponder as compared, the end a year after the
 * start and, for a new one, its number in the year it is issued (today).
 *
 * @param \Nata\ORM\Entity $licence Licence.
 * @return bool
 */
    public function save(Entity $licence): bool {
        $table = TableRegistry::get('DogLicences.DogLicences');
        $licence->set('transponder', DogLicences::normalTransponder((string)$licence->get('transponder')));
        $start = DogLicences::ymd($licence->get('valid_from'));
        $licence->set('valid_from', $start);
        $licence->set('valid_until', (new DateTimeImmutable($start))->modify('+1 year -1 day')->format('Y-m-d'));

        return (bool)Sequence::retry(function () use ($licence, $table) {
            if ($licence->isNew()) {
                $year = (int)substr($this->today(), 0, 4);
                $licence->set('year', $year);
                $licence->set('number', Sequence::next($table, 'number', ['DogLicences.year' => $year]));
            }

            return $table->save($licence);
        });
    }

/**
 * The first day of a new licence issued on a day: that day or, when a
 * licence of the same dog is valid then, the day after it ends.
 *
 * @param \Nata\ORM\Entity $licence New licence (with the transponder).
 * @param string $issuedOn Y-m-d.
 * @return string Y-m-d.
 */
    public function startOf(Entity $licence, string $issuedOn): string {
        $current = TableRegistry::get('DogLicences.DogLicences')->find()
            ->andWhere(['DogLicences.transponder' => DogLicences::normalTransponder((string)$licence->get('transponder')), 'DogLicences.valid_until >=' => $issuedOn])
            ->order(['DogLicences.valid_until' => 'DESC'])
            ->first();

        return $current === null ? $issuedOn : (new DateTimeImmutable(DogLicences::ymd($current->valid_until)))->modify('+1 day')->format('Y-m-d');
    }

/**
 * Sends the reminders (scheduled job), only between DogLicences.reminderHours:
 * to the holders with an email of the licences that end within
 * DogLicences.reminderDays and were not renewed, once per licence.
 *
 * @return int Sent.
 */
    public function remind(): int {
        [$fromHour, $toHour] = (array)Configure::read('DogLicences.reminderHours');
        $hour = (int)$this->_now->setTimezone(OpeningHours::zone())->format('G');
        if ($hour < (int)$fromHour || $hour >= (int)$toHour) {
            return 0;
        }
        $table = TableRegistry::get('DogLicences.DogLicences');
        $licences = $table->find('expiring', ['today' => $this->today(), 'days' => (int)Configure::read('DogLicences.reminderDays')])
            ->andWhere(['DogLicences.email IS NOT' => null, 'DogLicences.reminder_sent_at IS' => null])
            ->toArray();
        $link = ActionLinks::get('dog_licence.request');
        $sent = 0;
        foreach ($licences as $licence) {
            $table->updateAll(['reminder_sent_at' => $this->_now->format('Y-m-d H:i:s')], ['id' => (int)$licence->id]);
            $vars = [
                'dog_name' => (string)$licence->dog_name,
                'code' => $licence->code(),
                'valid_until' => (new DateTimeImmutable(DogLicences::ymd($licence->valid_until)))->format('d/m/Y'),
                'how' => $link === null ? 'Pode pedir a renovação na junta.' : 'Pode pedir a renovação na junta ou no site, no link abaixo.',
            ];
            if ($link !== null) {
                $vars['button'] = ['label' => $link['label'], 'url' => TenantMail::url($link['url'])];
            }
            $sent += Notifications::send(self::REMINDER, $licence, $vars, 'DogLicences', (int)$licence->id) ? 1 : 0;
        }

        return $sent;
    }

/**
 * Deletes the licences that ended more than DogLicences.keepYears ago
 * (retention job).
 *
 * @return int Deleted.
 */
    public function purge(): int {
        $before = (new DateTimeImmutable($this->today()))->modify(sprintf('-%d years', (int)Configure::read('DogLicences.keepYears')))->format('Y-m-d');

        return (int)TableRegistry::get('DogLicences.DogLicences')->deleteAll(['valid_until <' => $before]);
    }

/**
 * A fee of the fee table («5,00») as a decimal for the column («5.00»), or
 * null.
 *
 * @param mixed $amount Amount as written.
 * @return string|null
 */
    public static function decimalFee(mixed $amount): ?string {
        $amount = trim(str_replace(['€', ' '], '', (string)$amount));
        if (preg_match('/^(\d{1,6})(?:[.,](\d{1,2}))?$/', $amount, $match) !== 1) {
            return null;
        }

        return $match[1] . '.' . str_pad($match[2] ?? '', 2, '0');
    }

}
