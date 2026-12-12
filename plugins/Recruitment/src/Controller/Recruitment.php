<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Recruitment\Controller;

use App\Controller\App;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Recruitment: the procedimentos concursais of the junta (/recrutamento),
 * the ones with applications open or about to open and, below, the previous
 * ones (paginated), and the page of each one with its documents.
 */
class Recruitment extends App {

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index', 'view']);

        return $result;
    }

/**
 * The open procedures (all) and the previous ones (10 per page).
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Recrutamento');
        $this->set('description', 'Os procedimentos concursais da junta de freguesia: avisos de abertura, listas de candidatos, atas do júri e listas de ordenação final.');
        $table = TableRegistry::get('Recruitment.RecruitmentProcedures');
        $open = $table->find('open')->toArray();
        $previous = $this->_paginatePublic($table->find('previous'));
        $this->set([
            'open' => $open,
            'previous' => $previous,
            'pagination' => $this->_pagination('RecruitmentProcedures'),
        ]);
    }

/**
 * A published procedure with its documents.
 *
 * @param string|null $slug Slug.
 * @return void
 * @throws \NotFoundException Unknown or not published.
 */
    public function view($slug = null): void {
        $procedure = TableRegistry::get('Recruitment.RecruitmentProcedures')->find('published')
            ->andWhere(['RecruitmentProcedures.slug' => (string)$slug])
            ->first();
        if ($procedure === null) {
            throw new NotFoundException('Procedimento não encontrado.');
        }
        $this->_title('Recrutamento: ' . $procedure->title);
        $this->set('description', sprintf('Procedimento concursal: %s, %s.', $procedure->title, $procedure->positionsLabel()));
        $this->set([
            'procedure' => $procedure,
            'documents' => TableRegistry::get('Recruitment.RecruitmentFiles')->ofProcedures([(int)$procedure->id])[(int)$procedure->id] ?? [],
        ]);
    }

}
