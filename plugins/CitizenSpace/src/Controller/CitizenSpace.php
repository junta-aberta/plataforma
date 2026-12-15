<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace CitizenSpace\Controller;

use App\Controller\App;
use App\Core\Content\ActionLinks;
use App\Core\Installation\InstallationFiles;
use CitizenSpace\Model\Table\CitizenSpaces;
use CitizenSpace\Service\Catalogue;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * The Espaço Cidadão of the junta (/espaco-cidadao): what it is, where and
 * when, the services of the State it offers grouped by entity (each with its
 * official page, for who prefers to do it alone), with a search (?q=, a
 * normal GET: works without JavaScript), the other services and the counters
 * next to it.
 */
class CitizenSpace extends App {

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
 * The page of the Espaço Cidadão.
 *
 * @return void
 * @throws \NotFoundException Not created or not published.
 */
    public function index(): void {
        $space = TableRegistry::get('CitizenSpace.CitizenSpaces')->find('published')->first();
        if ($space === null) {
            throw new NotFoundException('Página não encontrada.');
        }
        $this->_title('Espaço Cidadão');
        $search = trim(mb_substr((string)$this->request->query('q'), 0, 100));
        $offered = $space->serviceKeys();
        $this->_openGraph(['description' => 'Serviços do Estado tratados na junta, com a ajuda de quem lá trabalha: Cartão de Cidadão, Segurança Social, Finanças, Saúde e outros.']);
        $this->set([
            'space' => $space,
            'logo' => InstallationFiles::image(CitizenSpaces::LOGO_KEY),
            'hours' => CitizenSpaces::openingHours($space)->display(),
            'own_hours' => CitizenSpaces::ownHours($space)->isSet(),
            'search' => $search,
            'groups' => Catalogue::grouped($offered, $search),
            'service_count' => count($offered),
            'other_services' => $space->otherServices(),
            'counters' => array_intersect_key(Catalogue::counters(), array_flip($space->counterKeys())),
            'source' => Catalogue::source(),
            'booking' => ActionLinks::get('appointments.book'),
        ]);
    }

}
