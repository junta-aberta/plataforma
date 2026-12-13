<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace DogLicences\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use DateTimeImmutable;
use DateTimeInterface;
use Nata\ORM\Query;

/**
 * The register of the dog licences issued by the junta: table dog_licences
 * (domain table, scoped by tenant).
 */
class DogLicences extends TenantScopedTable {

/**
 * A first licence.
 *
 * @var string
 */
    public const FIRST = 'first';

/**
 * A renewal.
 *
 * @var string
 */
    public const RENEWAL = 'renewal';

/**
 * The kinds as the management writes them.
 *
 * @var array<string, string>
 */
    public const KINDS = [self::FIRST => 'Primeira licença', self::RENEWAL => 'Renovação'];

/**
 * The filters of the list: address value => label.
 *
 * @var array<string, string>
 */
    public const FILTERS = [
        'por-averbar' => 'Por averbar no SIAC',
        'a-caducar' => 'A caducar',
        'caducadas' => 'Caducadas',
        'todas' => 'Todas',
    ];

/**
 * The licences not yet recorded in SIAC, oldest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findToRecord(Query $query, array $options): Query {
        return $query
            ->where(['DogLicences.siac_recorded_on IS' => null])
            ->order(['DogLicences.created' => 'ASC', 'DogLicences.id' => 'ASC']);
    }

/**
 * The licences valid on a day that end within some days of it (option
 * `today`, Y-m-d, and `days`), not renewed: the first to end first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findExpiring(Query $query, array $options): Query {
        $today = (string)$options['today'];
        $until = (new DateTimeImmutable($today))->modify(sprintf('+%d days', (int)$options['days']))->format('Y-m-d');

        return $query
            ->where(['DogLicences.valid_until >=' => $today, 'DogLicences.valid_until <=' => $until])
            ->andWhere(['DogLicences.id NOT IN' => $this->_renewedIds()])
            ->order(['DogLicences.valid_until' => 'ASC', 'DogLicences.id' => 'ASC']);
    }

/**
 * The licences that ended before a day (option `today`, Y-m-d) and were not
 * renewed: the last to end first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findExpired(Query $query, array $options): Query {
        return $query
            ->where(['DogLicences.valid_until <' => (string)$options['today']])
            ->andWhere(['DogLicences.id NOT IN' => $this->_renewedIds()])
            ->order(['DogLicences.valid_until' => 'DESC', 'DogLicences.id' => 'DESC']);
    }

/**
 * The ids of the licences that a later one of the same dog (transponder)
 * renewed: they are never «a caducar» nor «caducadas». Always with a value,
 * so that NOT IN is valid SQL.
 *
 * @return array<int, int>
 */
    private function _renewedIds(): array {
        $latest = [];
        $ids = [0];
        foreach ($this->find()->select(['DogLicences.id', 'DogLicences.transponder', 'DogLicences.valid_until'])->order(['DogLicences.valid_until' => 'DESC', 'DogLicences.id' => 'DESC'])->toArray() as $licence) {
            $transponder = self::normalTransponder((string)$licence->transponder);
            if (isset($latest[$transponder])) {
                $ids[] = (int)$licence->id;
            } else {
                $latest[$transponder] = true;
            }
        }

        return $ids;
    }

/**
 * A transponder number as compared: only the letters and digits, in
 * capitals (people write it with spaces).
 *
 * @param string $transponder Number.
 * @return string
 */
    public static function normalTransponder(string $transponder): string {
        return strtoupper((string)preg_replace('/[^0-9A-Za-z]/', '', $transponder));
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
