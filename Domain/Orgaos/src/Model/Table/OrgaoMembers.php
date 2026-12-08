<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Orgaos\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Members of the orgaos in a term: table orgao_members (domain table, scoped by
 * tenant).
 */
class OrgaoMembers extends TenantScopedTable {

/**
 * Types of the photos (public files: never SVG).
 *
 * @var array<string, string>
 */
    public const PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

/**
 * Maximum size of a photo.
 *
 * @var int
 */
    public const PHOTO_MAX_BYTES = 3 * 1024 * 1024;

/**
 * The orgaos (stored value => name), in the order they are shown.
 *
 * @var array<string, string>
 */
    public const ORGAOS = [
        'executivo' => 'Junta de Freguesia (executivo)',
        'assembleia' => 'Assembleia de Freguesia',
    ];

/**
 * Members of a term, by orgao, in their order.
 *
 * @param int $termId Term.
 * @return array<string, array<int, \Nata\ORM\Entity>> Orgao => members (every orgao, maybe empty).
 */
    public function byOrgao(int $termId): array {
        $groups = array_fill_keys(array_keys(self::ORGAOS), []);
        $members = $this->find()
            ->where(['OrgaoMembers.office_term_id' => $termId])
            ->order(['OrgaoMembers.position' => 'ASC', 'OrgaoMembers.name' => 'ASC'])
            ->toArray();
        foreach ($members as $member) {
            $groups[(string)$member->orgao][] = $member;
        }

        return $groups;
    }

}
