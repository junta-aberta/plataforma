<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Giveaways\Controller;

use App\Controller\App;
use App\Core\Calendar\BusinessDays;
use App\Core\Files\Uploads;
use App\Core\Http\SubmissionLimit;
use Domain\Giveaways\Model\Table\GiveawayItems;
use Domain\Giveaways\Service\Giveaways as GiveawaysService;
use MethodNotAllowedException;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * "Dar e receber na freguesia" (/dar-e-receber): anyone sees the offers;
 * offering an object and writing to a giver need an account (the trust of a
 * local, identified community).
 */
class Giveaways extends App {

/**
 * Public actions (the Auth component denies every other one: offering, the
 * own offers); CSRF for the forms.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->loadComponent('Csrf');
        $this->Auth->allow(['index', 'view']);

        return $result;
    }

/**
 * The offers on the site, by category.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Dar e receber');
        $category = (string)$this->request->query('categoria');
        $query = TableRegistry::get('Giveaways.GiveawayItems')->find('published');
        if (isset(GiveawayItems::CATEGORIES[$category])) {
            $query->andWhere(['GiveawayItems.category' => $category]);
        } else {
            $category = '';
        }
        $items = $this->_paginatePublic($query, 12);
        $pagination = $this->_pagination('GiveawayItems');
        $pagination['query'] = http_build_query(array_filter(['categoria' => $category]));
        $this->set([
            'items' => $items,
            'categories' => GiveawayItems::CATEGORIES,
            'category' => $category,
            'logged_in' => $this->getAuthUser() !== null,
            'pagination' => $pagination,
        ]);
    }

/**
 * An offer and, for someone logged in, the form to write to the giver.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 * @throws \NotFoundException Missing, or not on the site (except for the giver).
 */
    public function view($id = null) {
        $user = $this->getAuthUser();
        $item = TableRegistry::get('Giveaways.GiveawayItems')->find()->where(['GiveawayItems.id' => (int)$id])->first();
        $own = $item !== null && $user !== null && (int)$item->user_id === (int)$user->id;
        if ($item === null || (!$own && !$item->isPublished(BusinessDays::today()))) {
            throw new NotFoundException('Este anúncio já não está disponível.');
        }
        $this->_title((string)$item->title);
        $this->response->header(['Cache-Control' => 'private, no-store']);
        $this->set([
            'item' => $item,
            'own' => $own,
            'user' => $user,
            'flash' => $this->_takeFlash(),
        ]);
        if ($user === null || $own) {
            return null;
        }

        $form = $this->Form->get('Giveaways.GiveawayContact/Main', ['action' => '/dar-e-receber/' . $item->id]);
        if (!$form->isValid()) {
            return null;
        }
        $limits = (array)Configure::read('Giveaways.contactLimit');
        if (!(new SubmissionLimit())->attempt('giveaways.contact', 'user:' . $user->id, (int)$limits['count'], (int)$limits['seconds'])) {
            $form->formError('Enviou muitas mensagens hoje. Tente de novo amanhã.');

            return null;
        }
        $sent = (new GiveawaysService())->contact($item, $user, (string)(((array)$form->data())['message'] ?? ''));
        $this->_putFlash($sent ? 'Mensagem enviada. A resposta chega ao seu email.' : 'Não foi possível enviar a mensagem. Tente mais tarde.');

        return $this->_redirectTo('/dar-e-receber/' . $item->id);
    }

/**
 * Offer an object (account needed).
 *
 * @return \Nata\Http\Response|null
 */
    public function offer() {
        $this->_title('Oferecer um objeto');
        $user = $this->getAuthUser();
        $maxBytes = (int)Configure::read('Giveaways.maxPhotoBytes');
        $this->set([
            'photo_accept' => Uploads::acceptAttribute(Uploads::IMAGES),
            'photo_types' => Uploads::typeList(Uploads::IMAGES),
            'max_photo_megabytes' => intdiv($maxBytes, 1024 * 1024),
            'photo_error' => null,
        ]);
        $form = $this->Form->get('Giveaways.GiveawayItem/Main', ['action' => '/dar-e-receber/oferecer']);
        if (!$form->isValid()) {
            return null;
        }
        $data = (array)$form->data();
        if (!isset(GiveawayItems::CATEGORIES[(string)($data['category'] ?? '')])) {
            $form->fieldError('category', 'Escolha a categoria.');

            return null;
        }
        $active = TableRegistry::get('Giveaways.GiveawayItems')->find('published')->andWhere(['GiveawayItems.user_id' => (int)$user->id])->count();
        if ($active >= (int)Configure::read('Giveaways.maxActivePerUser')) {
            $form->formError(sprintf('Já tem %d anúncios no site. Marque como dados os que já foram, ou apague algum, antes de pôr outro.', $active));

            return null;
        }
        $photo = new Uploads('photo', Uploads::IMAGES, 1, $maxBytes);
        if ($photo->error() !== null) {
            $this->set('photo_error', $photo->error());

            return null;
        }
        $item = (new GiveawaysService())->offer((int)$user->id, $data, $photo);
        $this->_putFlash('O seu anúncio já está no site. Quem quiser o objeto escreve-lhe por email.');

        return $this->_redirectTo('/dar-e-receber/' . $item->id);
    }

/**
 * The offers of the account, with their states.
 *
 * @return void
 */
    public function mine(): void {
        $this->_title('Os meus anúncios');
        $user = $this->getAuthUser();
        $this->set([
            'items' => TableRegistry::get('Giveaways.GiveawayItems')->find('ofUser', ['user_id' => (int)$user->id])->toArray(),
            'today' => BusinessDays::today(),
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * Changes the state of an own offer (POST): available, reserved, given, or
 * renewed for Giveaways.days more.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Not a POST, or an unknown change.
 */
    public function status($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Pedido inválido.');
        }
        $item = $this->_own((int)$id);
        $change = (string)$this->request->data('status');
        $table = TableRegistry::get('Giveaways.GiveawayItems');
        if ($change === 'renew') {
            $table->updateAll(['expires_on' => GiveawaysService::expiry(), 'status' => $item->status === 'given' ? 'available' : $item->status], ['id' => (int)$item->id]);
            $this->_putFlash(sprintf('«%s» fica no site mais %d dias.', $item->title, (int)Configure::read('Giveaways.days')));
        } elseif (isset(GiveawayItems::STATUSES[$change])) {
            $table->updateAll(['status' => $change], ['id' => (int)$item->id]);
            $this->_putFlash(sprintf('«%s»: %s.', $item->title, mb_strtolower(GiveawayItems::STATUSES[$change])));
        } else {
            throw new MethodNotAllowedException('Pedido inválido.');
        }

        return $this->_redirectTo('/dar-e-receber/os-meus');
    }

/**
 * Deletes an own offer, after confirmation.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 */
    public function delete($id = null) {
        $item = $this->_own((int)$id);
        if (!$this->request->is('post')) {
            $this->_title('Apagar anúncio');
            $this->set('item', $item);

            return null;
        }
        (new GiveawaysService())->delete($item);
        $this->_putFlash('Anúncio apagado.');

        return $this->_redirectTo('/dar-e-receber/os-meus');
    }

/**
 * An offer of the logged-in account.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing or of someone else.
 */
    private function _own(int $id): Entity {
        $user = $this->getAuthUser();
        $item = TableRegistry::get('Giveaways.GiveawayItems')->find('ofUser', ['user_id' => (int)$user->id])->andWhere(['GiveawayItems.id' => $id])->first();
        if ($item === null) {
            throw new NotFoundException('Anúncio não encontrado.');
        }

        return $item;
    }

}
