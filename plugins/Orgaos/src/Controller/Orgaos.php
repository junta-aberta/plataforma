<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Orgaos\Controller;

use App\Controller\App;
use Orgaos\Model\Table\OrgaoMembers;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Orgaos (the freguesia's governing bodies): the members of the executivo and
 * of the assembleia in the current term, and in past terms (/orgaos?mandato=…).
 */
class Orgaos extends App {

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index']);

        return $result;
    }

/**
 * The orgaos of a term (default: the current one) and the list of terms.
 *
 * @return void
 * @throws \NotFoundException Unknown term.
 */
    public function index(): void {
        $this->_title('Órgãos da freguesia');
        $terms = TableRegistry::get('Orgaos.OfficeTerms');
        $current = $terms->current();
        $termId = (int)$this->request->query('mandato');
        $term = $current;
        if ($termId > 0) {
            $term = $terms->find()->where(['OfficeTerms.id' => $termId])->first();
            if ($term === null) {
                throw new NotFoundException('Mandato não encontrado.');
            }
        }
        $this->set([
            'term' => $term,
            'is_current' => $term !== null && $current !== null && (int)$term->id === (int)$current->id,
            'groups' => $term === null ? [] : TableRegistry::get('Orgaos.OrgaoMembers')->byOrgao((int)$term->id),
            'president' => $term === null ? null : TableRegistry::get('Orgaos.OrgaoMembers')->president((int)$term->id),
            'orgaos' => OrgaoMembers::ORGAOS,
            'terms' => $terms->newestFirst(),
        ]);
    }

}
